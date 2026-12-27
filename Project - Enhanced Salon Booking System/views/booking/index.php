<?php
// This page needs live data, so it is always opened through public/index.php.
if (!isset($services, $stylists)) {
    header('Location: ../../public/index.php');
    exit;
}

$errorMessage = $errorMessage ?? null;
$old = $old ?? [];

// Refill a text box after an error. htmlspecialchars stops typed HTML from running.
$oldText = fn(string $key): string => htmlspecialchars(is_string($old[$key] ?? null) ? $old[$key] : '');
$oldServiceIds = is_array($old['service_ids'] ?? null) ? $old['service_ids'] : [];

$bootstrapCss = 'https://' . 'cdn.jsdelivr.net/npm/bootstrap@5.3.3/dist/css/bootstrap.min.css';
$bootstrapIcons = 'https://' . 'cdn.jsdelivr.net/npm/bootstrap-icons@1.11.3/font/bootstrap-icons.min.css';
$bootstrapJs = 'https://' . 'cdn.jsdelivr.net/npm/bootstrap@5.3.3/dist/js/bootstrap.bundle.min.js';
$googleFonts = 'https://' . 'fonts.' . 'googleapis.com' . '/css2?family=Playfair+Display:ital,wght@0,500;0,600;1,400&family=Plus+Jakarta+Sans:wght@400;500;600;700&display=swap';

$heroImg = 'images/hero-salon.jpg';
$collageImg1 = 'images/hero-salon5.jpg';
$collageImg2 = 'images/hero-salon4.jpg';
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
    <link rel="stylesheet" href="css/salon-theme.css?v=10">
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

    <form action="index.php?action=book" method="POST">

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
                                        data-price="<?= (float) $service['price'] ?>"
                                        <?= in_array((string) $service['service_id'], $oldServiceIds, true) ? 'checked' : '' ?>>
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
                                class="form-control input-editorial" min="<?= date('Y-m-d') ?>"
                                value="<?= $oldText('appointment_date') ?>" required>
                            <small id="date-helper-text" class="text-muted d-block mt-2">
                                <i class="bi bi-calendar-event me-1"></i>Select a date above to view available time
                                slots &amp; stylists.
                            </small>
                        </div>

                        <!-- Hidden until the user picks an Appointment Date -->
                        <div id="slot-and-stylist-wrapper" class="d-none schedule-reveal">
                            <!-- 2. Available Time Slots Second (live from Cal.com) -->
                            <div class="mb-4">
                                <label class="form-label small text-uppercase fw-semibold text-muted d-block mb-3"
                                    style="letter-spacing: 0.08em;">
                                    2. Available Time Slots
                                </label>
                                <!-- JavaScript adds one button here for each open Cal.com slot -->
                                <div id="slot-list" class="d-flex flex-wrap gap-2"></div>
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
                                    placeholder="e.g. Nur Aisyah" value="<?= $oldText('customer_name') ?>" required>
                            </div>
                            <div class="col-md-4">
                                <label class="form-label small text-uppercase fw-semibold text-muted"
                                    style="letter-spacing: 0.08em;">Email Address (For Receipt)</label>
                                <input type="email" name="customer_email" class="form-control input-editorial"
                                    placeholder="aisyah@example.com" value="<?= $oldText('customer_email') ?>" required>
                            </div>
                            <div class="col-md-4">
                                <label class="form-label small text-uppercase fw-semibold text-muted"
                                    style="letter-spacing: 0.08em;">Phone Number</label>
                                <input type="tel" name="customer_phone" class="form-control input-editorial"
                                    placeholder="012-3456789" value="<?= $oldText('customer_phone') ?>" required>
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

                        <button type="submit" id="submit-button" class="btn btn-pill-solid w-100">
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
            <a href="../views/admin/login.php" class="text-decoration-none text-muted" style="font-size: 0.8rem;">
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

        updateSummary();

        // 2. Load live slots from Cal.com (through our PHP) when a date is chosen
        const dateInput = document.getElementById('appointment_date');
        const dateHelperText = document.getElementById('date-helper-text');
        const slotAndStylistWrapper = document.getElementById('slot-and-stylist-wrapper');
        const slotList = document.getElementById('slot-list');
        const stylistRadios = document.querySelectorAll('.stylist-radio');
        const autoStylistRadio = document.getElementById('stylist_auto');

        // "14:00:00" becomes "02:00 PM"
        function formatTime(time) {
            const [hour, minute] = time.split(':').map(Number);
            const suffix = hour < 12 ? 'AM' : 'PM';
            const hour12 = String(hour % 12 || 12).padStart(2, '0');
            return `${hour12}:${String(minute).padStart(2, '0')} ${suffix}`;
        }

        function showDateMessage(message) {
            dateHelperText.textContent = message;
            dateHelperText.classList.remove('d-none');
            slotAndStylistWrapper.classList.add('d-none');
        }

        async function loadSlots() {
            const date = dateInput.value;
            slotList.replaceChildren(); // remove the slots of the previous date

            if (!date) {
                showDateMessage('Select a date above to view available time slots & stylists.');
                return;
            }

            showDateMessage('Checking live availability...');

            try {
                const response = await fetch(`index.php?action=slots&date=${encodeURIComponent(date)}`);
                const result = await response.json();

                if (date !== dateInput.value) return; // the customer already picked another date

                if (!response.ok) {
                    showDateMessage(result.message);
                    return;
                }

                if (result.slots.length === 0) {
                    showDateMessage('No open slots on this date. Please try another date.');
                    return;
                }

                result.slots.forEach(addSlotButton);
                dateHelperText.classList.add('d-none');
                slotAndStylistWrapper.classList.remove('d-none');
                updateAvailableStylists();
            } catch (error) {
                if (date !== dateInput.value) return;
                console.error(error);
                showDateMessage('We cannot check availability right now. Please try again in a few minutes.');
            }
        }

        function addSlotButton(slot, index) {
            const radio = document.createElement('input');
            radio.type = 'radio';
            radio.className = 'btn-check slot-radio';
            radio.name = 'start_time';
            radio.id = `slot_${index}`;
            radio.value = slot.time;
            radio.required = true;
            radio.checked = index === 0;
            radio.dataset.stylistIds = JSON.stringify(slot.stylist_ids);
            radio.addEventListener('change', updateAvailableStylists);

            const label = document.createElement('label');
            label.className = 'btn btn-slot';
            label.htmlFor = radio.id;
            label.textContent = formatTime(slot.time);

            slotList.append(radio, label);
        }

        // Grey out stylists who are not free at the selected time
        function updateAvailableStylists() {
            const selectedSlot = document.querySelector('.slot-radio:checked');
            const freeStylistIds = selectedSlot ? JSON.parse(selectedSlot.dataset.stylistIds) : [];

            stylistRadios.forEach(radio => {
                if (radio === autoStylistRadio) return;

                radio.disabled = !freeStylistIds.includes(Number(radio.value));

                if (radio.disabled && radio.checked) {
                    autoStylistRadio.checked = true;
                }
            });
        }

        dateInput.addEventListener('change', loadSlots);
        if (dateInput.value) loadSlots(); // the form came back with an error

        // 3. Prevent submitting with zero services selected, or twice by double-clicking
        document.querySelector('form').addEventListener('submit', function (e) {
            const checkedCount = document.querySelectorAll('.service-checkbox:checked').length;
            if (checkedCount === 0) {
                e.preventDefault();
                alert('Please select at least one salon service before confirming your appointment.');
                document.getElementById('menu-section').scrollIntoView({ behavior: 'smooth' });
                return;
            }

            if (!document.querySelector('.slot-radio:checked')) {
                e.preventDefault();
                alert('Please choose a date and an available time slot.');
                document.getElementById('schedule-section').scrollIntoView({ behavior: 'smooth' });
                return;
            }

            const submitButton = document.getElementById('submit-button');
            submitButton.disabled = true;
            submitButton.textContent = 'Booking your appointment...';
        });
    </script>
</body>

</html>