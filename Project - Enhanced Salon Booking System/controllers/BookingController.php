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
require_once __DIR__ . '/../services/CalComAdapter.php';
require_once __DIR__ . '/../services/BrevoAdapter.php';
require_once __DIR__ . '/../middleware/BookingIntegrationMiddleware.php';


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

<<<<<<< HEAD
// Load Cal.com API keys
$secretsFile = __DIR__ . '/../config/secrets.php';
$secrets = file_exists($secretsFile) ? require $secretsFile : [];
$calComKeys = $secrets['calcom_keys'] ?? [];

// Initialise messages
$errorMessage = null;
$successMessage = null;

// ==========================================
// AJAX: GET AVAILABILITY FOR SELECTED DATE
// ==========================================

if (($_GET['action'] ?? '') === 'availability') {

    header('Content-Type: application/json');

    $requestedDate = $_GET['date'] ?? '';

    $dateObject = DateTime::createFromFormat('!Y-m-d', $requestedDate);

    if (
        !$dateObject ||
        $dateObject->format('Y-m-d') !== $requestedDate ||
        $requestedDate < date('Y-m-d')
    ) {
        http_response_code(400);
        echo json_encode(['error' => 'Invalid appointment date.']);
        exit;
    }

    $availableSlots = [
        '10:00:00',
        '11:30:00',
        '14:00:00',
        '15:30:00',
        '17:00:00'
    ];

    $busyStylistsBySlot = [];

    foreach ($stylists as $stylist) {

        $stylistId = (int) $stylist['stylist_id'];
        $eventTypeId = (int) ($stylist['event_type_id'] ?? 0);
        $apiKey = $calComKeys[$stylistId] ?? '';

        $checkedCalCom = false;

        // Check this stylist's Cal.com availability
        if (
            $apiKey !== '' &&
            strpos($apiKey, 'YOUR_') !== 0 &&
            $eventTypeId > 0
        ) {

            $adapter = new CalComAdapter($apiKey, $eventTypeId);

            $calComAvailability = $adapter->getAvailableSlots(
                $requestedDate,
                $requestedDate
            );

            if ($calComAvailability !== null) {

                $checkedCalCom = true;

                $openTimes = $calComAvailability[$requestedDate] ?? [];

                foreach ($availableSlots as $slot) {

                    if (!in_array($slot, $openTimes, true)) {
                        $busyStylistsBySlot[$requestedDate][$slot][] = $stylistId;
                    }

                }
            }
        }

        // Use local database if Cal.com is not configured or unavailable
        if (!$checkedCalCom) {

            $sql = "SELECT start_time, end_time
                    FROM bookings
                    WHERE stylist_id = ?
                    AND appointment_date = ?";

            $stmt = mysqli_prepare($conn, $sql);

            if (!$stmt) {
                http_response_code(500);
                echo json_encode(['error' => 'Unable to check availability.']);
                exit;
            }

            mysqli_stmt_bind_param(
                $stmt,
                "is",
                $stylistId,
                $requestedDate
            );

            mysqli_stmt_execute($stmt);
            $result = mysqli_stmt_get_result($stmt);

            $existingBookings = [];

            while ($row = mysqli_fetch_assoc($result)) {
                $existingBookings[] = $row;
            }

            mysqli_stmt_close($stmt);

            foreach ($availableSlots as $slot) {

                $slotStart = new DateTime($requestedDate . ' ' . $slot);
                $slotEnd = (clone $slotStart)->modify('+1 hour');

                foreach ($existingBookings as $booking) {

                    $bookingStart = new DateTime(
                        $requestedDate . ' ' . $booking['start_time']
                    );

                    $bookingEnd = new DateTime(
                        $requestedDate . ' ' . $booking['end_time']
                    );

                    // Check for overlapping appointments
                    if (
                        $slotStart < $bookingEnd &&
                        $slotEnd > $bookingStart
                    ) {
                        $busyStylistsBySlot[$requestedDate][$slot][] = $stylistId;
                        break;
                    }
                }
            }
        }
    }

    // Determine which time slots are unavailable for EVERY stylist
    $unavailableSlots = [];

    foreach ($availableSlots as $slot) {

        $busyIds = $busyStylistsBySlot[$requestedDate][$slot] ?? [];

        if (count(array_unique($busyIds)) >= count($stylists)) {
            $unavailableSlots[] = $slot;
        }
    }

    echo json_encode([
        'unavailableSlots' => $unavailableSlots,
        'busyStylistsBySlot' => $busyStylistsBySlot
    ]);

    exit;
}

// ==========================================
// 1B. LOAD LIVE AVAILABILITY (CAL.COM API V2 + MYSQL FALLBACK)
// ==========================================
$unavailableSlotsByDate = [];
$busyStylistsBySlot = [];

$secretsFile = __DIR__ . '/../config/secrets.php';
$secrets = file_exists($secretsFile) ? require $secretsFile : [];
$calComKeys = $secrets['calcom_keys'] ?? [];

$totalStylistsCount = count($stylists);
$slotStylistMap = [];
$calComSynced = false;

foreach ($stylists as $st) {
    $sId = (int) $st['stylist_id'];
    $eId = (int) ($st['event_type_id'] ?? 0);
    $key = $calComKeys[$sId] ?? '';

    if ($key !== '' && strpos($key, 'YOUR_') !== 0) {
        $adapter = new CalComAdapter($key, $eId);
        $liveBookings = $adapter->getUpcomingBookings();

        if ($liveBookings !== null) {
            $calComSynced = true;
            foreach ($liveBookings as $lb) {
                $d = $lb['date'];
                $t = $lb['time'];
                $slotStylistMap[$d][$t][] = $sId;
                $busyStylistsBySlot[$d][$t][] = $sId;
            }

            // Grey out any standard salon slot outside this stylist's Cal.com working hours
            $salonStandardSlots = ['10:00:00', '11:30:00', '14:00:00', '15:30:00', '17:00:00'];
            $openSlotsMap = $adapter->getAvailableSlots(date('Y-m-d'), date('Y-m-d', strtotime('+14 days')));

            if ($openSlotsMap !== null) {
                foreach ($openSlotsMap as $d => $openTimes) {
                    foreach ($salonStandardSlots as $stdTime) {
                        if (!in_array($stdTime, $openTimes, true) && !in_array($sId, $busyStylistsBySlot[$d][$stdTime] ?? [], true)) {
                            $slotStylistMap[$d][$stdTime][] = $sId;
                            $busyStylistsBySlot[$d][$stdTime][] = $sId;
                        }
                    }
                }
            }
        }
    }
}

// Fallback to local MySQL bookings only if Cal.com API keys are not configured
if (!$calComSynced) {
    $bookedQuery = mysqli_query($conn, "SELECT appointment_date, start_time, stylist_id FROM bookings WHERE appointment_date >= CURDATE()");
    if ($bookedQuery) {
        while ($bRow = mysqli_fetch_assoc($bookedQuery)) {
            $d = $bRow['appointment_date'];
            $t = $bRow['start_time'];
            $sId = (int) $bRow['stylist_id'];

            $slotStylistMap[$d][$t][] = $sId;
            $busyStylistsBySlot[$d][$t][] = $sId;
        }
    }
}

// Only grey out a time slot if ALL stylists are booked or off-shift on that specific date & time
foreach ($slotStylistMap as $d => $times) {
    foreach ($times as $t => $bookedIds) {
        if ($totalStylistsCount > 0 && count(array_unique($bookedIds)) >= $totalStylistsCount) {
            $unavailableSlotsByDate[$d][] = $t;
        }
    }
}


// ==========================================
// 2. CHECK STYLIST AVAILABILITY
// ==========================================

// Check whether a stylist has an overlapping booking (Cal.com live first, MySQL fallback)
function isStylistAvailable(
    $conn,
    $stylistId,
    $appointmentDate,
    $startTime,
    $endTime
) {
    global $calComKeys, $stylists;

    // Find the selected stylist's Cal.com event type
    $stylistInfo = null;

    foreach ($stylists as $stylist) {

        if ((int) $stylist['stylist_id'] === (int) $stylistId) {
            $stylistInfo = $stylist;
            break;
        }
    }

    if (!$stylistInfo) {
        return false;
    }

    $eventTypeId = (int) ($stylistInfo['event_type_id'] ?? 0);
    $apiKey = $calComKeys[$stylistId] ?? '';

    // Check live Cal.com availability
    if (
        $apiKey !== '' &&
        strpos($apiKey, 'YOUR_') !== 0 &&
        $eventTypeId > 0
    ) {

        $adapter = new CalComAdapter($apiKey, $eventTypeId);

        $availability = $adapter->getAvailableSlots(
            $appointmentDate,
            $appointmentDate
        );

        if ($availability !== null) {

            $openTimes = $availability[$appointmentDate] ?? [];

            return in_array($startTime, $openTimes, true);
        }
    }

    // Fall back to MySQL overlap checking
    $sql = "SELECT COUNT(*) AS total
            FROM bookings
            WHERE stylist_id = ?
            AND appointment_date = ?
            AND start_time < ?
            AND end_time > ?";

    $stmt = mysqli_prepare($conn, $sql);

    if (!$stmt) {
        throw new Exception("Unable to check stylist availability.");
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
        throw new Exception("Failed to retrieve stylist availability.");
    }

    $result = mysqli_stmt_get_result($stmt);
    $row = mysqli_fetch_assoc($result);

    mysqli_stmt_close($stmt);

    return (int) $row['total'] === 0;
=======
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
>>>>>>> origin/main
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
<<<<<<< HEAD
                !is_scalar($serviceId) ||
                !ctype_digit((string) $serviceId) ||
                (int) $serviceId <= 0
=======
                !is_string($serviceId) ||
                !ctype_digit($serviceId) ||
                !isset($validServices[(int)$serviceId])
>>>>>>> origin/main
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

<<<<<<< HEAD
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
        // 9. ROUTE BOOKING THROUGH INTEGRATION MIDDLEWARE
        // ==========================================

        $stylistInfo = null;
        foreach ($stylists as $st) {
            if ((int) $st['stylist_id'] === $stylistId) {
                $stylistInfo = $st;
                break;
            }
        }
        $stylistName = $stylistInfo['name'] ?? 'Assigned Stylist';
        $eventTypeId = (int) ($stylistInfo['event_type_id'] ?? 0);

        $selectedServiceNames = [];
        $bookingItems = [];
        $totalPrice = 0.0;

        foreach ($serviceIds as $serviceId) {
            $price = (float) $validServices[$serviceId]['price'];
            $selectedServiceNames[] = $validServices[$serviceId]['service_name'];
            $bookingItems[] = [
                'service_id' => $serviceId,
                'price' => $price
            ];
            $totalPrice += $price;
        }

        $middleware = new BookingIntegrationMiddleware($conn, $bookingRepository);
        $booking = $middleware->processBookingPipeline([
            'customer_name' => $customerName,
            'customer_email' => $customerEmail,
            'customer_phone' => $customerPhone,
            'appointment_date' => $appointmentDate,
            'start_time' => $startTime,
            'end_time' => $endTime,
            'stylist_id' => $stylistId,
            'stylist_name' => $stylistName,
            'event_type_id' => $eventTypeId,
            'services_summary' => implode(', ', $selectedServiceNames),
            'items' => $bookingItems,
            'total_price' => $totalPrice
        ]);

        // Render Digital Confirmation Receipt View
        require_once __DIR__ . '/../views/booking/confirmation.php';
        exit;


    } catch (Throwable $e) {
        $errorMessage = $e->getMessage();
    }
}

// Load the Booking Form View (for initial GET load or if validation fails)
require_once __DIR__ . '/../views/booking/index.php';
=======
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
>>>>>>> origin/main
