<?php

$action = $_GET['action'] ?? '';

if ($action === 'book') {

    // Handle the booking request.
    require_once __DIR__ . '/../controllers/BookingController.php';

} else {

    echo "Invalid action.";

}

?>
