<?php

class CalComAdapter
{
    private string $apiKey;
    private int $defaultEventTypeId;
    private string $apiUrl = 'https://' . 'api.' . 'cal.com' . '/v2/bookings';

    public function __construct(string $apiKey = '', int $defaultEventTypeId = 0)
    {
        $this->apiKey = trim($apiKey);
        $this->defaultEventTypeId = $defaultEventTypeId;
    }

    /**
     * Create a booking on Cal.com API v2 and return the booking UID.
     */
    public function createBooking(array $data): array
    {
        $eventTypeId = !empty($data['event_type_id'])
            ? (int) $data['event_type_id']
            : $this->defaultEventTypeId;

        // Convert Malaysia local date + start_time (GMT+8) into ISO-8601 UTC format for Cal.com v2
        $localDt = new DateTime($data['appointment_date'] . ' ' . $data['start_time'], new DateTimeZone('Asia/Kuala_Lumpur'));
        $localDt->setTimezone(new DateTimeZone('UTC'));
        $startIso = $localDt->format('Y-m-d\TH:i:s.000\Z');

        // Fallback if no real Cal.com API key or Event Type ID is configured yet
        if ($this->apiKey === '' || $this->apiKey === 'YOUR_CALCOM_API_KEY_HERE' || $eventTypeId <= 0) {
            $fallbackUid = 'CAL-' . date('Ymd') . '-' . strtoupper(substr(uniqid(), -5));
            $this->logCalCom("SKIPPED (Missing API key or EventTypeId=$eventTypeId) -> Fallback UID: $fallbackUid");
            return [
                'status' => 'SIMULATED',
                'booking_uid' => $fallbackUid
            ];
        }

        $payload = [
            'start' => $startIso,
            'eventTypeId' => $eventTypeId,
            'attendee' => [
                'name' => $data['customer_name'],
                'email' => $data['customer_email'],
                'timeZone' => 'Asia/Kuala_Lumpur',
                'language' => 'en'
            ],
            'metadata' => [
                'assigned_stylist' => $data['stylist_name'] ?? 'Assigned Stylist',
                'services' => $data['services'] ?? '',
                'phone' => $data['customer_phone'] ?? ''
            ]
        ];

        $ch = curl_init($this->apiUrl);
        curl_setopt_array($ch, [
            CURLOPT_RETURNTRANSFER => true,
            CURLOPT_POST => true,
            CURLOPT_HTTPHEADER => [
                'Authorization: Bearer ' . $this->apiKey,
                'cal-api-version: 2024-08-13',
                'Content-Type: application/json'
            ],
            CURLOPT_POSTFIELDS => json_encode($payload),
            CURLOPT_SSL_VERIFYPEER => false,
            CURLOPT_TIMEOUT => 20
        ]);

        $response = curl_exec($ch);
        $httpCode = (int) curl_getinfo($ch, CURLINFO_HTTP_CODE);
        $curlErr = curl_error($ch);
        curl_close($ch);

        $decoded = json_decode((string) $response, true);
        $this->logCalCom("EventTypeId=$eventTypeId | Start=$startIso | HTTP=$httpCode | Err=$curlErr | Resp=" . substr((string) $response, 0, 300));

        if ($httpCode >= 200 && $httpCode < 300 && !empty($decoded['data']['uid'])) {
            return [
                'status' => 'BOOKED',
                'booking_uid' => $decoded['data']['uid'],
                'http_code' => $httpCode
            ];
        }

        // Graceful fallback so database & Brevo email still complete if Cal.com rejects
        $fallbackUid = 'CAL-' . date('Ymd') . '-' . strtoupper(substr(uniqid(), -5));
        return [
            'status' => 'FALLBACK',
            'booking_uid' => $fallbackUid,
            'http_code' => $httpCode
        ];
    }

    private function logCalCom(string $message): void
    {
        $logDir = __DIR__ . '/../logs';
        if (!is_dir($logDir)) {
            mkdir($logDir, 0777, true);
        }
        file_put_contents($logDir . '/calcom.log', '[' . date('Y-m-d H:i:s') . '] ' . $message . PHP_EOL, FILE_APPEND);
    }
}
