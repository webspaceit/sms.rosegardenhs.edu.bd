<?php
declare(strict_types=1);

/**
 * Attendance sync agent for a PC inside the school network.
 *
 * The production server cannot reach the school LAN, so this PC reads the
 * Hikvision terminal directly and POSTs the attendance events to the server.
 * The server then writes them into the attendance registers exactly as the
 * direct sync does.
 *
 * Run on the school PC (Windows Task Scheduler, every minute):
 *   php scripts\sync-agent.php --server=https://sms.rosegardenhs.edu.bd --key=AGENT_KEY
 *
 * Or put the settings in .env on the PC:
 *   AGENT_SERVER_URL=https://sms.rosegardenhs.edu.bd
 *   AGENT_KEY=<HIKVISION_AGENT_KEY from the server .env>
 *   HIKVISION_ISAPI_BASE_URL=http://192.168.10.101
 *   HIKVISION_ISAPI_USERNAME=admin
 *   HIKVISION_ISAPI_PASSWORD=...
 *   HIKVISION_BRANCH_ID=1
 *
 * Flags:
 *   --server=URL   production app URL (required, or AGENT_SERVER_URL)
 *   --key=KEY      agent key from the server .env (required, or AGENT_KEY)
 *   --once         run one poll and exit (default; use a loop outside)
 *   --since="Y-m-d H:i:s"  backfill from this moment
 *   --quiet        only print errors
 */

if (PHP_SAPI !== 'cli') {
    http_response_code(404);
    exit;
}

define('BASE_PATH', dirname(__DIR__));
spl_autoload_register(static function (string $class): void {
    $prefix = 'App\\';
    if (!str_starts_with($class, $prefix)) {
        return;
    }
    $file = BASE_PATH . '/app/' . str_replace('\\', '/', substr($class, strlen($prefix))) . '.php';
    if (is_file($file)) {
        require $file;
    }
});

use App\Core\Env;
use App\Services\HikvisionAttendanceSync;
use App\Services\HikvisionDevice;
use App\Services\HikvisionSettings;

Env::load(BASE_PATH . '/.env');
date_default_timezone_set((string) Env::get('APP_TIMEZONE', 'Asia/Dhaka'));

$options = ['server' => '', 'key' => '', 'since' => null, 'quiet' => false];
foreach (array_slice($argv ?? [], 1) as $argument) {
    if (str_starts_with($argument, '--server=')) {
        $options['server'] = rtrim(trim(substr($argument, strlen('--server='))), '/');
    } elseif (str_starts_with($argument, '--key=')) {
        $options['key'] = trim(substr($argument, strlen('--key=')));
    } elseif (str_starts_with($argument, '--since=')) {
        $options['since'] = trim(substr($argument, strlen('--since=')));
    } elseif ($argument === '--quiet') {
        $options['quiet'] = true;
    }
}
$server = $options['server'] !== '' ? $options['server'] : rtrim(trim((string) Env::get('AGENT_SERVER_URL', '')), '/');
$key = $options['key'] !== '' ? $options['key'] : trim((string) Env::get('AGENT_KEY', ''));
if ($server === '' || $key === '') {
    fwrite(STDERR, "Set --server=URL and --key=AGENT_KEY (or AGENT_SERVER_URL and AGENT_KEY in .env).\n");
    exit(2);
}

try {
    $connection = HikvisionSettings::connection();
    if (!$connection['configured']) {
        throw new RuntimeException('Set the terminal address, account and password on the Attendance Terminal setup screen (or in .env).');
    }
    $timezone = new DateTimeZone(date_default_timezone_get());
    $now = new DateTimeImmutable('now', $timezone);
    $start = is_string($options['since']) && $options['since'] !== ''
        ? new DateTimeImmutable($options['since'], $timezone)
        : $now->modify('-3 days');

    // The terminal filters events by its own clock; ask in device time.
    $clock = HikvisionDevice::clock();
    $skew = $clock !== null && abs($clock['skew_seconds']) >= 30 ? $clock['skew_seconds'] : 0;
    $deviceZone = $clock !== null ? $clock['device_time']->getTimezone() : $timezone;
    $queryStart = $start->modify(($skew >= 0 ? '+' : '-') . abs($skew) . ' seconds')->setTimezone($deviceZone);
    $queryEnd = $now->modify(($skew >= 0 ? '+' : '-') . abs($skew) . ' seconds')->modify('+1 minute')->setTimezone($deviceZone);

    $events = HikvisionAttendanceSync::fetchEvents($connection, $queryStart, $queryEnd, $skew, $timezone);
    $body = json_encode([
        'device_key' => $connection['device_key'],
        'branch_id' => $connection['branch_id'],
        'events' => $events,
    ], JSON_THROW_ON_ERROR);

    $curl = curl_init($server . '/api/hikvision/events');
    if ($curl === false) {
        throw new RuntimeException('Could not initialize the HTTP client.');
    }
    curl_setopt_array($curl, [
        CURLOPT_POST => true,
        CURLOPT_POSTFIELDS => $body,
        CURLOPT_HTTPHEADER => ['Content-Type: application/json', 'Accept: application/json', 'X-Agent-Key: ' . $key],
        CURLOPT_RETURNTRANSFER => true,
        CURLOPT_CONNECTTIMEOUT => 15,
        CURLOPT_TIMEOUT => 60,
    ]);
    $raw = curl_exec($curl);
    $status = (int) curl_getinfo($curl, CURLINFO_RESPONSE_CODE);
    $error = curl_error($curl);
    if (!is_string($raw)) {
        $hint = '';
        if (stripos($error, 'certificate') !== false) {
            $hint = ' (PHP has no CA bundle configured on this PC; set curl.cainfo in php.ini to a cacert.pem file, or use --server=http://... only inside a trusted network)';
        }
        throw new RuntimeException('Could not reach the server: ' . ($error !== '' ? $error : 'unknown cURL error') . $hint);
    }
    $response = json_decode($raw, true);
    if ($status < 200 || $status >= 300 || !is_array($response) || empty($response['ok'])) {
        $message = is_array($response) ? (string) ($response['error'] ?? '') : mb_substr(trim($raw), 0, 200);
        throw new RuntimeException('Server rejected the sync (HTTP ' . $status . '): ' . ($message !== '' ? $message : 'no details'));
    }
    $result = $response['result'] ?? [];
    if (!$options['quiet']) {
        printf(
            "Agent sync complete: %d events sent, %d matched, %d inserted, %d updated, %d unmatched, %d ambiguous, %d unknown person.\n",
            (int) ($result['events'] ?? 0),
            (int) ($result['matched'] ?? 0),
            (int) ($result['inserted'] ?? 0),
            (int) ($result['updated'] ?? 0),
            (int) ($result['unmatched'] ?? 0),
            (int) ($result['ambiguous'] ?? 0),
            (int) ($result['unknown_person'] ?? 0),
        );
    }
} catch (Throwable $error) {
    fwrite(STDERR, 'Agent sync failed: ' . $error->getMessage() . PHP_EOL);
    exit(1);
}
