
<?php

// ==========================================
// 1. INITIALISE SESSION AND DATABASE
// ==========================================

session_start();

require_once __DIR__ . '/../config/db_connect.php';
require_once __DIR__ . '/../models/Service.php';

// Initialise Service model
$serviceModel = new Service($conn);


// ==========================================
// 2. HANDLE CRUD ACTIONS
// ==========================================

// Retrieve the requested action from the URL
$action = $_GET['action'] ?? '';

if ($_SERVER['REQUEST_METHOD'] === 'POST') {

    $flashMessage = '';

    try {

        // ==========================================
        // CREATE - ADD NEW SERVICE
        // ==========================================

        if ($action === 'create') {

            // Retrieve and clean form inputs
            $service_name = trim($_POST['service_name'] ?? '');
            $description = trim($_POST['description'] ?? '');
            $price = $_POST['price'] ?? '';

            // Validate service details
            if (
                $service_name === '' ||
                !is_numeric($price) ||
                !is_finite((float)$price) ||
                (float)$price < 0
            ) {
                throw new Exception(
                    "Please enter a valid service name and price."
                );
            }

            // Insert new service into database
            $result = $serviceModel->create(
                $service_name,
                $description,
                $price
            );

            if (!$result) {
                throw new Exception("Failed to add service.");
            }

            $flashMessage = "Service added successfully!";
        }


        // ==========================================
        // UPDATE - EDIT EXISTING SERVICE
        // ==========================================

        elseif ($action === 'update') {

            // Retrieve and clean form inputs
            $service_id = filter_input(
                INPUT_POST,
                'service_id',
                FILTER_VALIDATE_INT
            );

            $service_name = trim($_POST['service_name'] ?? '');
            $description = trim($_POST['description'] ?? '');
            $price = $_POST['price'] ?? '';

            // Validate service details
            if (
                !$service_id ||
                $service_name === '' ||
                !is_numeric($price) ||
                !is_finite((float)$price) ||
                (float)$price < 0
            ) {
                throw new Exception(
                    "Please enter valid service details."
                );
            }

            // Update service record
            $result = $serviceModel->update(
                $service_id,
                $service_name,
                $description,
                $price
            );

            if (!$result) {
                throw new Exception("Failed to update service.");
            }

            $flashMessage = "Service updated successfully!";
        }


        // ==========================================
        // DELETE - REMOVE EXISTING SERVICE
        // ==========================================

        elseif ($action === 'delete') {

            // Retrieve service ID
            $service_id = filter_input(
                INPUT_POST,
                'service_id',
                FILTER_VALIDATE_INT
            );

            if (!$service_id) {
                throw new Exception("Invalid service ID.");
            }

            // Delete service record
            $result = $serviceModel->delete($service_id);

            if (!$result) {
                throw new Exception(
                    "Unable to delete service. It may already be linked to a booking."
                );
            }

            $flashMessage = "Service deleted successfully!";
        }

        else {
            throw new Exception("Invalid service action.");
        }

    } catch (Throwable $e) {

        // Store error message for display in the admin interface
        $flashMessage = $e->getMessage();
    }


    // ==========================================
    // 3. STORE FLASH MESSAGE
    // ==========================================

    $_SESSION['flashMessage'] = $flashMessage;

    // Redirect to prevent duplicate form submissions
    header('Location: ../admin/services.php');
    exit;
}


// ==========================================
// 4. RETRIEVE FLASH MESSAGE
// ==========================================

$flashMessage = $_SESSION['flashMessage'] ?? null;

// Remove message after displaying it once
unset($_SESSION['flashMessage']);


// ==========================================
// 5. RETRIEVE ALL SERVICES
// ==========================================

$services = $serviceModel->getAll();


// ==========================================
// 6. CALCULATE SERVICE STATISTICS
// ==========================================

// Calculate total number of services
$totalServices = count($services);

// Extract service prices
$prices = array_map(
    'floatval',
    array_column($services, 'price')
);

// Calculate minimum service price
$minPrice = $totalServices > 0
    ? min($prices)
    : 0;

// Calculate average service price
$avgPrice = $totalServices > 0
    ? array_sum($prices) / $totalServices
    : 0;


// ==========================================
// 7. LOAD ADMIN SERVICE VIEW
// ==========================================

require_once __DIR__ . '/../views/admin/services.php';

?>
