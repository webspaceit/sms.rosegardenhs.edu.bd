<?php
declare(strict_types=1);

/**
 * Local stand-in for a Hikvision DS-K1T642 series terminal.
 *
 * Speaks the same ISAPI surface the real device does, so the production
 * sync service can be exercised end-to-end without hardware:
 *   - HTTP Digest auth (realm "DS-K1T642EFW")
 *   - POST /ISAPI/AccessControl/AcsEvent?format=json with AcsEventCond
 *   - GET  /ISAPI/System/deviceInfo
 *   - PUT  /ISAPI/AccessControl/RemoteControl/door/1
 *
 * Run:  php scripts/fake-hikvision-terminal.php 127.0.0.1:8765
 */

if (PHP_SAPI !== 'cli') {
    http_response_code(404);
    exit;
}

$listen = $argv[1] ?? '127.0.0.1:8765';
$user = 'app-reader';
$pass = 'terminal-secret';
$realm = 'DS-K1T642EFW';
$nonce = bin2hex(random_bytes(8));

$server = stream_socket_server('tcp://' . $listen, $errno, $errstr);
if ($server === false) {
    fwrite(STDERR, "Could not bind {$listen}: {$errstr}\n");
    exit(1);
}
fwrite(STDOUT, "Fake Hikvision terminal listening on http://{$listen}\n");

// The events this terminal reports. Mix of matched, unmatched and ambiguous.
$events = [
    // Matched: student
    ['employeeNoString' => 'STU-2026-078', 'time' => date('c', time() - 3600), 'attendanceStatus' => 'present', 'statusValue' => 1, 'name' => 'Arif Hasan'],
    // Matched: teacher
    ['employeeNoString' => 'TCH-111', 'time' => date('c', time() - 3300), 'attendanceStatus' => 'present', 'statusValue' => 1, 'name' => 'Rebeka Sharmin'],
    // Matched: staff
    ['employeeNoString' => 'STF-001', 'time' => date('c', time() - 3000), 'attendanceStatus' => 'present', 'statusValue' => 1, 'name' => 'Demo Accountant'],
    // Unmatched: nobody enrolled with this number
    ['employeeNoString' => 'STU-9999-999', 'time' => date('c', time() - 2700), 'attendanceStatus' => 'present', 'statusValue' => 1, 'name' => 'Unknown'],
    // Denied access, not attendance: must be ignored by the sync
    ['employeeNoString' => 'STU-2026-079', 'time' => date('c', time() - 2400), 'attendanceStatus' => '', 'statusValue' => 2, 'name' => 'Nusrat Jahan'],
];

function digest_challenge(string $realm, string $nonce): array
{
    return ['WWW-Authenticate: Digest realm="' . $realm . '", qop="auth", nonce="' . $nonce . '", opaque="' . md5($realm) . '"'];
}

function digest_ok(string $header, string $method, string $user, string $pass, string $realm, string $nonce): bool
{
    if (!preg_match('/username="([^"]*)"/', $header, $u)) return false;
    if (!preg_match('/realm="([^"]*)"/', $header, $r)) return false;
    if (!preg_match('/nonce="([^"]*)"/', $header, $n)) return false;
    if (!preg_match('/uri="([^"]*)"/', $header, $uri)) return false;
    if (!preg_match('/response="([^"]*)"/', $header, $resp)) return false;
    if ($u[1] !== $user || $r[1] !== $realm || $n[1] !== $nonce) return false;

    $ha1 = md5($user . ':' . $realm . ':' . $pass);
    $ha2 = md5($method . ':' . $uri[1]);
    $qop = preg_match('/qop="?([^",]+)/', $header, $q) ? $q[1] : '';
    if ($qop !== '') {
        preg_match('/nc=([0-9a-fA-F]+)/', $header, $nc);
        preg_match('/cnonce="([^"]*)"/', $header, $cn);
        $expected = md5($ha1 . ':' . $nonce . ':' . ($nc[1] ?? '') . ':' . ($cn[1] ?? '') . ':' . $qop . ':' . $ha2);
    } else {
        $expected = md5($ha1 . ':' . $nonce . ':' . $ha2);
    }
    return hash_equals($expected, $resp[1]);
}

function respond($client, int $status, string $body, array $headers = []): void
{
    $reason = [200 => 'OK', 401 => 'Unauthorized', 404 => 'Not Found', 400 => 'Bad Request'][$status] ?? 'Error';
    $out = "HTTP/1.1 {$status} {$reason}\r\nContent-Type: application/json\r\nContent-Length: " . strlen($body) . "\r\nConnection: close\r\n";
    foreach ($headers as $h) $out .= $h . "\r\n";
    $out .= "\r\n" . $body;
    fwrite($client, $out);
}

while ($conn = @stream_socket_accept($server, -1)) {
    $raw = fread($conn, 65535);
    if ($raw === '' || $raw === false) { fclose($conn); continue; }

    [$head] = explode("\r\n\r\n", $raw, 2);
    $lines = explode("\r\n", $head);
    [$method, $target] = explode(' ', $lines[0]);
    $path = parse_url($target, PHP_URL_PATH);
    $auth = '';
    foreach ($lines as $line) {
        if (stripos($line, 'Authorization:') === 0) $auth = trim(substr($line, 14));
    }

    // Require Digest auth on every request, like the device does.
    if ($auth === '' || !digest_ok($auth, $method, $user, $pass, $realm, $nonce)) {
        respond($conn, 401, '{"statusCode":4,"statusString":"Unauthorized"}', digest_challenge($realm, $nonce));
        fclose($conn);
        continue;
    }

    $body = '';
    $pos = strpos($raw, "\r\n\r\n");
    if ($pos !== false) $body = substr($raw, $pos + 4);

    if ($method === 'GET' && $path === '/ISAPI/System/deviceInfo') {
        respond($conn, 200, json_encode([
            'DeviceInfo' => [
                'deviceName' => 'DS-K1T642EFW (fake)',
                'model' => 'DS-K1T642EFW',
                'serialNumber' => 'DS-K1T642EFW20260101FAKE',
                'firmwareVersion' => 'V3.3.0 build 250101',
                'deviceType' => 'AccessControl',
            ],
        ]));
        fclose($conn);
        continue;
    }

    if ($method === 'PUT' && str_starts_with((string) $path, '/ISAPI/AccessControl/RemoteControl/door/')) {
        respond($conn, 200, '{"statusCode":1,"statusString":"OK"}');
        fclose($conn);
        continue;
    }

    // Demo hook: swipe a new person at the terminal on demand.
    if ($method === 'POST' && $path === '/ISAPI/Demo/swipe') {
        $in = json_decode($body, true) ?: [];
        $no = trim((string) ($in['employeeNo'] ?? ''));
        if ($no !== '') {
            $events[] = [
                'employeeNoString' => $no,
                'time' => date('c'),
                'attendanceStatus' => 'present',
                'statusValue' => 1,
                'name' => (string) ($in['name'] ?? 'Onsite person'),
            ];
        }
        respond($conn, 200, json_encode(['statusCode' => 1, 'swiped' => $no, 'totalEvents' => count($events)]));
        fclose($conn);
        continue;
    }

    if ($method === 'POST' && $path === '/ISAPI/AccessControl/AcsEvent') {
        $cond = json_decode($body, true)['AcsEventCond'] ?? [];
        $start = strtotime((string) ($cond['startTime'] ?? 'now'));
        $end = strtotime((string) ($cond['endTime'] ?? 'now'));
        $position = (int) ($cond['searchResultPosition'] ?? 0);
        $max = (int) ($cond['maxResults'] ?? 100);

        $matching = array_values(array_filter($events, static function (array $e) use ($start, $end): bool {
            $t = strtotime($e['time']);
            return $t >= $start && $t <= $end;
        }));
        $page = array_slice($matching, $position, $max);

        respond($conn, 200, json_encode([
            'AcsEvent' => [
                'searchID' => $cond['searchID'] ?? '',
                'responseStatusStrg' => count($matching) > $position + count($page) ? 'MORE' : 'OK',
                'numOfMatches' => count($page),
                'totalMatches' => count($matching),
                'InfoList' => $page,
            ],
        ]));
        fclose($conn);
        continue;
    }

    respond($conn, 404, '{"statusCode":4,"statusString":"Not Found"}');
    fclose($conn);
}
