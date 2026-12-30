<?php
// ==========================================
// 1. DATABASE CONNECTION
// ==========================================

require_once __DIR__ . '/../../config/db_connect.php';


// ==========================================
// 2. RETRIEVE BOOKING ID
// ==========================================

if (session_status() !== PHP_SESSION_ACTIVE) {
    session_start();
}

$bookingId = $_SESSION['booking_id'] ?? null;

if (!$bookingId || !ctype_digit((string)$bookingId)) {
    die("Invalid booking reference.");
}


// ==========================================
// 3. RETRIEVE BOOKING AND STYLIST DETAILS
// ==========================================

$sql = "SELECT
            b.*,
            s.name AS stylist_name
        FROM bookings b
        LEFT JOIN stylists s
            ON b.stylist_id = s.stylist_id
        WHERE b.booking_id = ?";

$stmt = mysqli_prepare($conn, $sql);

if (!$stmt) {
    die("Unable to retrieve booking details.");
}

mysqli_stmt_bind_param($stmt, "i", $bookingId);
mysqli_stmt_execute($stmt);

$result = mysqli_stmt_get_result($stmt);
$booking = mysqli_fetch_assoc($result);

mysqli_stmt_close($stmt);

if (!$booking) {
    die("Booking not found.");
}


// ==========================================
// 4. RETRIEVE SELECTED SERVICES
// ==========================================

$sql = "SELECT
            ss.service_name,
            bi.price_at_booking AS price
        FROM booking_items bi
        JOIN services ss
            ON bi.service_id = ss.service_id
        WHERE bi.booking_id = ?";

$stmt = mysqli_prepare($conn, $sql);

if (!$stmt) {
    die("Unable to retrieve booking services.");
}

mysqli_stmt_bind_param($stmt, "i", $bookingId);
mysqli_stmt_execute($stmt);

$result = mysqli_stmt_get_result($stmt);

$serviceNames = [];
$totalPrice = 0;

while ($item = mysqli_fetch_assoc($result)) {
    $serviceNames[] = $item['service_name'];
    $totalPrice += (float)$item['price'];
}

mysqli_stmt_close($stmt);


// ==========================================
// 5. PREPARE BOOKING RECEIPT DATA
// ==========================================

$booking['services'] = implode(', ', $serviceNames);
$booking['total_price'] = $totalPrice;

// Temporary until Brevo email integration
$booking['email_status'] = 'PENDING';


$bootstrapCss = 'https://' . 'cdn.jsdelivr.net/npm/bootstrap@5.3.3/dist/css/bootstrap.min.css';
$bootstrapIcons = 'https://' . 'cdn.jsdelivr.net/npm/bootstrap-icons@1.11.3/font/bootstrap-icons.min.css';
$googleFonts = 'https://' . 'fonts.' . 'googleapis.com' . '/css2?family=Playfair+Display:ital,wght@0,500;0,600;1,400&family=Plus+Jakarta+Sans:wght@400;500;600;700&display=swap';

$isViewDir = (strpos($_SERVER['SCRIPT_NAME'], '/views/') !== false);
$assetBase = $isViewDir ? '../../public' : '../public';
$bookingHomeUrl = $isViewDir ? 'index.php' : 'index.php?action=book';

?>
<!DOCTYPE html>
<html lang="en">

<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Booking Confirmed | Enhanced Salon Booking System</title>
    <link rel="stylesheet" href="<?= $googleFonts ?>">
    <link rel="stylesheet" href="<?= $bootstrapCss ?>">
    <link rel="stylesheet" href="<?= $bootstrapIcons ?>">
    <link rel="stylesheet" href="<?= $assetBase ?>/css/salon-theme.css">
</head>

<body>

    <!-- Minimalist Navbar -->
    <nav class="navbar navbar-boutique py-3">
        <div class="container justify-content-center">
            <a class="navbar-brand font-editorial fs-3 fw-semibold text-dark m-0" href="<?= $bookingHomeUrl ?>">
                Luxe Studio Salon
            </a>
        </div>
    </nav>

    <!-- Borderless Split-Collage Confirmation -->
    <section class="min-vh-100 d-flex align-items-stretch">
        <div class="container-fluid px-0">
            <div class="row g-0 min-vh-100">
                <!-- Left Full-Bleed Blush Status Panel -->
                <div class="col-lg-5 collage-block-blush p-5 d-flex flex-column justify-content-center">
                    <div class="mx-auto" style="max-width: 420px;">
                        <div class="mb-4 d-inline-flex align-items-center justify-content-center rounded-circle bg-white"
                            style="width: 72px; height: 72px; color: var(--rose-deep);">
                            <i class="bi bi-check2-circle fs-1"></i>
                        </div>

                        <span class="step-pill mb-3">Reservation Confirmed</span>
                        <h1 class="font-editorial display-4 fw-semibold mb-3" style="line-height: 1.1;">
                            Appointment <em>Confirmed!</em>
                        </h1>
                        <p class="text-muted mb-4" style="line-height: 1.7;">
                            Your slot has been reserved on Cal.com and saved to the Luxe Studio Salon Booking System.
                        </p>

                        <?php if (($booking['email_status'] ?? 'SENT') === 'SENT'): ?>
                            <div class="py-2 px-3 rounded-pill d-inline-flex align-items-center small bg-white"
                                style="color: #166534;">
                                <i class="bi bi-envelope-check-fill me-2"></i>
                                Confirmation email sent to <strong class="ms-1">
                                    <?= htmlspecialchars($booking['customer_email']) ?>
                                </strong>
                            </div>
                        <?php else: ?>
                            <div
                                class="py-2 px-3 rounded-pill d-inline-flex align-items-center small bg-white text-warning-emphasis">
                                <i class="bi bi-exclamation-circle-fill me-2"></i>
                                Booking saved, email notification queued.
                            </div>
                        <?php endif; ?>
                    </div>
                </div>

                <!-- Right Cream Digital Receipt Panel -->
                <div class="col-lg-7 collage-block-cream p-5 d-flex flex-column justify-content-center">
                    <div class="mx-auto w-100" style="max-width: 540px;">
                        <span class="step-pill mb-2">Digital Receipt</span>
                        <h3 class="font-editorial fw-semibold mb-4">Booking <em>Summary</em></h3>

                        <div class="border-top" style="border-color: var(--hairline) !important;">
                            <div class="d-flex justify-content-between py-3 border-bottom"
                                style="border-color: var(--hairline) !important;">
                                <span class="text-muted small text-uppercase" style="letter-spacing: 0.08em;">Cal.com
                                    Reference ID</span>
                                <span class="fw-bold" style="color: var(--rose-deep);">
                                    <?= htmlspecialchars($booking['calcom_booking_uid']) ?>
                                </span>
                            </div>
                            <div class="d-flex justify-content-between py-3 border-bottom"
                                style="border-color: var(--hairline) !important;">
                                <span class="text-muted small text-uppercase" style="letter-spacing: 0.08em;">Customer
                                    Name</span>
                                <span class="fw-semibold">
                                    <?= htmlspecialchars($booking['customer_name']) ?>
                                </span>
                            </div>
                            <div class="d-flex justify-content-between py-3 border-bottom"
                                style="border-color: var(--hairline) !important;">
                                <span class="text-muted small text-uppercase" style="letter-spacing: 0.08em;">Assigned
                                    Stylist</span>
                                <span class="fw-semibold">
                                    <?= htmlspecialchars($booking['stylist_name']) ?>
                                </span>
                            </div>
                            <div class="d-flex justify-content-between py-3 border-bottom"
                                style="border-color: var(--hairline) !important;">
                                <span class="text-muted small text-uppercase" style="letter-spacing: 0.08em;">Date &amp;
                                    Time</span>
                                <span class="fw-semibold">
                                    <?= htmlspecialchars($booking['appointment_date']) ?> at
                                    <?= date('h:i A', strtotime($booking['start_time'])) ?>
                                </span>
                            </div>
                            <div class="py-3 border-bottom" style="border-color: var(--hairline) !important;">
                                <span class="text-muted small text-uppercase d-block mb-1"
                                    style="letter-spacing: 0.08em;">Selected Services</span>
                                <span class="fw-semibold">
                                    <?= htmlspecialchars($booking['services']) ?>
                                </span>
                            </div>
                            <div class="d-flex justify-content-between align-items-baseline pt-4 mb-5">
                                <span class="text-uppercase small fw-bold" style="letter-spacing: 0.08em;">Total
                                    Amount</span>
                                <span class="font-editorial display-6 fw-semibold" style="color: var(--rose-deep);">RM
                                    <?= number_format((float) $booking['total_price'], 2) ?>
                                </span>
                            </div>
                        </div>

                        <div class="d-flex flex-wrap gap-3">
                            <button onclick="window.print()" class="btn btn-pill-outline">
                                <i class="bi bi-printer me-2"></i>Print Receipt
                            </button>
                            <a href="<?= $bookingHomeUrl ?>" class="btn btn-pill-solid">
                                Book Another Appointment <i class="bi bi-arrow-right ms-2"></i>
                            </a>
                        </div>
                    </div>
                </div>
            </div>
        </div>
    </section>

</body>

</html>
