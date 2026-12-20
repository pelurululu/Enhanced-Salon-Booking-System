<?php
$services = $services ?? [
    ['service_id' => 1, 'service_name' => 'Signature Haircut & Wash', 'description' => 'Precision cut, relaxing scalp wash, and blow-dry styling.', 'price' => '45.00'],
    ['service_id' => 2, 'service_name' => 'Keratin Hair Spa Treatment', 'description' => 'Deep conditioning repair mask with steam therapy.', 'price' => '120.00'],
    ['service_id' => 3, 'service_name' => 'Full Hair Coloring', 'description' => 'Ammonia-free gloss color tailored to your tone.', 'price' => '180.00'],
];
$flashMessage = $flashMessage ?? null;

$totalServices = count($services);
$prices = array_column($services, 'price');
$minPrice = $totalServices > 0 ? min($prices) : 0;
$avgPrice = $totalServices > 0 ? array_sum($prices) / $totalServices : 0;

$bootstrapCss = 'https://' . 'cdn.jsdelivr.net/npm/bootstrap@5.3.3/dist/css/bootstrap.min.css';
$bootstrapIcons = 'https://' . 'cdn.jsdelivr.net/npm/bootstrap-icons@1.11.3/font/bootstrap-icons.min.css';
$bootstrapJs = 'https://' . 'cdn.jsdelivr.net/npm/bootstrap@5.3.3/dist/js/bootstrap.bundle.min.js';
$googleFonts = 'https://' . 'fonts.' . 'googleapis.com' . '/css2?family=Playfair+Display:ital,wght@0,500;0,600;1,400&family=Plus+Jakarta+Sans:wght@400;500;600;700&display=swap';
?>
<!DOCTYPE html>
<html lang="en">

<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Manage Services | Enhanced Salon Booking System</title>
    <link rel="stylesheet" href="<?= $googleFonts ?>">
    <link rel="stylesheet" href="<?= $bootstrapCss ?>">
    <link rel="stylesheet" href="<?= $bootstrapIcons ?>">
    <link rel="stylesheet" href="../../public/css/salon-theme.css">
</head>

<body>

    <!-- Minimalist Navbar -->
    <nav class="navbar navbar-boutique py-3">
        <div class="container">
            <span class="navbar-brand font-editorial fs-3 fw-semibold text-dark">
                Luxe Studio Salon <span class="fs-6 fw-normal text-muted">Admin</span>
            </span>
            <div class="d-flex align-items-center gap-4">
                <a href="../booking/index.php" class="text-decoration-none text-dark small fw-medium">View Booking
                    Page</a>
                <a href="../../admin/login.php?action=logout" class="btn btn-pill-outline btn-sm">Logout</a>
            </div>
        </div>
    </nav>

    <!-- Full-Bleed Blush Header & Hairline Stats Band -->
    <section class="collage-block-blush py-5">
        <div class="container">
            <div class="d-flex flex-column flex-md-row justify-content-between align-items-md-end gap-3 mb-5">
                <div>
                    <span class="step-pill mb-2">Admin Dashboard</span>
                    <h1 class="font-editorial display-5 fw-semibold mb-1">Salon Services <em>Management</em></h1>
                    <p class="text-muted mb-0">Add, edit, or delete services displayed on the customer booking form.</p>
                </div>
                <button class="btn btn-pill-solid" data-bs-toggle="modal" data-bs-target="#addServiceModal">
                    <i class="bi bi-plus-lg me-2"></i>Add New Service
                </button>
            </div>

            <!-- Borderless Hairline Stat Columns -->
            <div class="row g-4 pt-3 border-top" style="border-color: var(--hairline) !important;">
                <div class="col-md-4">
                    <span class="text-muted text-uppercase small fw-semibold"
                        style="letter-spacing: 0.1em; font-size: 0.72rem;">Total Active Services</span>
                    <div class="font-editorial fs-2 fw-semibold mt-1">
                        <?= $totalServices ?> Services
                    </div>
                </div>
                <div class="col-md-4 ps-md-4" style="border-left: 1px solid var(--hairline);">
                    <span class="text-muted text-uppercase small fw-semibold"
                        style="letter-spacing: 0.1em; font-size: 0.72rem;">Starting Price</span>
                    <div class="font-editorial fs-2 fw-semibold mt-1" style="color: var(--rose-deep);">RM
                        <?= number_format((float) $minPrice, 2) ?>
                    </div>
                </div>
                <div class="col-md-4 ps-md-4" style="border-left: 1px solid var(--hairline);">
                    <span class="text-muted text-uppercase small fw-semibold"
                        style="letter-spacing: 0.1em; font-size: 0.72rem;">Average Service Price</span>
                    <div class="font-editorial fs-2 fw-semibold mt-1">RM
                        <?= number_format((float) $avgPrice, 2) ?>
                    </div>
                </div>
            </div>
        </div>
    </section>

    <!-- Cream Editorial Services List Section -->
    <section class="collage-block-cream py-5">
        <div class="container">
            <?php if ($flashMessage): ?>
                <div class="alert alert-success border-0 rounded-0 shadow-sm alert-dismissible fade show mb-4">
                    <i class="bi bi-check-circle-fill me-2"></i>
                    <?= htmlspecialchars($flashMessage) ?>
                    <button type="button" class="btn-close" data-bs-dismiss="alert"></button>
                </div>
            <?php endif; ?>

            <div class="table-responsive">
                <table class="table align-middle mb-0"
                    style="--bs-table-bg: transparent; --bs-table-border-color: var(--hairline);">
                    <thead>
                        <tr>
                            <th class="py-3 small text-uppercase text-muted" style="letter-spacing: 0.08em;">ID</th>
                            <th class="py-3 small text-uppercase text-muted" style="letter-spacing: 0.08em;">Service
                                Name</th>
                            <th class="py-3 small text-uppercase text-muted" style="letter-spacing: 0.08em;">Description
                            </th>
                            <th class="py-3 small text-uppercase text-muted" style="letter-spacing: 0.08em;">Price (RM)
                            </th>
                            <th class="py-3 text-end small text-uppercase text-muted" style="letter-spacing: 0.08em;">
                                Actions</th>
                        </tr>
                    </thead>
                    <tbody>
                        <?php foreach ($services as $srv): ?>
                            <tr>
                                <td class="py-4 text-muted fw-semibold">#
                                    <?= $srv['service_id'] ?>
                                </td>
                                <td class="py-4 font-editorial fs-4 fw-medium">
                                    <?= htmlspecialchars($srv['service_name']) ?>
                                </td>
                                <td class="py-4 text-muted small">
                                    <?= htmlspecialchars($srv['description']) ?>
                                </td>
                                <td class="py-4 fw-bold" style="color: var(--rose-deep);">RM
                                    <?= number_format((float) $srv['price'], 2) ?>
                                </td>
                                <td class="py-4 text-end">
                                    <button class="btn btn-sm btn-pill-outline me-2" data-bs-toggle="modal"
                                        data-bs-target="#editModal<?= $srv['service_id'] ?>">
                                        <i class="bi bi-pencil me-1"></i>Edit
                                    </button>
                                    <form action="../../admin/services.php?action=delete" method="POST" class="d-inline"
                                        onsubmit="return confirm('Delete this service?');">
                                        <input type="hidden" name="service_id" value="<?= $srv['service_id'] ?>">
                                        <button type="submit" class="btn btn-sm btn-outline-danger rounded-pill px-3"><i
                                                class="bi bi-trash"></i></button>
                                    </form>
                                </td>
                            </tr>

                            <!-- Edit Modal -->
                            <div class="modal fade" id="editModal<?= $srv['service_id'] ?>" tabindex="-1">
                                <div class="modal-dialog modal-dialog-centered">
                                    <form action="../../admin/services.php?action=update" method="POST"
                                        class="modal-content border-0 rounded-0 p-3"
                                        style="background-color: var(--cream-bg);">
                                        <div class="modal-header border-0">
                                            <h4 class="modal-title font-editorial fw-semibold">Edit <em>Service</em></h4>
                                            <button type="button" class="btn-close" data-bs-dismiss="modal"></button>
                                        </div>
                                        <div class="modal-body">
                                            <input type="hidden" name="service_id" value="<?= $srv['service_id'] ?>">
                                            <div class="mb-4">
                                                <label
                                                    class="form-label small text-uppercase fw-semibold text-muted">Service
                                                    Name</label>
                                                <input type="text" name="service_name" class="form-control input-editorial"
                                                    value="<?= htmlspecialchars($srv['service_name']) ?>" required>
                                            </div>
                                            <div class="mb-4">
                                                <label
                                                    class="form-label small text-uppercase fw-semibold text-muted">Description</label>
                                                <textarea name="description" class="form-control input-editorial"
                                                    rows="2"><?= htmlspecialchars($srv['description']) ?></textarea>
                                            </div>
                                            <div class="mb-2">
                                                <label class="form-label small text-uppercase fw-semibold text-muted">Price
                                                    (RM)</label>
                                                <input type="number" step="0.01" name="price"
                                                    class="form-control input-editorial" value="<?= $srv['price'] ?>"
                                                    required>
                                            </div>
                                        </div>
                                        <div class="modal-footer border-0">
                                            <button type="submit" class="btn btn-pill-solid w-100">Save Changes</button>
                                        </div>
                                    </form>
                                </div>
                            </div>
                        <?php endforeach; ?>
                    </tbody>
                </table>
            </div>
        </div>
    </section>

    <!-- Add Service Modal -->
    <div class="modal fade" id="addServiceModal" tabindex="-1">
        <div class="modal-dialog modal-dialog-centered">
            <form action="../../admin/services.php?action=create" method="POST"
                class="modal-content border-0 rounded-0 p-3" style="background-color: var(--cream-bg);">
                <div class="modal-header border-0">
                    <h4 class="modal-title font-editorial fw-semibold">Add New <em>Service</em></h4>
                    <button type="button" class="btn-close" data-bs-dismiss="modal"></button>
                </div>
                <div class="modal-body">
                    <div class="mb-4">
                        <label class="form-label small text-uppercase fw-semibold text-muted">Service Name</label>
                        <input type="text" name="service_name" class="form-control input-editorial"
                            placeholder="e.g. Signature Haircut & Wash" required>
                    </div>
                    <div class="mb-4">
                        <label class="form-label small text-uppercase fw-semibold text-muted">Description</label>
                        <textarea name="description" class="form-control input-editorial" rows="2"
                            placeholder="Describe the service..."></textarea>
                    </div>
                    <div class="mb-2">
                        <label class="form-label small text-uppercase fw-semibold text-muted">Price (RM)</label>
                        <input type="number" step="0.01" name="price" class="form-control input-editorial"
                            placeholder="0.00" required>
                    </div>
                </div>
                <div class="modal-footer border-0">
                    <button type="submit" class="btn btn-pill-solid w-100">Add Service</button>
                </div>
            </form>
        </div>
    </div>

    <script src="<?= $bootstrapJs ?>"></script>
</body>

</html>