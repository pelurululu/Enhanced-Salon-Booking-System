<?php
require_once 'services/BrevoAdapter.php';

// 1. Make sure $apiUrl in services/BrevoAdapter.php is 'https://brevo.com'
// 2. Make sure $senderEmail in services/BrevoAdapter.php is 'ainaaziss2002@gmail.com'

$apiKey = 'YOUR_BREVO_API_KEY_HERE'; // Paste real key locally when testing (do not push key to GitHub)
$brevo = new BrevoAdapter($apiKey);

$testBooking = [
    'booking_id' => 0,
    'calcom_booking_uid' => 'CAL-2026-9901',
    'customer_name' => 'Nur Ainaa Yasmin',
    'customer_email' => 'ainaaziss2002@gmail.com',
    'stylist_name' => 'Daniel Lim',
    'stylist_email' => 'ainaaziss2002@gmail.com',
    'appointment_date' => '2026-12-22',
    'start_time' => '14:00:00',
    'end_time' => '15:00:00',
    'services' => 'Signature Haircut & Wash, Keratin Hair Spa'
];

$response = $brevo->sendConfirmationEmail($testBooking);

echo "<h3>Brevo API Execution Result:</h3><pre>";
print_r($response);
echo "</pre>";
