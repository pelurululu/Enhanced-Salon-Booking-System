<?php

/*
 * SETUP AND CONNECTION CHECK. Open it in the browser after editing
 * config/integration.php. It is safe to run many times.
 *
 *   1. Updates the database structure if it is missing something.
 *   2. Finds each stylist's event type in Cal.com and saves the stylist in MySQL.
 *   3. Asks Cal.com for each stylist's open slots and shows the real
 *      request and response (useful as evidence in the report).
 */

// Only allow this page on your own computer, because it changes the database.
if (PHP_SAPI !== 'cli' && !in_array($_SERVER['REMOTE_ADDR'], ['127.0.0.1', '::1'], true)) {
    http_response_code(403);
    exit('This page only works on localhost.');
}

$configFile = __DIR__ . '/../config/integration.php';

if (!is_file($configFile)) {
    exit('Copy config/integration.example.php to config/integration.php and fill it in first.');
}

$config = require $configFile;
date_default_timezone_set($config['timezone']);

require_once __DIR__ . '/../config/db_connect.php';
require_once __DIR__ . '/../models/Stylist.php';
require_once __DIR__ . '/../services/CalComAdapter.php';

function countRows(mysqli $conn, string $sql, array $values): int
{
    $stmt = mysqli_prepare($conn, $sql);
    mysqli_stmt_execute($stmt, $values);

    return (int) mysqli_fetch_row(mysqli_stmt_get_result($stmt))[0];
}

function tableExists(mysqli $conn, string $table): bool
{
    return countRows(
        $conn,
        'SELECT COUNT(*) FROM information_schema.tables WHERE table_schema = DATABASE() AND table_name = ?',
        [$table]
    ) > 0;
}

function columnExists(mysqli $conn, string $table, string $column): bool
{
    return countRows(
        $conn,
        'SELECT COUNT(*) FROM information_schema.columns
         WHERE table_schema = DATABASE() AND table_name = ? AND column_name = ?',
        [$table, $column]
    ) > 0;
}

$databaseNotes = [];

// ---------- 1. Database structure ----------

if (tableExists($conn, 'salon_services') && !tableExists($conn, 'services')) {
    mysqli_query($conn, 'RENAME TABLE salon_services TO services');
    $databaseNotes[] = 'Renamed table "salon_services" to "services", the name used in the PHP code.';
}

if (!columnExists($conn, 'booking_items', 'price_at_booking')) {
    mysqli_query($conn, 'ALTER TABLE booking_items ADD price_at_booking DECIMAL(10,2) NOT NULL DEFAULT 0');
    $databaseNotes[] = 'Added column booking_items.price_at_booking.';
}

if (!columnExists($conn, 'stylists', 'email')) {
    mysqli_query($conn, 'ALTER TABLE stylists ADD email VARCHAR(150) NULL AFTER name');
    $databaseNotes[] = 'Added column stylists.email, needed to email the stylist.';
}

if (countRows($conn, 'SELECT COUNT(*) FROM services', []) === 0) {
    mysqli_query($conn, "INSERT INTO services (service_name, description, price) VALUES
        ('Signature Haircut & Wash', 'Precision cut, relaxing scalp wash, and blow-dry styling.', 45.00),
        ('Keratin Hair Spa Treatment', 'Deep conditioning repair mask with steam therapy.', 120.00),
        ('Full Hair Coloring', 'Ammonia-free gloss color tailored to your tone.', 180.00)");
    $databaseNotes[] = 'Added 3 sample services because the table was empty.';
}

// ---------- 2 and 3. Save each stylist, then test the Cal.com account ----------

function saveStylist(mysqli $conn, array $stylist, int $eventTypeId): void
{
    $exists = countRows(
        $conn,
        'SELECT COUNT(*) FROM stylists WHERE calcom_account_id = ?',
        [$stylist['calcom_username']]
    ) > 0;

    $sql = $exists
        ? 'UPDATE stylists SET name = ?, email = ?, event_type_id = ? WHERE calcom_account_id = ?'
        : 'INSERT INTO stylists (name, email, event_type_id, calcom_account_id) VALUES (?, ?, ?, ?)';

    $stmt = mysqli_prepare($conn, $sql);
    mysqli_stmt_execute($stmt, [
        $stylist['name'],
        $stylist['email'],
        (string) $eventTypeId,
        $stylist['calcom_username'],
    ]);
}

$calCom = new CalComAdapter(
    $config['calcom_base_url'],
    array_column($config['stylists'], 'api_key', 'calcom_username'),
    $config['timezone']
);

$requestedDate = $_GET['date'] ?? '';
$testDate = is_string($requestedDate) && preg_match('/^\d{4}-\d{2}-\d{2}$/', $requestedDate)
    ? $requestedDate
    : date('Y-m-d', strtotime('+1 day'));

$checks = [];

foreach ($config['stylists'] as $stylist) {
    try {
        $account = ['calcom_account_id' => $stylist['calcom_username']];
        $account['event_type_id'] = $calCom->findEventTypeId($account, $stylist['event_slug'] ?? 'salon-appointment');
        saveStylist($conn, $stylist, $account['event_type_id']);

        $slots = $calCom->getAvailableSlots($account, $testDate);
        $times = implode(', ', array_map(fn($slot) => substr($slot['start'], 0, 5), $slots));
        $message = $slots === [] ? "Connected, but no open slots on $testDate." : "Open slots on $testDate: $times";
        $ok = true;
    } catch (Throwable $e) {
        $message = $e->getMessage();
        $ok = false;
    }

    $checks[] = [
        'ok' => $ok,
        'name' => $stylist['name'],
        'message' => $message,
        'exchange' => $calCom->getLastExchange(),
    ];
}

$configuredAccounts = array_column($config['stylists'], 'calcom_username');

foreach ((new Stylist($conn))->getAll() as $stylist) {
    if (!in_array($stylist['calcom_account_id'], $configuredAccounts, true)) {
        $checks[] = [
            'ok' => false,
            'name' => $stylist['name'],
            'message' => 'In the database but not in config/integration.php, so customers cannot book this stylist.',
            'exchange' => [],
        ];
    }
}

$brevoReady = !in_array($config['brevo_api_key'], ['', 'PASTE_BREVO_KEY'], true);
?>
<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Integration setup check</title>
    <style>
        body { font-family: system-ui, sans-serif; max-width: 860px; margin: 2rem auto; padding: 0 1rem; line-height: 1.5; }
        .ok { color: #166534; }
        .bad { color: #b91c1c; }
        pre { background: #f4f4f5; padding: 1rem; overflow: auto; max-height: 420px; }
    </style>
</head>
<body>
    <h1>Integration setup check</h1>

    <h2>1. Database</h2>
    <ul>
        <?php foreach ($databaseNotes ?: ['Already up to date.'] as $note): ?>
            <li><?= htmlspecialchars($note) ?></li>
        <?php endforeach; ?>
    </ul>

    <h2>2. Cal.com accounts</h2>
    <form>
        <label>Test date <input type="date" name="date" value="<?= htmlspecialchars($testDate) ?>"></label>
        <button>Check</button>
    </form>

    <?php foreach ($checks as $check): ?>
        <h3 class="<?= $check['ok'] ? 'ok' : 'bad' ?>">
            <?= $check['ok'] ? 'OK' : 'PROBLEM' ?>: <?= htmlspecialchars($check['name']) ?>
        </h3>
        <p><?= htmlspecialchars($check['message']) ?></p>
        <?php if ($check['exchange'] !== []): ?>
            <details>
                <summary>Show the real request and response</summary>
                <pre><?= htmlspecialchars(json_encode($check['exchange'], JSON_PRETTY_PRINT | JSON_UNESCAPED_SLASHES)) ?></pre>
            </details>
        <?php endif; ?>
    <?php endforeach; ?>

    <h2>3. Brevo</h2>
    <p class="<?= $brevoReady ? 'ok' : 'bad' ?>">
        <?= $brevoReady ? 'An API key is filled in. Make a booking to test the email.' : 'No API key yet in config/integration.php.' ?>
    </p>

    <p><a href="../public/index.php">Open the booking page</a></p>
</body>
</html>
