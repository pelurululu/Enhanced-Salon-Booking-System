
<?php

// ==========================================
// 1. INITIALISE DATABASE AND MODELS
// ==========================================

require_once __DIR__ . '/../config/db_connect.php';

require_once __DIR__ . '/../models/Service.php';
require_once __DIR__ . '/../models/Stylist.php';
require_once __DIR__ . '/../models/Booking.php';
require_once __DIR__ . '/../models/BookingRepository.php';

// Initialise models and repository
$serviceModel = new Service($conn);
$stylistModel = new Stylist($conn);
$bookingRepository = new BookingRepository($conn);

// Retrieve available services and stylists
$services = $serviceModel->getAll();
$stylists = $stylistModel->getAll();

// Initialise messages
$errorMessage = null;
$successMessage = null;


// ==========================================
// 2. CHECK STYLIST AVAILABILITY
// ==========================================

// Check whether a stylist has an overlapping booking
function isStylistAvailable(
    $conn,
    $stylistId,
    $appointmentDate,
    $startTime,
    $endTime
) {
    $sql = "SELECT COUNT(*) AS total
            FROM bookings
            WHERE stylist_id = ?
            AND appointment_date = ?
            AND start_time < ?
            AND end_time > ?";

    $stmt = mysqli_prepare($conn, $sql);

    if (!$stmt) {
        throw new Exception(
            "Unable to check stylist availability."
        );
    }

    mysqli_stmt_bind_param(
        $stmt,
        "isss",
        $stylistId,
        $appointmentDate,
        $endTime,
        $startTime
    );

    if (!mysqli_stmt_execute($stmt)) {
        mysqli_stmt_close($stmt);

        throw new Exception(
            "Failed to retrieve stylist availability."
        );
    }

    $result = mysqli_stmt_get_result($stmt);
    $row = mysqli_fetch_assoc($result);

    mysqli_stmt_close($stmt);

    // No overlapping bookings means the stylist is available
    return (int)$row['total'] === 0;
}


// ==========================================
// 3. PROCESS BOOKING FORM SUBMISSION
// ==========================================

if ($_SERVER['REQUEST_METHOD'] === 'POST') {


    // Retrieve customer details
    $customerName = trim($_POST['customer_name'] ?? '');
    $customerEmail = trim($_POST['customer_email'] ?? '');
    $customerPhone = trim($_POST['customer_phone'] ?? '');

    // Retrieve selected services
    $serviceIds = $_POST['service_ids'] ?? [];

    // Retrieve appointment details
    $appointmentDate = $_POST['appointment_date'] ?? '';
    $startTime = $_POST['start_time'] ?? '';

    // Retrieve selected stylist
    $selectedStylist = $_POST['stylist_id'] ?? 'auto';


    try {

        // ==========================================
        // 4. VALIDATE CUSTOMER DETAILS
        // ==========================================

        if (
            $customerName === '' ||
            !filter_var($customerEmail, FILTER_VALIDATE_EMAIL) ||
            $customerPhone === ''
        ) {
            throw new Exception(
                "Please enter valid customer details."
            );
        }


        // ==========================================
        // 5. VALIDATE SELECTED SERVICES
        // ==========================================

        if (!is_array($serviceIds) || empty($serviceIds)) {
            throw new Exception(
                "Please select at least one salon service."
            );
        }

        // Create a list of valid services from the database
        $validServices = [];

        foreach ($services as $service) {
            $validServices[$service['service_id']] = $service;
        }

        // Validate service IDs before converting them
        foreach ($serviceIds as $serviceId) {

            if (
                !is_scalar($serviceId) ||
                !ctype_digit((string)$serviceId) ||
                (int)$serviceId <= 0
            ) {
                throw new Exception(
                    "Invalid service selection."
                );
            }
        }

        // Convert IDs into integers and remove duplicates
        $serviceIds = array_unique(
            array_map('intval', $serviceIds)
        );

        // Confirm every selected service exists
        foreach ($serviceIds as $serviceId) {

            if (!isset($validServices[$serviceId])) {
                throw new Exception(
                    "One or more selected services do not exist."
                );
            }
        }


        // ==========================================
        // 6. VALIDATE APPOINTMENT DATE AND TIME
        // ==========================================

        $dateObject = DateTime::createFromFormat(
            '!Y-m-d',
            $appointmentDate
        );

        $startObject = DateTime::createFromFormat(
            '!H:i:s',
            $startTime
        );

        if (
            !$dateObject ||
            $dateObject->format('Y-m-d') !== $appointmentDate ||
            $appointmentDate < date('Y-m-d') ||

            !$startObject ||
            $startObject->format('H:i:s') !== $startTime
        ) {
            throw new Exception(
                "Please select a valid appointment date and time."
            );
        }

        // Prevent bookings for past times today
        $appointmentDateTime = DateTime::createFromFormat(
            '!Y-m-d H:i:s',
            $appointmentDate . ' ' . $startTime
        );

        if (
            $appointmentDateTime < new DateTime()
        ) {
            throw new Exception(
                "You cannot book an appointment for a past time."
            );
        }


        // ==========================================
        // 7. CALCULATE APPOINTMENT END TIME
        // ==========================================

        // TEMPORARY: Assign a fixed one-hour duration.
        // This will be replaced with service-based duration
        // once a duration column is added to salon_services.

        $endObject = clone $startObject;
        $endObject->modify('+1 hour');

        $endTime = $endObject->format('H:i:s');

        // Ensure appointment does not extend beyond closing time
        if ($endTime > '20:00:00') {
            throw new Exception(
                "The selected appointment extends beyond salon operating hours."
            );
        }


        // ==========================================
        // 8. DETERMINE AVAILABLE STYLIST
        // ==========================================

        $stylistId = null;

        if ($selectedStylist === 'auto') {

            // Automatically assign the first available stylist
            foreach ($stylists as $stylist) {

                $currentStylistId = (int)$stylist['stylist_id'];

                $available = isStylistAvailable(
                    $conn,
                    $currentStylistId,
                    $appointmentDate,
                    $startTime,
                    $endTime
                );

                if ($available) {
                    $stylistId = $currentStylistId;
                    break;
                }
            }

            // Stop if no stylist is available
            if ($stylistId === null) {
                throw new Exception(
                    "No stylist is available for this time slot."
                );
            }

        } else {

            // Validate manually selected stylist ID
            if (
                !ctype_digit((string)$selectedStylist) ||
                (int)$selectedStylist <= 0
            ) {
                throw new Exception(
                    "Invalid stylist selection."
                );
            }

            $stylistId = (int)$selectedStylist;

            // Retrieve valid stylist IDs from the database
            $validStylistIds = array_map(
                'intval',
                array_column($stylists, 'stylist_id')
            );

            if (!in_array($stylistId, $validStylistIds, true)) {
                throw new Exception(
                    "The selected stylist does not exist."
                );
            }

            // Check whether the selected stylist is available
            if (!isStylistAvailable(
                $conn,
                $stylistId,
                $appointmentDate,
                $startTime,
                $endTime
            )) {
                throw new Exception(
                    "The selected stylist is not available for this time slot."
                );
            }
        }


        // ==========================================
        // 9. CREATE BOOKING ENTITY
        // ==========================================

        $booking = new Booking(
            $customerName,
            $customerEmail,
            $customerPhone,
            $appointmentDate,
            $startTime,
            $endTime,
            $stylistId
        );


        // ==========================================
        // 10. ADD SELECTED SERVICES TO BOOKING
        // ==========================================

        foreach ($serviceIds as $serviceId) {

            // Retrieve the current service price
            $servicePrice = (float)$validServices[$serviceId]['price'];

            // Attach service ID and price to booking
            $booking->addBookingItem(
                $serviceId,
                $servicePrice
            );
        }


        // ==========================================
        // 11. SAVE BOOKING INTO DATABASE
        // ==========================================

        // Start database transaction
        mysqli_begin_transaction($conn);

        try {

            // Save booking and its selected services
            $bookingId = $bookingRepository->saveBooking($booking);

            if (!$bookingId) {
                throw new Exception(
                    "Failed to save your appointment."
                );
            }

            // Commit all database changes
            mysqli_commit($conn);

            $successMessage =
                "Your appointment has been booked successfully!";

        } catch (Throwable $e) {

            // Roll back changes if any insertion fails
            mysqli_rollback($conn);

            throw $e;
        }

} catch (Throwable $e) {
    $errorMessage = $e->getMessage();
}
}

?>
