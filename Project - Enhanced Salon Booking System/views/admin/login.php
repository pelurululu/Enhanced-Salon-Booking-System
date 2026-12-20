<?php
$loginError = $loginError ?? null;
$bootstrapCss = 'https://' . 'cdn.jsdelivr.net/npm/bootstrap@5.3.3/dist/css/bootstrap.min.css';
$bootstrapIcons = 'https://' . 'cdn.jsdelivr.net/npm/bootstrap-icons@1.11.3/font/bootstrap-icons.min.css';
$googleFonts = 'https://' . 'fonts.' . 'googleapis.com' . '/css2?family=Playfair+Display:ital,wght@0,500;0,600;1,400&family=Plus+Jakarta+Sans:wght@400;500;600;700&display=swap';
?>
<!DOCTYPE html>
<html lang="en">

<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Admin Login | Enhanced Salon Booking System</title>
    <link rel="stylesheet" href="<?= $googleFonts ?>">
    <link rel="stylesheet" href="<?= $bootstrapCss ?>">
    <link rel="stylesheet" href="<?= $bootstrapIcons ?>">
    <link rel="stylesheet" href="../../public/css/salon-theme.css">
</head>

<body>

    <div class="container-fluid px-0">
        <div class="row g-0 min-vh-100">
            <!-- Left Full-Bleed Blush Brand Panel with Soft Background Image -->
            <div class="col-lg-6 p-5 d-flex flex-column justify-content-between" style="background: linear-gradient(135deg, rgba(247, 220, 230, 0.88), rgba(253, 248, 246, 0.84)),
                    url('../../public/images/hero-salon7.jpg') center/cover no-repeat;">
                <div>
                    <a href="../booking/index.php"
                        class="font-editorial fs-3 fw-semibold text-dark text-decoration-none">
                        Luxe Studio Salon
                    </a>
                </div>
                <div class="my-auto py-5" style="max-width: 440px;">
                    <span class="step-pill mb-3">Enhanced Salon Booking System</span>
                    <h1 class="font-editorial display-4 fw-semibold mb-3" style="line-height: 1.1;">
                        Salon Admin <em>Portal.</em>
                    </h1>
                    <p class="text-dark mb-0" style="line-height: 1.7; opacity: 0.85;">
                        Sign in to manage salon services, descriptions, and pricing synced across the booking system.
                    </p>
                </div>
                <div>
                    <a href="../booking/index.php" class="text-decoration-none text-dark small fw-semibold">
                        <i class="bi bi-arrow-left me-2"></i>Back to Booking Page
                    </a>
                </div>
            </div>

            <!-- Right Borderless Login Form Panel -->
            <div class="col-lg-6 collage-block-cream p-5 d-flex align-items-center justify-content-center">
                <div class="w-100" style="max-width: 380px;">
                    <span class="step-pill mb-2">Staff Authentication</span>
                    <h2 class="font-editorial fw-semibold mb-4">Sign <em>In</em></h2>

                    <?php if ($loginError): ?>
                        <div class="alert alert-danger border-0 rounded-0 py-2 small mb-4">
                            <i class="bi bi-exclamation-circle me-1"></i>
                            <?= htmlspecialchars($loginError) ?>
                        </div>
                    <?php endif; ?>

                    <form action="../../admin/login.php" method="POST">
                        <div class="mb-4">
                            <label class="form-label small text-uppercase fw-semibold text-muted"
                                style="letter-spacing: 0.08em;">Username</label>
                            <input type="text" name="username" class="form-control input-editorial"
                                placeholder="Enter admin username" required autofocus>
                        </div>
                        <div class="mb-5">
                            <label class="form-label small text-uppercase fw-semibold text-muted"
                                style="letter-spacing: 0.08em;">Password</label>
                            <input type="password" name="password" class="form-control input-editorial"
                                placeholder="••••••••" required>
                        </div>
                        <button type="submit" class="btn btn-pill-solid w-100">
                            Login <i class="bi bi-arrow-right ms-2"></i>
                        </button>
                    </form>
                </div>
            </div>
        </div>
    </div>

</body>

</html>