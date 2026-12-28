<?php

// ==========================================
// 1. INITIALISE DATABASE AND MODELS
// ==========================================

require_once __DIR__ . '/../config/db_connect.php';

require_once __DIR__ . '/../models/Service.php';
require_once __DIR__ . '/../models/Stylist.php';
require_once __DIR__ . '/../models/Booking.php';
require_once __DIR__ . '/../models/BookingRepository.php';
require_once __DIR__ . '/../services/CalComAdapter.php';
require_once __DIR__ . '/../services/BrevoAdapter.php';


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
    return (int) $row['total'] === 0;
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
                !ctype_digit((string) $serviceId) ||
                (int) $serviceId <= 0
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

                $currentStylistId = (int) $stylist['stylist_id'];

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
                !ctype_digit((string) $selectedStylist) ||
                (int) $selectedStylist <= 0
            ) {
                throw new Exception(
                    "Invalid stylist selection."
                );
            }

            $stylistId = (int) $selectedStylist;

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
            if (
                !isStylistAvailable(
                    $conn,
                    $stylistId,
                    $appointmentDate,
                    $startTime,
                    $endTime
                )
            ) {
                throw new Exception(
                    "The selected stylist is not available for this time slot."
                );
            }
        }


        // ==========================================
        // 9. CALL CAL.COM API & CREATE BOOKING ENTITY
        // ==========================================

        // Find selected stylist details (name + event_type_id)
        $stylistInfo = null;
        foreach ($stylists as $st) {
            if ((int) $st['stylist_id'] === $stylistId) {
                $stylistInfo = $st;
                break;
            }
        }
        $stylistName = $stylistInfo['name'] ?? 'Assigned Stylist';
        $eventTypeId = (int) ($stylistInfo['event_type_id'] ?? 0);

        // Build selected service names & total price
        $selectedServiceNames = [];
        $totalPrice = 0.0;
        foreach ($serviceIds as $serviceId) {
            $selectedServiceNames[] = $validServices[$serviceId]['service_name'];
            $totalPrice += (float) $validServices[$serviceId]['price'];
        }
        $servicesSummary = implode(', ', $selectedServiceNames);

        // Load secret API keys from local config/secrets.php (ignored by Git)
        $secretsFile = __DIR__ . '/../config/secrets.php';
        $secrets = file_exists($secretsFile) ? require $secretsFile : [];

        // Sync appointment with Cal.com API (mapped per stylist_id)
        $stylistCalComKeys = $secrets['calcom_keys'] ?? [
            1 => 'YOUR_AINA_CALCOM_API_KEY_HERE',
            2 => 'YOUR_DANIEL_CALCOM_API_KEY_HERE',
        ];

        $calComApiKey = $stylistCalComKeys[$stylistId] ?? 'YOUR_CALCOM_API_KEY_HERE';
        $calComAdapter = new CalComAdapter($calComApiKey, $eventTypeId);

        $calResult = $calComAdapter->createBooking([
            'customer_name' => $customerName,
            'customer_email' => $customerEmail,
            'customer_phone' => $customerPhone,
            'appointment_date' => $appointmentDate,
            'start_time' => $startTime,
            'event_type_id' => $eventTypeId,
            'services' => $servicesSummary
        ]);


        $calcomBookingUid = $calResult['booking_uid'];

        $booking = new Booking(
            $customerName,
            $customerEmail,
            $customerPhone,
            $appointmentDate,
            $startTime,
            $endTime,
            $stylistId
        );
        $booking->setCalcomBookingUid($calcomBookingUid);

        // ==========================================
        // 10. ADD SELECTED SERVICES TO BOOKING
        // ==========================================

        foreach ($serviceIds as $serviceId) {
            $servicePrice = (float) $validServices[$serviceId]['price'];
            $booking->addBookingItem($serviceId, $servicePrice);
        }

        // ==========================================
        // 11. SAVE BOOKING INTO DATABASE
        // ==========================================

        mysqli_begin_transaction($conn);

        try {
            $bookingId = $bookingRepository->saveBooking($booking);

            if (!$bookingId) {
                throw new Exception("Failed to save your appointment.");
            }

            mysqli_commit($conn);
        } catch (Throwable $e) {
            mysqli_rollback($conn);
            throw $e;
        }

        // ==========================================
        // 12. SEND BREVO CONFIRMATION EMAIL & LOAD RECEIPT
        // ==========================================

        // Map each stylist_id to their own stylist email inbox
        $stylistEmails = [
            1 => 'ainaaziss2002@gmail.com', // Aina Sofea's email
            2 => 'yuri44468@gmail.com',     // Daniel Lim's email
        ];
        $assignedStylistEmail = $stylistEmails[$stylistId] ?? 'ainaaziss2002@gmail.com';

        $brevoApiKey = $secrets['brevo_key'] ?? 'YOUR_BREVO_API_KEY_HERE';
        $brevoAdapter = new BrevoAdapter($brevoApiKey);

        $emailPayload = [
            'booking_id' => $bookingId,
            'calcom_booking_uid' => $calcomBookingUid,
            'customer_name' => $customerName,
            'customer_email' => $customerEmail,
            'customer_phone' => $customerPhone,
            'stylist_name' => $stylistName,
            'stylist_email' => $assignedStylistEmail,
            'appointment_date' => $appointmentDate,
            'start_time' => $startTime,
            'end_time' => $endTime,
            'services' => $servicesSummary,
            'total_price' => $totalPrice
        ];


        $emailResult = $brevoAdapter->sendConfirmationEmail($emailPayload);
        $emailPayload['email_status'] = $emailResult['customer']['status'] ?? 'SENT';

        // Log both customer and stylist email deliveries into the `notifications` table
        $notificationLogs = [
            [
                'recipient_email' => $customerEmail,
                'notification_type' => 'CUSTOMER_CONFIRMATION',
                'delivery_status' => $emailResult['customer']['status'] ?? 'FAILED',
                'error_message' => $emailResult['customer']['error'] ?? null
            ],
            [
                'recipient_email' => $assignedStylistEmail,
                'notification_type' => 'STYLIST_ASSIGNMENT',
                'delivery_status' => $emailResult['stylist']['status'] ?? 'FAILED',
                'error_message' => $emailResult['stylist']['error'] ?? null
            ]
        ];

        $notifStmt = mysqli_prepare($conn, "INSERT INTO notifications (booking_id, recipient_email, notification_type, delivery_status, sent_at, error_message) VALUES (?, ?, ?, ?, NOW(), ?)");
        if ($notifStmt) {
            foreach ($notificationLogs as $log) {
                mysqli_stmt_bind_param(
                    $notifStmt,
                    "issss",
                    $bookingId,
                    $log['recipient_email'],
                    $log['notification_type'],
                    $log['delivery_status'],
                    $log['error_message']
                );
                mysqli_stmt_execute($notifStmt);
            }
            mysqli_stmt_close($notifStmt);
        }

        // Render your Digital Confirmation Receipt View
        $booking = $emailPayload;
        require_once __DIR__ . '/../views/booking/confirmation.php';
        exit;

    } catch (Throwable $e) {
        $errorMessage = $e->getMessage();
    }
}

// Retrieve real booked slots & busy stylists from MySQL for the UI grey-out
$unavailableSlotsByDate = [];
$busyStylistsBySlot = [];

$bookedQuery = mysqli_query($conn, "SELECT appointment_date, start_time, stylist_id FROM bookings WHERE appointment_date >= CURDATE()");
if ($bookedQuery) {
    $totalStylistsCount = count($stylists);
    $slotStylistMap = [];

    while ($bRow = mysqli_fetch_assoc($bookedQuery)) {
        $d = $bRow['appointment_date'];
        $t = $bRow['start_time'];
        $sId = (int) $bRow['stylist_id'];

        $slotStylistMap[$d][$t][] = $sId;
        // Track busy stylists per SPECIFIC date AND time slot
        $busyStylistsBySlot[$d][$t][] = $sId;
    }

    // Only grey out a time slot if ALL stylists are booked on that specific date & time
    foreach ($slotStylistMap as $d => $times) {
        foreach ($times as $t => $bookedIds) {
            if ($totalStylistsCount > 0 && count(array_unique($bookedIds)) >= $totalStylistsCount) {
                $unavailableSlotsByDate[$d][] = $t;
            }
        }
    }
}

// Load the Booking Form View (for initial GET load or if validation fails)
require_once __DIR__ . '/../views/booking/index.php';
