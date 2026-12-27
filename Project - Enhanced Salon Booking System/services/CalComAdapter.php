<?php

/**
 * ADAPTER PATTERN
 *
 * The only class that knows how Cal.com works: its web addresses, headers,
 * UTC times and JSON format. The rest of the system uses simple PHP arrays
 * and local salon times. If Cal.com changes, only this file changes.
 */
class CalComAdapter
{
    // Cal.com needs a version date in a header. Each endpoint has its own.
    private const SLOTS_API_VERSION = '2024-09-04';
    private const BOOKINGS_API_VERSION = '2026-02-25';
    private const EVENT_TYPES_API_VERSION = '2026-06-12';

    private string $baseUrl;
    private array $apiKeys;
    private DateTimeZone $salonTimezone;
    private array $lastExchange = [];

    /**
     * @param array $apiKeys Cal.com username => API key
     */
    public function __construct(string $baseUrl, array $apiKeys, string $timezone)
    {
        $this->baseUrl = rtrim($baseUrl, '/');
        $this->apiKeys = $apiKeys;
        $this->salonTimezone = new DateTimeZone($timezone);
    }

    /**
     * Find the ID number of a stylist's event type from the last part of its
     * link, e.g. "salon-appointment" in cal.com/luxe-aina-stylist/salon-appointment.
     *
     * Only tools/setup.php uses this. The ID is then stored in MySQL.
     */
    public function findEventTypeId(array $stylist, string $slug): int
    {
        $query = http_build_query([
            'username' => $stylist['calcom_account_id'],
            'eventSlug' => $slug,
        ]);

        $response = $this->sendRequest(
            'GET',
            '/event-types?' . $query,
            self::EVENT_TYPES_API_VERSION,
            $stylist
        );

        $data = $response['data'] ?? [];
        $eventTypes = isset($data['id']) ? [$data] : $data; // accept one item or a list

        foreach ($eventTypes as $eventType) {
            if (($eventType['slug'] ?? '') === $slug) {
                return (int) $eventType['id'];
            }
        }

        throw new RuntimeException(
            "Cal.com has no link cal.com/{$stylist['calcom_account_id']}/$slug. " .
            'Check the username, and that the link is switched on in Cal.com.'
        );
    }

    /**
     * Get one stylist's open slots for one day.
     *
     * @return array e.g. [['start' => '10:00:00', 'end' => '11:00:00'], ...]
     */
    public function getAvailableSlots(array $stylist, string $date): array
    {
        $query = http_build_query([
            'eventTypeId' => $stylist['event_type_id'],
            'start' => $this->toUtc($date, '00:00:00'),
            'end' => $this->toUtc($date, '23:59:59'),
            'timeZone' => $this->salonTimezone->getName(),
            'format' => 'range', // "range" returns the start AND end of each slot
        ]);

        $response = $this->sendRequest(
            'GET',
            '/slots?' . $query,
            self::SLOTS_API_VERSION,
            $stylist
        );

        // Cal.com groups slots by date: {"2026-12-29": [{"start":..., "end":...}]}
        $slots = [];

        foreach ($response['data'][$date] ?? [] as $slot) {
            $slots[] = [
                'start' => $this->toSalonTime($slot['start']),
                'end' => $this->toSalonTime($slot['end']),
            ];
        }

        return $slots;
    }

    /**
     * Create an appointment in one stylist's Cal.com calendar.
     *
     * @return string Cal.com's unique booking reference (uid)
     */
    public function createBooking(array $stylist, array $booking): string
    {
        $response = $this->sendRequest(
            'POST',
            '/bookings',
            self::BOOKINGS_API_VERSION,
            $stylist,
            [
                'eventTypeId' => (int) $stylist['event_type_id'],
                'start' => $this->toUtc($booking['appointment_date'], $booking['start_time']),
                'attendee' => [
                    'name' => $booking['customer_name'],
                    'email' => $booking['customer_email'],
                    'timeZone' => $this->salonTimezone->getName(),
                    'language' => 'en',
                ],
                'metadata' => [
                    'source' => 'Enhanced Salon Booking System',
                    'customerPhone' => $booking['customer_phone'],
                ],
            ]
        );

        $uid = $response['data']['uid'] ?? '';
        $status = $response['data']['status'] ?? 'unknown';

        if ($uid === '' || $status !== 'accepted') {
            throw new RuntimeException(
                "Cal.com did not confirm the booking (uid: '$uid', status: $status). " .
                "If the status is 'pending', turn off 'Requires confirmation' in the event type."
            );
        }

        return $uid;
    }

    /**
     * Cancel an appointment. Used only to undo a Cal.com booking when our own
     * database could not save it.
     */
    public function cancelBooking(array $stylist, string $uid, string $reason): void
    {
        $this->sendRequest(
            'POST',
            '/bookings/' . rawurlencode($uid) . '/cancel',
            self::BOOKINGS_API_VERSION,
            $stylist,
            ['cancellationReason' => $reason]
        );
    }

    /**
     * The most recent request and response, with the API key hidden.
     * Used as report evidence and for finding problems.
     */
    public function getLastExchange(): array
    {
        return $this->lastExchange;
    }

    /**
     * Send one HTTP request to Cal.com and return the decoded JSON.
     */
    private function sendRequest(
        string $method,
        string $path,
        string $apiVersion,
        array $stylist,
        ?array $body = null
    ): array {
        $this->lastExchange = [];
        $apiKey = $this->apiKeys[$stylist['calcom_account_id']] ?? '';

        if ($apiKey === '') {
            throw new RuntimeException(
                "No Cal.com API key in config/integration.php for '{$stylist['calcom_account_id']}'."
            );
        }

        $curl = curl_init($this->baseUrl . $path);

        curl_setopt_array($curl, [
            CURLOPT_CUSTOMREQUEST => $method,
            CURLOPT_RETURNTRANSFER => true, // return the answer instead of printing it
            CURLOPT_CONNECTTIMEOUT => 5,    // never leave the customer waiting forever
            CURLOPT_TIMEOUT => 15,
            CURLOPT_HTTPHEADER => [
                'Authorization: Bearer ' . $apiKey,
                'cal-api-version: ' . $apiVersion,
                'Content-Type: application/json',
                'Accept: application/json',
            ],
        ]);

        if ($body !== null) {
            curl_setopt($curl, CURLOPT_POSTFIELDS, json_encode($body, JSON_THROW_ON_ERROR));
        }

        $rawResponse = curl_exec($curl);
        $httpCode = curl_getinfo($curl, CURLINFO_RESPONSE_CODE);
        $decoded = is_string($rawResponse) ? json_decode($rawResponse, true) : null;

        $this->lastExchange = [
            'request' => [
                'method' => $method,
                'url' => $this->baseUrl . $path,
                'headers' => [
                    'Authorization' => 'Bearer (hidden)',
                    'cal-api-version' => $apiVersion,
                ],
                'body' => $body,
            ],
            'response' => [
                'http_code' => $httpCode,
                'body' => $decoded ?? $rawResponse,
            ],
        ];

        if ($rawResponse === false) {
            throw new RuntimeException('Could not reach Cal.com: ' . curl_error($curl));
        }

        // 200-299 means success. 400 = bad request, 401 = wrong key, 404 = not found.
        if ($httpCode < 200 || $httpCode > 299 || !is_array($decoded)) {
            $message = $decoded['error']['message'] ?? substr($rawResponse, 0, 200);

            throw new RuntimeException("Cal.com returned HTTP $httpCode: $message");
        }

        return $decoded;
    }

    /** "2026-12-29", "10:00:00" (Malaysia) becomes "2026-12-29T02:00:00Z" (UTC). */
    private function toUtc(string $date, string $time): string
    {
        return (new DateTimeImmutable("$date $time", $this->salonTimezone))
            ->setTimezone(new DateTimeZone('UTC'))
            ->format('Y-m-d\TH:i:s\Z');
    }

    /** "2026-12-29T10:00:00.000+08:00" becomes "10:00:00" (Malaysia). */
    private function toSalonTime(string $isoTime): string
    {
        return (new DateTimeImmutable($isoTime))
            ->setTimezone($this->salonTimezone)
            ->format('H:i:s');
    }
}
