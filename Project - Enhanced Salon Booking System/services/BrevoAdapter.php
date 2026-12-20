<?php

class BrevoAdapter
{
    private string $apiKey;
    private string $apiUrl = 'https://' . 'api.' . 'brevo.com' . '/v3/smtp/email';

    private string $senderEmail = 'ainaaziss2002@gmail.com'; // Replace with your verified Brevo sender
    private string $senderName = 'Luxe Studio Salon';
    private ?PDO $db;

    public function __construct(string $apiKey, ?PDO $db = null)
    {
        $this->apiKey = $apiKey;
        $this->db = $db;
    }

    /**
     * Sends booking confirmation email via Brevo API v3 and logs to DB & file.
     * Expected $bookingData keys:
     * booking_id, calcom_booking_uid, customer_name, customer_email,
     * stylist_name, stylist_email (optional), appointment_date, start_time, end_time, services
     */
    public function sendConfirmationEmail(array $bookingData): array
    {
        $results = [];

        // 1. Send Customer Confirmation
        $customerSubject = "Booking Confirmed! Ref: " . $bookingData['calcom_booking_uid'];
        $customerHtml = $this->buildTemplate($bookingData, 'customer');
        $results['customer'] = $this->dispatchAndLog(
            $bookingData['booking_id'] ?? 0,
            $bookingData['customer_email'],
            $bookingData['customer_name'],
            'CUSTOMER_CONFIRMATION',
            $customerSubject,
            $customerHtml
        );

        // 2. Send Stylist Notification (if stylist_email is provided)
        if (!empty($bookingData['stylist_email'])) {
            $stylistSubject = "New Appointment Assigned - Ref: " . $bookingData['calcom_booking_uid'];
            $stylistHtml = $this->buildTemplate($bookingData, 'stylist');
            $results['stylist'] = $this->dispatchAndLog(
                $bookingData['booking_id'] ?? 0,
                $bookingData['stylist_email'],
                $bookingData['stylist_name'],
                'STYLIST_NOTIFICATION',
                $stylistSubject,
                $stylistHtml
            );
        }

        return $results;
    }

    private function dispatchAndLog(int $bookingId, string $toEmail, string $toName, string $type, string $subject, string $htmlContent): array
    {
        $payload = [
            'sender' => ['name' => $this->senderName, 'email' => $this->senderEmail],
            'to' => [['email' => $toEmail, 'name' => $toName]],
            'subject' => $subject,
            'htmlContent' => $htmlContent
        ];

        $ch = curl_init($this->apiUrl);
        curl_setopt_array($ch, [
            CURLOPT_RETURNTRANSFER => true,
            CURLOPT_POST => true,
            CURLOPT_POSTFIELDS => json_encode($payload),
            CURLOPT_SSL_VERIFYPEER => false,
            CURLOPT_SSL_VERIFYHOST => false,
            CURLOPT_HTTPHEADER => [
                'accept: application/json',
                'api-key: ' . $this->apiKey,
                'content-type: application/json'
            ]
        ]);


        $response = curl_exec($ch);
        $httpCode = curl_getinfo($ch, CURLINFO_HTTP_CODE);
        $curlError = curl_error($ch);
        curl_close($ch);

        $isSuccess = (!$curlError && $httpCode === 201);
        $status = $isSuccess ? 'SENT' : 'FAILED';
        $errorMessage = $isSuccess ? null : ($curlError ?: "HTTP $httpCode: $response");

        // Save log to file for report evidence
        $logDir = __DIR__ . '/../logs';
        if (!is_dir($logDir)) {
            mkdir($logDir, 0777, true);
        }
        $logLine = date('Y-m-d H:i:s') . " | BookingID: $bookingId | Type: $type | To: $toEmail | Status: $status | Resp: $response\n";
        file_put_contents($logDir . '/notification.log', $logLine, FILE_APPEND);

        // Save record into MySQL `notifications` table if PDO is connected
        if ($this->db && $bookingId > 0) {
            $stmt = $this->db->prepare("
                INSERT INTO notifications (booking_id, recipient_email, notification_type, delivery_status, sent_at, error_message)
                VALUES (:booking_id, :recipient_email, :notification_type, :delivery_status, :sent_at, :error_message)
            ");
            $stmt->execute([
                ':booking_id' => $bookingId,
                ':recipient_email' => $toEmail,
                ':notification_type' => $type,
                ':delivery_status' => $status,
                ':sent_at' => $isSuccess ? date('Y-m-d H:i:s') : null,
                ':error_message' => $errorMessage
            ]);
        }

        return [
            'success' => $isSuccess,
            'status' => $status,
            'http_code' => $httpCode,
            'response' => json_decode($response, true)
        ];
    }

    private function buildTemplate(array $data, string $role): string
    {
        $intro = ($role === 'customer')
            ? "Hi <strong>{$data['customer_name']}</strong>, your salon appointment is confirmed!"
            : "Hi <strong>{$data['stylist_name']}</strong>, a new customer appointment has been assigned to you.";

        return "
        <div style='font-family: Arial, sans-serif; max-width: 600px; margin: auto; border: 1px solid #e0e0e0; border-radius: 8px; padding: 24px;'>
            <h2 style='color: #212529; margin-top: 0;'>Salon Appointment Confirmation</h2>
            <p style='color: #555;'>$intro</p>
            <table style='width: 100%; border-collapse: collapse; margin: 16px 0;'>
                <tr><td style='padding: 8px; border-bottom: 1px solid #eee;'><strong>Cal.com Ref:</strong></td><td style='padding: 8px; border-bottom: 1px solid #eee;'>{$data['calcom_booking_uid']}</td></tr>
                <tr><td style='padding: 8px; border-bottom: 1px solid #eee;'><strong>Services:</strong></td><td style='padding: 8px; border-bottom: 1px solid #eee;'>{$data['services']}</td></tr>
                <tr><td style='padding: 8px; border-bottom: 1px solid #eee;'><strong>Stylist:</strong></td><td style='padding: 8px; border-bottom: 1px solid #eee;'>{$data['stylist_name']}</td></tr>
                <tr><td style='padding: 8px; border-bottom: 1px solid #eee;'><strong>Date:</strong></td><td style='padding: 8px; border-bottom: 1px solid #eee;'>{$data['appointment_date']}</td></tr>
                <tr><td style='padding: 8px; border-bottom: 1px solid #eee;'><strong>Time:</strong></td><td style='padding: 8px; border-bottom: 1px solid #eee;'>{$data['start_time']} - {$data['end_time']}</td></tr>
            </table>
            <p style='font-size: 12px; color: #888; margin-bottom: 0;'>Automated notification powered by Brevo Transactional API.</p>
        </div>";
    }
}
