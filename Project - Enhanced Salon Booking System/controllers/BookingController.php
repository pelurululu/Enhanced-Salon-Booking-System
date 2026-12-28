<?php

// Set to false once booking works (true shows the real error on the page)
const SHOW_ERRORS = true;

date_default_timezone_set('Asia/Kuala_Lumpur');
mysqli_report(MYSQLI_REPORT_ERROR | MYSQLI_REPORT_STRICT);

const OPENING_HOUR = 10;
const CLOSING_HOUR = 20;

require_once __DIR__ . '/../config/db_connect.php';
require_once __DIR__ . '/../models/Service.php';
require_once __DIR__ . '/../models/Stylist.php';
require_once __DIR__ . '/../models/Booking.php';
require_once __DIR__ . '/../models/BookingRepository.php';

if (session_status() !== PHP_SESSION_ACTIVE) {
    session_start();
}
if (empty($_SESSION['csrf_token'])) {
    $_SESSION['csrf_token'] = bin2hex(random_bytes(32));
}

$serviceModel = new Service($conn);
$stylistModel = new Stylist($conn);
$bookingRepository = new BookingRepository($conn);

$services = $serviceModel->getAll();
$stylists = $stylistModel->getAll();

$errorMessage = null;
$successMessage = isset($_GET['booked'])
    ? "Your appointment has been booked successfully!"
    : null;

// Check whether a stylist has an overlapping booking
function isStylistAvailable($conn, $stylistId, $date, $startTime, $endTime)
{
    $stmt = mysqli_prepare(
        $conn,
        "SELECT COUNT(*) AS total
         FROM bookings
         WHERE stylist_id = ?
         AND appointment_date = ?
         AND start_time < ?
         AND end_time > ?"
    );
    mysqli_stmt_bind_param($stmt, "isss", $stylistId, $date, $endTime, $startTime);
    mysqli_stmt_execute($stmt);
    $row = mysqli_fetch_assoc(mysqli_stmt_get_result($stmt));
    mysqli_stmt_close($stmt);

    return (int)$row['total'] === 0;
}

// Read a POST value safely (arrays are rejected)
function postString($key, $default = '')
{
    $value = $_POST[$key] ?? $default;
    return is_string($value) ? trim($value) : '';
}

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    try {

        $customerName = postString('customer_name');
        $customerEmail = postString('customer_email');
        $customerPhone = postString('customer_phone');
        $appointmentDate = postString('appointment_date');
        $startTime = postString('start_time');
        $selectedStylist = postString('stylist_id', 'auto');
        $serviceIds = $_POST['service_ids'] ?? [];

        // Customer details
        if (
            $customerName === '' ||
            !filter_var($customerEmail, FILTER_VALIDATE_EMAIL) ||
            $customerPhone === ''
        ) {
            throw new DomainException("Please enter valid customer details.");
        }
        if (
            mb_strlen($customerName) > 100 ||
            mb_strlen($customerEmail) > 150 ||
            mb_strlen($customerPhone) > 20
        ) {
            throw new DomainException("One of your details is too long.");
        }

        // Services
        if (!is_array($serviceIds) || empty($serviceIds)) {
            throw new DomainException("Please select at least one salon service.");
        }

        $validServices = [];
        foreach ($services as $service) {
            $validServices[(int)$service['service_id']] = $service;
        }

        foreach ($serviceIds as $serviceId) {
            if (
                !is_string($serviceId) ||
                !ctype_digit($serviceId) ||
                !isset($validServices[(int)$serviceId])
            ) {
                throw new DomainException("Invalid service selection.");
            }
        }
        $serviceIds = array_unique(array_map('intval', $serviceIds));

        // Date and time
        $start = DateTime::createFromFormat('!Y-m-d H:i:s', "$appointmentDate $startTime");

        if (!$start || $start->format('Y-m-d H:i:s') !== "$appointmentDate $startTime") {
            throw new DomainException("Please select a valid appointment date and time.");
        }
        if ($start < new DateTime()) {
            throw new DomainException("You cannot book an appointment for a past time.");
        }

        // Uses services.duration_minutes if present, otherwise 60 minutes each
        $totalMinutes = 0;
        foreach ($serviceIds as $serviceId) {
            $totalMinutes += (int)($validServices[$serviceId]['duration_minutes'] ?? 60);
        }

        $end = (clone $start)->modify("+{$totalMinutes} minutes");
        $opensAt = (clone $start)->setTime(OPENING_HOUR, 0);
        $closesAt = (clone $start)->setTime(CLOSING_HOUR, 0);

        if ($start < $opensAt || $end > $closesAt) {
            throw new DomainException("Your services do not fit within salon hours. Choose an earlier time.");
        }
        $endTime = $end->format('H:i:s');

        // Lock, check availability and save in one transaction
        mysqli_begin_transaction($conn);

        try {
            mysqli_query($conn, "SELECT stylist_id FROM stylists FOR UPDATE");

            $validStylistIds = array_map('intval', array_column($stylists, 'stylist_id'));

            if ($selectedStylist === 'auto') {
                $candidates = $validStylistIds;
            } elseif (
                ctype_digit($selectedStylist) &&
                in_array((int)$selectedStylist, $validStylistIds, true)
            ) {
                $candidates = [(int)$selectedStylist];
            } else {
                throw new DomainException("Invalid stylist selection.");
            }

            $stylistId = null;
            foreach ($candidates as $candidate) {
                if (isStylistAvailable($conn, $candidate, $appointmentDate, $startTime, $endTime)) {
                    $stylistId = $candidate;
                    break;
                }
            }
            if ($stylistId === null) {
                throw new DomainException("No stylist is available for this time slot.");
            }

            $booking = new Booking(
                $customerName,
                $customerEmail,
                $customerPhone,
                $appointmentDate,
                $startTime,
                $endTime,
                $stylistId
            );

            foreach ($serviceIds as $serviceId) {
                $booking->addBookingItem($serviceId, (float)$validServices[$serviceId]['price']);
            }

            $bookingId = $bookingRepository->saveBooking($booking);

            if (!$bookingId) {
                throw new Exception("Failed to save your appointment.");
            }

            mysqli_commit($conn);
        } catch (Throwable $e) {
            mysqli_rollback($conn);
            throw $e;
        }

        // Redirect so a page refresh cannot book twice
        $_SESSION['booking_id'] = $bookingId;
        header('Location: ../views/booking/confirmation.php');
        exit;
    } catch (DomainException $e) {
        $errorMessage = $e->getMessage();
    } catch (Throwable $e) {
        error_log((string)$e);
        $errorMessage = SHOW_ERRORS
            ? $e->getMessage()
            : "Something went wrong. Please try again.";
    }
}
