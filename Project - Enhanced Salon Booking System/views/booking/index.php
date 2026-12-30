<?php
$services = $services ?? [
    ['service_id' => 1, 'service_name' => 'Signature Haircut & Wash', 'description' => 'Precision cut, relaxing scalp wash, and blow-dry styling.', 'price' => '45.00'],
    ['service_id' => 2, 'service_name' => 'Keratin Hair Spa Treatment', 'description' => 'Deep conditioning repair mask with steam therapy.', 'price' => '120.00'],
    ['service_id' => 3, 'service_name' => 'Full Hair Coloring', 'description' => 'Ammonia-free gloss color tailored to your tone.', 'price' => '180.00'],
];
$stylists = $stylists ?? [
    ['stylist_id' => 1, 'name' => 'Aina Sofea (Senior Stylist)'],
    ['stylist_id' => 2, 'name' => 'Daniel Lim (Color Specialist)'],
];
$availableSlots = $availableSlots ?? ['10:00:00', '11:30:00', '14:00:00', '15:30:00', '17:00:00'];
$errorMessage = $errorMessage ?? null;

$bootstrapCss = 'https://' . 'cdn.jsdelivr.net/npm/bootstrap@5.3.3/dist/css/bootstrap.min.css';
$bootstrapIcons = 'https://' . 'cdn.jsdelivr.net/npm/bootstrap-icons@1.11.3/font/bootstrap-icons.min.css';
$bootstrapJs = 'https://' . 'cdn.jsdelivr.net/npm/bootstrap@5.3.3/dist/js/bootstrap.bundle.min.js';
$googleFonts = 'https://' . 'fonts.' . 'googleapis.com' . '/css2?family=Playfair+Display:ital,wght@0,500;0,600;1,400&family=Plus+Jakarta+Sans:wght@400;500;600;700&display=swap';

$isViewDir = (strpos($_SERVER['SCRIPT_NAME'], '/views/') !== false);
$assetBase = $isViewDir ? '../../public' : '../public';
$bookingHomeUrl = $isViewDir ? 'index.php' : 'index.php?action=book';
$adminLoginUrl = $isViewDir ? '../admin/login.php' : '../admin/login.php';

$heroImg = $assetBase . '/images/hero-salon.jpg';
$collageImg1 = $assetBase . '/images/hero-salon5.jpg';
$collageImg2 = $assetBase . '/images/hero-salon4.jpg';
?>
<!DOCTYPE html>
<html lang="en">

<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Book an Appointment | Enhanced Salon Booking System</title>
    <link rel="stylesheet" href="<?= $googleFonts ?>">
    <link rel="stylesheet" href="<?= $bootstrapCss ?>">
    <link rel="stylesheet" href="<?= $bootstrapIcons ?>">
    <link rel="stylesheet" href="<?= $assetBase ?>/css/salon-theme.css?v=10">
</head>

<body>

    <!-- Top Announcement Strip -->
    <div class="promo-strip text-center py-2">
        Welcome to Luxe Studio Salon &bull; Online Salon Appointment Scheduling
    </div>

    <!-- Centered Editorial Navbar -->
    <nav class="navbar navbar-boutique sticky-top py-3">
        <div class="container d-flex justify-content-between align-items-center">
            <!-- Left Nav Links -->
            <div class="d-none d-md-flex align-items-center gap-4" style="flex: 1;">
                <a href="#menu-section" class="text-decoration-none text-dark small fw-medium">Services</a>
                <a href="#schedule-section" class="text-decoration-none text-dark small fw-medium">Schedule</a>
            </div>

            <!-- Centered Brand Title -->
            <a class="navbar-brand font-editorial fs-3 fw-semibold text-dark mx-auto m-0" href="index.php">
                Luxe Studio Salon
            </a>

            <!-- Right Salon Hours (Balances Left Links Cleanly) -->
            <div class="d-none d-md-flex justify-content-end align-items-center" style="flex: 1;">
                <span class="text-muted small fw-medium">
                    <i class="bi bi-clock me-1" style="color: var(--rose-deep);"></i>Tue – Sun &bull; 10AM – 8PM
                </span>
            </div>
        </div>
    </nav>


    <!-- 1. SPLIT COLLAGE HERO -->
    <section class="collage-block-cream">
        <div class="container-fluid px-0">
            <div class="row g-0 align-items-center">
                <!-- Left Blush Arch Panel -->
                <div
                    class="col-lg-6 collage-block-blush pt-5 px-4 px-md-5 d-flex justify-content-center align-items-end">
                    <img src="<?= $heroImg ?>" alt="Luxe Studio Salon" class="collage-arch-lg">
                </div>
                <!-- Right Editorial Copy Panel -->
                <div class="col-lg-6 py-5 px-4 px-md-5">
                    <div class="mx-auto" style="max-width: 480px;">
                        <span class="step-pill mb-3">Salon Booking System</span>
                        <h1 class="font-editorial display-4 fw-semibold mb-4" style="line-height: 1.12;">
                            Book Your <em>Salon</em> Appointment.
                        </h1>
                        <p class="text-muted mb-4" style="line-height: 1.7;">
                            Select your services, preferred stylist, and live available time slot—with automated
                            confirmation receipts sent directly to your inbox.
                        </p>
                        <a href="#menu-section" class="btn btn-pill-outline">
                            Book Appointment <i class="bi bi-arrow-right ms-2"></i>
                        </a>
                    </div>
                </div>
            </div>
        </div>
    </section>

    <!-- Editorial Ticker Strip -->
    <div class="marquee-strip py-2 text-center">
        TAILORED HAIR CARE &nbsp;/&nbsp; REAL-TIME AVAILABILITY &nbsp;/&nbsp; SEAMLESS SCHEDULING &nbsp;/&nbsp; EXPERT
        STYLISTS &nbsp;/&nbsp; BOOK YOUR VISIT
    </div>

    <?php if ($errorMessage): ?>
        <div class="container pt-4">
            <div class="alert alert-danger border-0 rounded-0 shadow-sm">
                <i class="bi bi-exclamation-circle-fill me-2"></i>
                <?= htmlspecialchars($errorMessage) ?>
            </div>
        </div>
    <?php endif; ?>

    <form
        action="/Enhanced-Salon-Booking-System/Project%20-%20Enhanced%20Salon%20Booking%20System/public/index.php?action=book"
        method="POST">

        <!-- 2. FULL-BLEED BLUSH SERVICE MENU BAND (Borderless Rows) -->
        <section id="menu-section" class="collage-block-blush py-5">
            <div class="container py-lg-4">
                <div class="row align-items-end mb-4">
                    <div class="col-md-7">
                        <span class="step-pill mb-2">Step 01 &bull; Services</span>
                        <h2 class="font-editorial display-5 fw-semibold mb-0">Select Salon <em>Services</em></h2>
                    </div>
                    <div class="col-md-5 text-md-end mt-2 mt-md-0">
                        <small class="text-muted">Tick one or more services below</small>
                    </div>
                </div>

                <div class="mt-4">
                    <?php foreach ($services as $service): ?>
                        <label class="service-menu-row">
                            <div class="row align-items-center g-2">
                                <div class="col-md-5 d-flex align-items-center gap-3">
                                    <input class="form-check-input service-checkbox mt-0" type="checkbox"
                                        name="service_ids[]" value="<?= $service['service_id'] ?>"
                                        data-price="<?= (float) $service['price'] ?>">
                                    <span class="font-editorial fs-3 fw-medium">
                                        <?= htmlspecialchars($service['service_name']) ?>
                                    </span>
                                </div>
                                <div class="col-md-5">
                                    <span class="text-muted small">
                                        <?= htmlspecialchars($service['description'] ?? '') ?>
                                    </span>
                                </div>
                                <div class="col-md-2 text-md-end">
                                    <span class="fw-bold fs-6" style="color: var(--rose-deep);">RM
                                        <?= number_format((float) $service['price'], 2) ?>
                                    </span>
                                </div>
                            </div>
                        </label>
                    <?php endforeach; ?>
                </div>
            </div>
        </section>

        <!-- 3. SPLIT TWO-COLUMN COLLAGE: SCHEDULE & ARCH GALLERY -->
        <section id="schedule-section" class="collage-block-cream py-5">
            <div class="container py-lg-4">
                <div class="row g-5 align-items-center">
                    <!-- Left Arch Collage Column -->
                    <div class="col-lg-5">
                        <div class="row g-3 align-items-end">
                            <div class="col-6">
                                <img src="<?= $collageImg1 ?>" alt="Salon Styling" class="collage-arch-sm">
                                <p class="font-editorial fst-italic text-center small mt-2 mb-0 text-muted">Haircut
                                    &amp; Wash</p>
                            </div>
                            <div class="col-6">
                                <img src="<?= $collageImg2 ?>" alt="Hair Spa Treatment" class="collage-arch-sm"
                                    style="height: 280px;">
                                <p class="font-editorial fst-italic text-center small mt-2 mb-0 text-muted">Spa &amp;
                                    Coloring</p>
                            </div>
                        </div>
                    </div>

                    <!-- Right Borderless Schedule Controls (Date First -> Reveal Time Slots & Stylists) -->
                    <div class="col-lg-7 ps-lg-5">
                        <span class="step-pill mb-2">Step 02 &bull; Schedule</span>
                        <h2 class="font-editorial display-5 fw-semibold mb-4">Choose Date, Slot &amp; <em>Stylist</em>
                        </h2>

                        <!-- 1. Appointment Date First (Starts empty so user must pick a date) -->
                        <div class="mb-4" style="max-width: 320px;">
                            <label class="form-label small text-uppercase fw-semibold text-muted"
                                style="letter-spacing: 0.08em;">
                                1. Appointment Date
                            </label>
                            <input type="date" id="appointment_date" name="appointment_date"
                                class="form-control input-editorial" min="<?= date('Y-m-d') ?>" value="" required>
                            <small id="date-helper-text" class="text-muted d-block mt-2">
                                <i class="bi bi-calendar-event me-1"></i>Select a date above to view available time
                                slots &amp; stylists.
                            </small>
                        </div>

                        <!-- Hidden until the user picks an Appointment Date -->
                        <div id="slot-and-stylist-wrapper" class="d-none schedule-reveal">
                            <!-- 2. Available Time Slots Second (Unavailable slots greyed out) -->
                            <div class="mb-4">
                                <label class="form-label small text-uppercase fw-semibold text-muted d-block mb-3"
                                    style="letter-spacing: 0.08em;">
                                    2. Available Time Slots <span class="text-muted fw-normal">(Greyed out =
                                        Unavailable)</span>
                                </label>
                                <div class="d-flex flex-wrap gap-2">
                                    <?php foreach ($availableSlots as $idx => $slot): ?>
                                        <input type="radio" class="btn-check slot-radio" name="start_time"
                                            id="slot_<?= $idx ?>" value="<?= $slot ?>" required>
                                        <label class="btn btn-slot" for="slot_<?= $idx ?>">
                                            <?= date('h:i A', strtotime($slot)) ?>
                                        </label>
                                    <?php endforeach; ?>
                                </div>
                            </div>

                            <!-- 3. Preferred Stylist Third (Greyed out if unavailable) -->
                            <div>
                                <label class="form-label small text-uppercase fw-semibold text-muted d-block mb-3"
                                    style="letter-spacing: 0.08em;">
                                    3. Preferred Stylist <span class="text-muted fw-normal">(Greyed out =
                                        Unavailable)</span>
                                </label>
                                <div class="d-flex flex-wrap gap-2">
                                    <input type="radio" class="btn-check stylist-radio" name="stylist_id"
                                        id="stylist_auto" value="auto" checked required>
                                    <label class="btn btn-stylist" for="stylist_auto">
                                        Auto-Assign Available Stylist
                                    </label>

                                    <?php foreach ($stylists as $stylist): ?>
                                        <input type="radio" class="btn-check stylist-radio" name="stylist_id"
                                            id="stylist_<?= $stylist['stylist_id'] ?>" value="<?= $stylist['stylist_id'] ?>"
                                            data-stylist-id="<?= $stylist['stylist_id'] ?>">
                                        <label class="btn btn-stylist" for="stylist_<?= $stylist['stylist_id'] ?>">
                                            <?= htmlspecialchars($stylist['name']) ?>
                                        </label>
                                    <?php endforeach; ?>
                                </div>
                            </div>
                        </div>
                    </div>
        </section>

        <!-- 4. FULL-BLEED BLUSH CUSTOMER DETAILS & LIVE SUMMARY BAND -->
        <section class="collage-block-blush py-5">
            <div class="container py-lg-3">
                <div class="row g-5 align-items-center">
                    <div class="col-lg-7">
                        <span class="step-pill mb-2">Step 03 &bull; Contact Details</span>
                        <h2 class="font-editorial display-5 fw-semibold mb-4">Your <em>Contact</em> Details</h2>

                        <div class="row g-4">
                            <div class="col-md-4">
                                <label class="form-label small text-uppercase fw-semibold text-muted"
                                    style="letter-spacing: 0.08em;">Full Name</label>
                                <input type="text" name="customer_name" class="form-control input-editorial"
                                    placeholder="e.g. Nur Aisyah" required>
                            </div>
                            <div class="col-md-4">
                                <label class="form-label small text-uppercase fw-semibold text-muted"
                                    style="letter-spacing: 0.08em;">Email Address (For Receipt)</label>
                                <input type="email" name="customer_email" class="form-control input-editorial"
                                    placeholder="aisyah@example.com" required>
                            </div>
                            <div class="col-md-4">
                                <label class="form-label small text-uppercase fw-semibold text-muted"
                                    style="letter-spacing: 0.08em;">Phone Number</label>
                                <input type="tel" name="customer_phone" class="form-control input-editorial"
                                    placeholder="012-3456789" required>
                            </div>
                        </div>
                    </div>

                    <!-- Right Live Total & Submit Column (Responsive hairline divider) -->
                    <div class="col-lg-5 ps-lg-5 summary-divider">
                        <p class="text-uppercase small fw-semibold text-muted mb-1" style="letter-spacing: 0.1em;">
                            Booking Summary</p>
                        <p class="small text-muted mb-3">Selected Services: <strong id="selected-count"
                                class="text-dark">0</strong></p>

                        <div class="mb-4">
                            <span class="text-muted small d-block">Estimated Total</span>
                            <span class="font-editorial display-5 fw-semibold" style="color: var(--rose-deep);">RM <span
                                    id="total-price">0.00</span></span>
                        </div>

                        <button type="submit" class="btn btn-pill-solid w-100">
                            Confirm Appointment &amp; Send Email Receipt <i class="bi bi-arrow-right ms-2"></i>
                        </button>
                    </div>
                </div>
            </div>
        </section>

    </form>

    <footer class="collage-block-cream py-4 border-top" style="border-color: var(--hairline) !important;">
        <div
            class="container d-flex flex-column flex-sm-row justify-content-between align-items-center gap-2 text-muted small">
            <span>&copy;
                <?= date('Y') ?> &bull; Luxe Studio Salon
            </span>
            <a href="../admin/login.php" class="text-decoration-none text-muted" style="font-size: 0.8rem;">
                <i class="bi bi-lock me-1"></i>Staff Portal
            </a>
        </div>
    </footer>


    <script>
        // 1. Live Total Price Calculator
        const checkboxes = document.querySelectorAll('.service-checkbox');
        const countEl = document.getElementById('selected-count');
        const totalEl = document.getElementById('total-price');

        function updateSummary() {
            let count = 0;
            let total = 0;
            checkboxes.forEach(cb => {
                if (cb.checked) {
                    count++;
                    total += parseFloat(cb.dataset.price || 0);
                }
            });
            countEl.textContent = count;
            totalEl.textContent = total.toFixed(2);
        }

        checkboxes.forEach(cb => cb.addEventListener('change', updateSummary));

        // 2. Reveal Time Slots & Stylists After Date Selection + Grey-Out Logic
       let unavailableSlotsByDate = {};
let busyStylistsBySlot = {};

        const dateInput = document.getElementById('appointment_date');
        const dateHelperText = document.getElementById('date-helper-text');
        const slotAndStylistWrapper = document.getElementById('slot-and-stylist-wrapper');
        const slotRadios = document.querySelectorAll('.slot-radio');
        const stylistRadios = document.querySelectorAll('.stylist-radio');
        const autoStylistRadio = document.getElementById('stylist_auto');

       async function handleDateChange() {

    const selectedDate = dateInput.value;

    // Hide the schedule if no date is selected
    if (!selectedDate) {
        slotAndStylistWrapper.classList.add('d-none');
        dateHelperText.classList.remove('d-none');
        return;
    }

    slotAndStylistWrapper.classList.remove('d-none');
    dateHelperText.classList.add('d-none');

    // Clear previous selections and disable controls while loading
    slotRadios.forEach(radio => {
        radio.checked = false;
        radio.disabled = true;
    });

    stylistRadios.forEach(radio => {
        radio.disabled = true;
    });

    try {

        // Request availability for the selected date
       const availabilityUrl = new URL(
    '../../public/index.php',
    window.location.href
);

availabilityUrl.searchParams.set('action', 'availability');
availabilityUrl.searchParams.set('date', selectedDate);

        const response = await fetch(availabilityUrl, {
    method: 'GET',
    headers: {
        'Accept': 'application/json'
    }
});

const responseText = await response.text();

console.log('Availability URL:', availabilityUrl.toString());
console.log('HTTP Status:', response.status);
console.log('Server Response:', responseText);

if (!response.ok) {
    throw new Error(
        `HTTP ${response.status}: ${responseText}`
    );
}

let data;

try {
    data = JSON.parse(responseText);
} catch (error) {
    throw new Error(
        'Server did not return valid JSON: ' + responseText
    );
}

        unavailableSlotsByDate = {
            [selectedDate]: data.unavailableSlots || []
        };

        busyStylistsBySlot = data.busyStylistsBySlot || {};

        // Enable only available time slots
        const blockedSlots = unavailableSlotsByDate[selectedDate];

        let firstAvailableRadio = null;

        slotRadios.forEach(radio => {

            const isBlocked = blockedSlots.includes(radio.value);

            radio.disabled = isBlocked;

            if (!isBlocked && !firstAvailableRadio) {
                firstAvailableRadio = radio;
            }
        });

        // Select the first available time slot
        if (firstAvailableRadio) {
            firstAvailableRadio.checked = true;
        }

        updateAvailableStylists();

        if (!firstAvailableRadio) {
            dateHelperText.textContent =
                'No appointment slots are available for this date.';
            dateHelperText.classList.remove('d-none');
        }

    } catch (error) {

    console.error('AVAILABILITY ERROR:', error);

    slotRadios.forEach(radio => {
        radio.disabled = true;
    });

    stylistRadios.forEach(radio => {
        radio.disabled = true;
    });

    dateHelperText.textContent = error.message;

    dateHelperText.classList.remove('d-none');
}
}


function updateAvailableStylists() {

    const selectedDate = dateInput.value;

    const selectedSlot =
        document.querySelector('.slot-radio:checked')?.value || '';

    const busyIds = (
        selectedDate && selectedSlot
    )
        ? (busyStylistsBySlot[selectedDate]?.[selectedSlot] || [])
        : [];

    const actualStylistRadios = Array.from(stylistRadios).filter(
        radio => radio.dataset.stylistId
    );

    // Check each actual stylist
    actualStylistRadios.forEach(radio => {

        const stylistId = parseInt(radio.dataset.stylistId);

        const isBusy = busyIds.includes(stylistId);

        radio.disabled = isBusy;

        // If the selected stylist becomes unavailable, switch to auto
        if (isBusy && radio.checked) {
            autoStylistRadio.checked = true;
        }
    });

    // Auto-assignment is unavailable if every stylist is busy
    const allStylistsBusy =
        actualStylistRadios.length > 0 &&
        actualStylistRadios.every(radio => radio.disabled);

    autoStylistRadio.disabled = allStylistsBusy;

    if (allStylistsBusy) {
        autoStylistRadio.checked = false;
    } else if (!document.querySelector('.stylist-radio:checked')) {
        autoStylistRadio.checked = true;
    }
}

        dateInput.addEventListener('change', handleDateChange);
        slotRadios.forEach(r => r.addEventListener('change', updateAvailableStylists));


        // 3. Prevent submitting with zero services selected (PASTE HERE)
        document.querySelector('form').addEventListener('submit', function (e) {
            const checkedCount = document.querySelectorAll('.service-checkbox:checked').length;
            if (checkedCount === 0) {
                e.preventDefault();
                alert('Please select at least one salon service before confirming your appointment.');
                document.getElementById('menu-section').scrollIntoView({ behavior: 'smooth' });
            }
        });
    </script>
</body>

</html>