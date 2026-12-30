<?php

$action = $_GET['action'] ?? '';

if ($action === 'book' || $action === 'availability') {

    require_once __DIR__ . '/../controllers/BookingController.php';

} else {

    http_response_code(404);
    echo "Invalid action.";

}

?>