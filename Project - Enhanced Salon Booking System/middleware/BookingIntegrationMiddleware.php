<?php

require_once __DIR__ . '/../services/BookingException.php';
require_once __DIR__ . '/../services/BrevoAdapter.php';
require_once __DIR__ . '/../services/CalComAdapter.php';
require_once __DIR__ . '/../models/BookingRepository.php';

/**
 * The middleman between our booking system and the outside services.
 *
 * It sends each job to the right place (Cal.com, MySQL or Brevo), decides
 * what happens when one of them fails, and logs every step.
 */
class BookingIntegrationMiddleware
{
    private mysqli $conn;
    private CalComAdapter $calCom;
    private BrevoAdapter $brevo;
    private BookingRepository $bookingRepository;
    private string $logDirectory;

    // Every log line from one page request shares this code, so you can
    // follow one booking through the whole log.
    private string $requestId;

    public function __construct(
        mysqli $conn,
        CalComAdapter $calCom,
        BrevoAdapter $brevo,
        BookingRepository $bookingRepository,
        string $logDirectory
    ) {
        $this->conn = $conn;
        $this->calCom = $calCom;
        $this->brevo = $brevo;
        $this->bookingRepository = $bookingRepository;
        $this->logDirectory = $logDirectory;
        $this->requestId = bin2hex(random_bytes(3));
    }

    /**
     * Ask Cal.com for one stylist's open slots.
     *
     * Returns null (not an empty list) when Cal.com fails, because
     * "fully booked" and "we could not check" are different situations.
     */
    public function retrieveAvailability(array $stylist, string $date): ?array
    {
        try {
            $slots = $this->calCom->getAvailableSlots($stylist, $date);
        } catch (Throwable $e) {
            $this->log('retrieveAvailability', 'Cal.com', 'FAILED', "{$stylist['name']}: {$e->getMessage()}");
            return null;
        } finally {
            $this->saveEvidence('slots');
        }

        $this->log('retrieveAvailability', 'Cal.com', 'OK', "{$stylist['name']}, $date, " . count($slots) . ' open slots');

        return $slots;
    }

    /**
     * Check again, just before booking, that a slot is still open.
     *
     * @return array|null The slot with its start and end, or null if it cannot be booked
     */
    public function verifyAvailability(array $stylist, string $date, string $startTime): ?array
    {
        foreach ($this->retrieveAvailability($stylist, $date) ?? [] as $slot) {
            if ($slot['start'] === $startTime) {
                $this->log('verifyAvailability', 'Cal.com', 'OK', "{$stylist['name']} is free at $startTime");
                return $slot;
            }
        }

        $this->log('verifyAvailability', 'Cal.com', 'NOT_FREE', "{$stylist['name']} cannot be booked at $startTime");

        return null;
    }

    /**
     * Create the appointment in the stylist's Cal.com account and store its
     * reference in the Booking object.
     */
    public function createAppointment(array $stylist, Booking $booking): void
    {
        try {
            $uid = $this->calCom->createBooking($stylist, $booking->getBookingDetails());
        } catch (Throwable $e) {
            $this->log('createAppointment', 'Cal.com', 'FAILED', $e->getMessage());

            throw new BookingException(
                'We could not reserve that time. It may have just been taken. Please choose another time.'
            );
        } finally {
            $this->saveEvidence('booking');
        }

        $booking->setCalcomBookingUid($uid);
        $this->log('createAppointment', 'Cal.com', 'OK', "{$stylist['name']}, uid $uid");
    }

    /**
     * Save the booking and its services in MySQL.
     *
     * If MySQL fails, the Cal.com appointment is cancelled. Otherwise the
     * stylist would have a "ghost" appointment that our system knows nothing about.
     *
     * @return int The new booking ID
     */
    public function saveBookingRecord(array $stylist, Booking $booking): int
    {
        // A transaction saves everything or nothing.
        mysqli_begin_transaction($this->conn);

        try {
            $bookingId = (int) $this->bookingRepository->saveBooking($booking);
            mysqli_commit($this->conn);
        } catch (Throwable $e) {
            mysqli_rollback($this->conn);
            $this->log('saveBookingRecord', 'MySQL', 'FAILED', $e->getMessage());
            $this->undoAppointment($stylist, $booking->getBookingDetails()['calcom_booking_uid']);

            throw new BookingException('We could not save your booking. You have not been booked. Please try again.');
        }

        $this->log('saveBookingRecord', 'MySQL', 'OK', "booking_id $bookingId");

        return $bookingId;
    }

    /**
     * Ask Brevo to email the customer and the stylist.
     *
     * A failed email must not cancel a real appointment, so this returns a
     * status instead of throwing an error.
     */
    public function triggerNotification(array $bookingDetails): string
    {
        try {
            $results = $this->brevo->sendConfirmationEmail($bookingDetails);
        } catch (Throwable $e) {
            $this->log('triggerNotification', 'Brevo', 'FAILED', $e->getMessage());
            return 'FAILED';
        }

        foreach ($results as $recipient => $result) {
            $this->log('triggerNotification', 'Brevo', $result['status'], "$recipient email, HTTP {$result['http_code']}");
        }

        return $results['customer']['status'];
    }

    private function undoAppointment(array $stylist, string $uid): void
    {
        try {
            $this->calCom->cancelBooking($stylist, $uid, 'The salon system could not save this booking.');
            $this->log('undoAppointment', 'Cal.com', 'OK', "cancelled uid $uid");
        } catch (Throwable $e) {
            $this->log('undoAppointment', 'Cal.com', 'FAILED', "CANCEL BY HAND, uid $uid: {$e->getMessage()}");
        }
    }

    private function log(string $step, string $target, string $result, string $detail): void
    {
        $line = sprintf(
            "%s | REQ-%s | %-20s | %-7s | %-8s | %s\n",
            date('Y-m-d H:i:s'),
            $this->requestId,
            $step,
            $target,
            $result,
            str_replace(["\r", "\n"], ' ', $detail)
        );

        file_put_contents($this->logDirectory . '/integration.log', $line, FILE_APPEND | LOCK_EX);
    }

    /** Keep the latest real request and response as evidence for the report. */
    private function saveEvidence(string $name): void
    {
        file_put_contents(
            $this->logDirectory . "/calcom_last_$name.json",
            json_encode($this->calCom->getLastExchange(), JSON_PRETTY_PRINT | JSON_UNESCAPED_SLASHES)
        );
    }
}
