<?php

/*
 * FRONT CONTROLLER: the single entrance for the customer side.
 * It builds the objects, then sends each request to the right method.
 *
 *   index.php                              booking page
 *   index.php?action=slots&date=2026-12-29 open slots as JSON
 *   index.php?action=book                  submit the booking form
 *   index.php?action=confirmation          receipt
 */

session_start();

$configFile = __DIR__ . '/../config/integration.php';

if (!is_file($configFile)) {
    http_response_code(500);
    exit('Setup needed: copy config/integration.example.php to config/integration.php and fill it in.');
}

$config = require $configFile;

// XAMPP's default time zone is not Malaysia, so "today" could be wrong without this.
date_default_timezone_set($config['timezone']);

require_once __DIR__ . '/../config/db_connect.php';
require_once __DIR__ . '/../models/Service.php';
require_once __DIR__ . '/../models/Stylist.php';
require_once __DIR__ . '/../models/BookingRepository.php';
require_once __DIR__ . '/../middleware/BookingIntegrationMiddleware.php';
require_once __DIR__ . '/../services/BookingService.php';
require_once __DIR__ . '/../controllers/BookingController.php';

$serviceModel = new Service($conn);
$stylistModel = new Stylist($conn);
$bookingRepository = new BookingRepository($conn);

$calCom = new CalComAdapter(
    $config['calcom_base_url'],
    array_column($config['stylists'], 'api_key', 'calcom_username'),
    $config['timezone']
);

// BrevoAdapter records each email in the notifications table using PDO.
$brevo = new BrevoAdapter(
    $config['brevo_api_key'],
    new PDO("mysql:host=$host;dbname=$database;charset=utf8mb4", $user, $password)
);

$middleware = new BookingIntegrationMiddleware(
    $conn,
    $calCom,
    $brevo,
    $bookingRepository,
    __DIR__ . '/../logs'
);

$bookingService = new BookingService($serviceModel, $stylistModel, $bookingRepository, $middleware);
$controller = new BookingController($bookingService, $serviceModel, $stylistModel);

$action = $_GET['action'] ?? '';

if ($action === 'slots') {
    $controller->getAvailableSlots();
} elseif ($action === 'book' && $_SERVER['REQUEST_METHOD'] === 'POST') {
    $controller->submitBooking();
} elseif ($action === 'confirmation') {
    $controller->showConfirmation();
} else {
    $controller->showBookingForm();
}
