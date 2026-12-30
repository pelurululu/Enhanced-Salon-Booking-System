<?php

// Runs the booking logic first
require __DIR__ . '/../controllers/BookingController.php';

<<<<<<< HEAD
if ($action === 'book' || $action === 'availability') {

    require_once __DIR__ . '/../controllers/BookingController.php';

} else {

    http_response_code(404);
    echo "Invalid action.";

}

?>
=======
// Load the form, but hold the output so the links can be corrected
ob_start();
require __DIR__ . '/../views/booking/index.php';
$page = ob_get_clean();

echo str_replace(
    ['../../public/', 'href="../admin/'],
    ['',              'href="../views/admin/'],
    $page
);
>>>>>>> origin/main
