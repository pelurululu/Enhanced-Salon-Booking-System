<?php
$host = "localhost";
$user = "root";
$password = "";
$database = "enhanced_salon_booking_system";

$conn = mysqli_connect($host, $user, $password, $database);

if (!$conn) {
    die("Database connection failed: " . mysqli_connect_error());
}
?>
