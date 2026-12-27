<?php

require_once __DIR__ . '/../services/BookingException.php';

/**
 * Receives requests from the browser, checks the input, passes the work to
 * BookingService, then shows a page or returns JSON.
 */
class BookingController
{
    private BookingService $bookingService;
    private Service $serviceModel;
    private Stylist $stylistModel;

    public function __construct(
        BookingService $bookingService,
        Service $serviceModel,
        Stylist $stylistModel
    ) {
        $this->bookingService = $bookingService;
        $this->serviceModel = $serviceModel;
        $this->stylistModel = $stylistModel;
    }

    /**
     * Show the booking page. After a failed booking, $old refills the form so
     * the customer does not have to type everything again.
     */
    public function showBookingForm(?string $errorMessage = null, array $old = []): void
    {
        $services = $this->serviceModel->getAll();
        $stylists = $this->stylistModel->getAll();

        require __DIR__ . '/../views/booking/index.php';
    }

    /**
     * Return the open slots for one date as JSON. JavaScript on the booking
     * page calls this when the customer picks a date.
     */
    public function getAvailableSlots(): void
    {
        header('Content-Type: application/json');

        try {
            $date = $this->readText($_GET, 'date');
            $this->validateDate($date);
            $stylistIdsByTime = $this->bookingService->getAvailableStylists($date);
        } catch (BookingException $e) {
            http_response_code(400);
            echo json_encode(['status' => 'error', 'message' => $e->getMessage()]);
            return;
        }

        $slots = [];

        foreach ($stylistIdsByTime as $time => $stylistIds) {
            $slots[] = ['time' => $time, 'stylist_ids' => $stylistIds];
        }

        echo json_encode(['status' => 'success', 'date' => $date, 'slots' => $slots]);
    }

    /** Handle the submitted booking form. */
    public function submitBooking(): void
    {
        try {
            $request = $this->readBookingRequest();
            $_SESSION['confirmed_booking'] = $this->bookingService->bookAppointment($request);
        } catch (BookingException $e) {
            // Expected problem, e.g. the slot was taken. Safe to show.
            $this->showBookingForm($e->getMessage(), $_POST);
            return;
        } catch (Throwable $e) {
            // Unexpected problem. Log the details, but do not show them.
            error_log((string) $e);
            $this->showBookingForm('Something went wrong on our side. Please try again.', $_POST);
            return;
        }

        // Redirect so that refreshing the page does not book a second time.
        header('Location: index.php?action=confirmation');
        exit;
    }

    /** Show the receipt for the booking this customer just made. */
    public function showConfirmation(): void
    {
        if (!isset($_SESSION['confirmed_booking'])) {
            header('Location: index.php');
            exit;
        }

        $booking = $_SESSION['confirmed_booking'];

        require __DIR__ . '/../views/booking/confirmation.php';
    }

    /**
     * Read and check the form. The browser also checks it, but a browser check
     * can be skipped, so the server must always check again.
     */
    private function readBookingRequest(): array
    {
        $request = [
            'customer_name' => $this->readText($_POST, 'customer_name'),
            'customer_email' => $this->readText($_POST, 'customer_email'),
            'customer_phone' => $this->readText($_POST, 'customer_phone'),
            'appointment_date' => $this->readText($_POST, 'appointment_date'),
            'start_time' => $this->readText($_POST, 'start_time'),
            'stylist_id' => $this->readText($_POST, 'stylist_id') ?: 'auto',
            'service_ids' => $_POST['service_ids'] ?? [],
        ];

        // The length limits match the columns in the bookings table.
        if ($request['customer_name'] === '' || mb_strlen($request['customer_name']) > 100) {
            throw new BookingException('Please enter your name (up to 100 characters).');
        }

        if (
            !filter_var($request['customer_email'], FILTER_VALIDATE_EMAIL) ||
            strlen($request['customer_email']) > 150
        ) {
            throw new BookingException('Please enter a valid email address.');
        }

        if (!preg_match('/^\+?[0-9][0-9 \-]{7,18}$/', $request['customer_phone'])) {
            throw new BookingException('Please enter a valid phone number, for example 012-3456789.');
        }

        if (!is_array($request['service_ids']) || $request['service_ids'] === []) {
            throw new BookingException('Please select at least one salon service.');
        }

        foreach ($request['service_ids'] as $serviceId) {
            if (!is_string($serviceId) || !ctype_digit($serviceId)) {
                throw new BookingException('Invalid service selection.');
            }
        }

        if ($request['stylist_id'] !== 'auto' && !ctype_digit($request['stylist_id'])) {
            throw new BookingException('Invalid stylist selection.');
        }

        $this->validateDate($request['appointment_date']);

        if (!preg_match('/^([01]\d|2[0-3]):[0-5]\d:00$/', $request['start_time'])) {
            throw new BookingException('Please select an appointment time.');
        }

        return $request;
    }

    private function validateDate(string $date): void
    {
        $parsed = DateTimeImmutable::createFromFormat('!Y-m-d', $date);

        // Comparing the text again rejects impossible dates such as 2026-02-31.
        if (!$parsed || $parsed->format('Y-m-d') !== $date || $date < date('Y-m-d')) {
            throw new BookingException('Please choose a valid date, today or later.');
        }
    }

    /** Read one text value. Returns '' if it is missing or is not text. */
    private function readText(array $source, string $key): string
    {
        $value = $source[$key] ?? '';

        return is_string($value) ? trim($value) : '';
    }
}
