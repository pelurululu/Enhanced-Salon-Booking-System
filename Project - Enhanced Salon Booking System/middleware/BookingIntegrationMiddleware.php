<?php

require_once __DIR__ . '/../models/Booking.php';
require_once __DIR__ . '/../models/BookingRepository.php';
require_once __DIR__ . '/../services/CalComAdapter.php';
require_once __DIR__ . '/../services/BrevoAdapter.php';

/**
 * BookingIntegrationMiddleware
 *
 * Acts as an intermediary integration gateway between BookingController,
 * external APIs (Cal.com API v2 & Brevo Transactional Email Service),
 * and the local MySQL persistence layer.
 */
class BookingIntegrationMiddleware
{
    private $conn;
    private BookingRepository $bookingRepository;
    private array $secrets;
    private string $logFile;

    public function __construct($conn, BookingRepository $bookingRepository)
    {
        $this->conn = $conn;
        $this->bookingRepository = $bookingRepository;

        $secretsFile = __DIR__ . '/../config/secrets.php';
        $this->secrets = file_exists($secretsFile) ? require $secretsFile : [];

        $logDir = __DIR__ . '/../logs';
        if (!is_dir($logDir)) {
            mkdir($logDir, 0777, true);
        }
        $this->logFile = $logDir . '/middleware.log';
    }

    /**
     * Execute the full end-to-end integration pipeline:
     * 1. Normalize booking payload & route stylist credentials
     * 2. Sync slot with Cal.com API v2
     * 3. Commit booking & itemized services to MySQL transactionally
     * 4. Dispatch confirmation emails via Brevo & record audit logs
     */
    public function processBookingPipeline(array $context): array
    {
        $traceId = 'MW-' . strtoupper(substr(uniqid(), -6));
        $normalizedPhone = $this->normalizeMalaysianPhone($context['customer_phone']);

        $this->writeLog($traceId, 'GATEWAY_INIT', "Started integration pipeline for {$context['customer_email']} on {$context['appointment_date']} {$context['start_time']}");

        // 1. Route per-stylist Cal.com API key & email
        $stylistId = (int) $context['stylist_id'];
        $eventTypeId = (int) $context['event_type_id'];

        $calComKeys = $this->secrets['calcom_keys'] ?? [
            1 => 'YOUR_AINA_CALCOM_API_KEY_HERE',
            2 => 'YOUR_DANIEL_CALCOM_API_KEY_HERE',
        ];
        $calComApiKey = $calComKeys[$stylistId] ?? 'YOUR_CALCOM_API_KEY_HERE';

        $stylistEmails = [
            1 => 'ainaaziss2002@gmail.com',
            2 => 'limdaniel29823@gmail.com',
        ];
        $assignedStylistEmail = $stylistEmails[$stylistId] ?? 'ainaaziss2002@gmail.com';

        // 2. Call Cal.com API v2 via Adapter
        $calComAdapter = new CalComAdapter($calComApiKey, $eventTypeId);
        $calResult = $calComAdapter->createBooking([
            'customer_name' => $context['customer_name'],
            'customer_email' => $context['customer_email'],
            'customer_phone' => $normalizedPhone,
            'appointment_date' => $context['appointment_date'],
            'start_time' => $context['start_time'],
            'event_type_id' => $eventTypeId,
            'services' => $context['services_summary']
        ]);

        $calcomBookingUid = $calResult['booking_uid'];
        $this->writeLog($traceId, 'CALCOM_SYNC', "Status={$calResult['status']} | UID={$calcomBookingUid}");

        // 3. Build Booking Entity & Commit MySQL Transaction
        $booking = new Booking(
            $context['customer_name'],
            $context['customer_email'],
            $normalizedPhone,
            $context['appointment_date'],
            $context['start_time'],
            $context['end_time'],
            $stylistId
        );
        $booking->setCalcomBookingUid($calcomBookingUid);

        foreach ($context['items'] as $item) {
            $booking->addBookingItem($item['service_id'], $item['price']);
        }

        mysqli_begin_transaction($this->conn);
        try {
            $bookingId = $this->bookingRepository->saveBooking($booking);
            if (!$bookingId) {
                throw new Exception("Database persistence failed.");
            }
            mysqli_commit($this->conn);
            $this->writeLog($traceId, 'DB_COMMIT', "Saved booking_id={$bookingId} with " . count($context['items']) . " service item(s)");
        } catch (Throwable $e) {
            mysqli_rollback($this->conn);
            $this->writeLog($traceId, 'DB_ROLLBACK', "Error: " . $e->getMessage());
            throw $e;
        }

        // 4. Route Confirmation Notifications via Brevo Service Adapter
        $brevoApiKey = $this->secrets['brevo_key'] ?? 'YOUR_BREVO_API_KEY_HERE';
        $brevoAdapter = new BrevoAdapter($brevoApiKey);

        $receiptPayload = [
            'booking_id' => $bookingId,
            'calcom_booking_uid' => $calcomBookingUid,
            'customer_name' => $context['customer_name'],
            'customer_email' => $context['customer_email'],
            'customer_phone' => $normalizedPhone,
            'stylist_name' => $context['stylist_name'],
            'stylist_email' => $assignedStylistEmail,
            'appointment_date' => $context['appointment_date'],
            'start_time' => $context['start_time'],
            'end_time' => $context['end_time'],
            'services' => $context['services_summary'],
            'total_price' => $context['total_price']
        ];

        $emailResult = $brevoAdapter->sendConfirmationEmail($receiptPayload);
        $customerStatus = $emailResult['customer']['status'] ?? 'FAILED';
        $stylistStatus = $emailResult['stylist']['status'] ?? 'FAILED';
        $receiptPayload['email_status'] = $customerStatus;

        $this->writeLog($traceId, 'BREVO_DISPATCH', "CustomerEmail={$customerStatus} ({$context['customer_email']}) | StylistEmail={$stylistStatus} ({$assignedStylistEmail})");

        // 5. Record Delivery Logs into MySQL `notifications` Table
        $this->recordNotifications($bookingId, [
            [
                'recipient_email' => $context['customer_email'],
                'notification_type' => 'CUSTOMER_CONFIRMATION',
                'delivery_status' => $customerStatus,
                'error_message' => $emailResult['customer']['error'] ?? null
            ],
            [
                'recipient_email' => $assignedStylistEmail,
                'notification_type' => 'STYLIST_ASSIGNMENT',
                'delivery_status' => $stylistStatus,
                'error_message' => $emailResult['stylist']['error'] ?? null
            ]
        ]);

        $this->writeLog($traceId, 'GATEWAY_COMPLETE', "Pipeline finished cleanly for booking_id={$bookingId}");

        return $receiptPayload;
    }

    /**
     * Normalize Malaysian phone numbers (e.g., 012-3456789 -> +60123456789)
     */
    private function normalizeMalaysianPhone(string $phone): string
    {
        $digits = preg_replace('/[^0-9+]/', '', $phone);
        if (strpos($digits, '0') === 0) {
            return '+6' . $digits;
        }
        return $digits;
    }

    /**
     * Persist notification delivery status into MySQL `notifications` table
     */
    private function recordNotifications(int $bookingId, array $logs): void
    {
        $sql = "INSERT INTO notifications
                (booking_id, recipient_email, notification_type, delivery_status, sent_at, error_message)
                VALUES (?, ?, ?, ?, NOW(), ?)";
        $stmt = mysqli_prepare($this->conn, $sql);
        if (!$stmt) {
            return;
        }

        foreach ($logs as $log) {
            mysqli_stmt_bind_param(
                $stmt,
                "issss",
                $bookingId,
                $log['recipient_email'],
                $log['notification_type'],
                $log['delivery_status'],
                $log['error_message']
            );
            mysqli_stmt_execute($stmt);
        }
        mysqli_stmt_close($stmt);
    }

    /**
     * Write structured audit trace to logs/middleware.log
     */
    private function writeLog(string $traceId, string $stage, string $message): void
    {
        $line = sprintf("[%s] [%s] [%s] %s%s", date('Y-m-d H:i:s'), $traceId, $stage, $message, PHP_EOL);
        file_put_contents($this->logFile, $line, FILE_APPEND);
    }
}
