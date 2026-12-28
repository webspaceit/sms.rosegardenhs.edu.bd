<?php
declare(strict_types=1);

namespace App\Services;

use App\Core\BranchContext;
use App\Core\Database;
use App\Core\Env;
use DateTimeImmutable;
use DateTimeZone;
use RuntimeException;

/**
 * Talks to a Hikvision ISAPI terminal and reports on the link.
 *
 * The attendance sync only writes rows; this class answers the operational
 * question the sync cannot: is the terminal reachable, what does it think it
 * is, and which enrolled people does it not know about.
 */
final class HikvisionDevice
{
    /** @return array<string, mixed> */
    public static function status(): array
    {
        $config = self::config();
        $branchId = $config['branch_id'];
        $pdo = Database::connection();

        $state = $pdo->prepare('SELECT last_polled_at FROM hikvision_sync_state WHERE device_key=:device AND branch_id=:branch LIMIT 1');
        $state->execute(['device' => $config['device_key'], 'branch' => $branchId]);
        $lastPolled = $state->fetchColumn();

        $counts = $pdo->prepare(
            'SELECT
                (SELECT COUNT(*) FROM attendances WHERE branch_id=:b1 AND remarks=:mark1) AS students,
                (SELECT COUNT(*) FROM teacher_attendances WHERE branch_id=:b2 AND remarks=:mark2) AS teachers,
                (SELECT COUNT(*) FROM staff_attendances WHERE branch_id=:b3 AND remarks=:mark3) AS staff'
        );
        $counts->execute([
            'b1' => $branchId, 'mark1' => 'Hikvision terminal',
            'b2' => $branchId, 'mark2' => 'Hikvision terminal',
            'b3' => $branchId, 'mark3' => 'Hikvision terminal',
        ]);
        $marked = $counts->fetch() ?: [];

        $status = [
            'configured' => $config['configured'],
            'base_url' => $config['base_url'],
            'username' => $config['username'],
            'branch_id' => $branchId,
            'device_key' => $config['device_key'],
            'last_polled_at' => is_string($lastPolled) ? $lastPolled : null,
            'marked' => [
                'students' => (int) ($marked['students'] ?? 0),
                'teachers' => (int) ($marked['teachers'] ?? 0),
                'staff' => (int) ($marked['staff'] ?? 0),
            ],
            'device_info' => null,
            'reachable' => false,
            'error' => null,
        ];

        if (!$config['configured']) {
            $status['error'] = 'Set HIKVISION_ISAPI_BASE_URL, HIKVISION_ISAPI_USERNAME and HIKVISION_ISAPI_PASSWORD in .env to enable this screen.';
            return $status;
        }

        try {
            $info = self::request('GET', '/ISAPI/System/deviceInfo', $config);
            $status['reachable'] = true;
            $device = $info['DeviceInfo'] ?? $info;
            $status['device_info'] = [
                'device_name' => (string) ($device['deviceName'] ?? ''),
                'model' => (string) ($device['model'] ?? ''),
                'serial' => (string) ($device['serialNumber'] ?? ''),
                'firmware' => (string) ($device['firmwareVersion'] ?? ''),
            ];
        } catch (RuntimeException $error) {
            $status['error'] = $error->getMessage();
        }

        return $status;
    }

    /**
     * People the app knows about but the terminal has never reported.
     *
     * A number here is a mis-enrolment on the device: the person swipes and
     * the event is dropped, so the register stays empty for them.
     *
     * @return array<int, array{type:string,id:string,name:string,employee_no:string}>
     */
    public static function unrecognisedNumbers(int $branchId, int $lookbackDays = 7): array
    {
        $pdo = Database::connection();
        $since = (new DateTimeImmutable('now', new DateTimeZone(date_default_timezone_get())))
            ->modify('-' . max(1, $lookbackDays) . ' days')
            ->format('Y-m-d H:i:s');

        $rows = [];
        $sources = [
            'student' => "SELECT student_id AS employee_no, name FROM students WHERE branch_id=:b AND status='active'",
            'teacher' => 'SELECT employee_id AS employee_no, name FROM teachers WHERE branch_id=:b',
            'staff' => 'SELECT employee_id AS employee_no, name FROM staff WHERE branch_id=:b',
        ];
        foreach ($sources as $type => $sql) {
            $statement = $pdo->prepare($sql);
            $statement->execute(['b' => $branchId]);
            foreach ($statement->fetchAll() as $row) {
                $rows[$type . ':' . $row['employee_no']] = [
                    'type' => $type,
                    'id' => $row['employee_no'],
                    'name' => (string) $row['name'],
                    'employee_no' => (string) $row['employee_no'],
                ];
            }
        }

        $seen = $pdo->prepare(
            'SELECT DISTINCT employee_no FROM hikvision_reported_numbers WHERE branch_id=:b AND reported_at >= :since'
        );
        $seen->execute(['b' => $branchId, 'since' => $since]);
        foreach ($seen->fetchAll(\PDO::FETCH_COLUMN) as $employeeNo) {
            unset($rows['student:' . $employeeNo], $rows['teacher:' . $employeeNo], $rows['staff:' . $employeeNo]);
        }

        return array_values($rows);
    }

    /**
     * When the sync last polled the terminal for this device and campus.
     *
     * Returns null when the terminal has never been polled, so the sync
     * falls back to its initial look-back window.
     */
    public static function lastPolledAt(string $deviceKey, int $branchId): ?string
    {
        $statement = Database::connection()->prepare(
            'SELECT last_polled_at FROM hikvision_sync_state WHERE device_key=:device AND branch_id=:branch LIMIT 1'
        );
        $statement->execute(['device' => $deviceKey, 'branch' => $branchId]);
        $value = $statement->fetchColumn();
        return is_string($value) && $value !== '' ? $value : null;
    }

    /**
     * Read the terminal clock and compare it with this server's clock.
     *
     * A terminal with a wrong clock stamps its events with the wrong time, so
     * the sync needs the difference to query the right window.
     *
     * @return array{device_time: DateTimeImmutable, skew_seconds: int}|null
     */
    public static function clock(): ?array
    {
        try {
            $config = self::config();
            if (!$config['configured']) {
                return null;
            }
            $response = self::request('GET', '/ISAPI/System/time?format=json', $config);
            $data = $response['Time'] ?? $response;
            $raw = trim((string) ($data['localTime'] ?? ''));
            if ($raw === '') {
                return null;
            }
            $deviceTime = new DateTimeImmutable($raw);
            $now = new DateTimeImmutable('now', new DateTimeZone(date_default_timezone_get()));
            return [
                'device_time' => $deviceTime,
                'skew_seconds' => $deviceTime->getTimestamp() - $now->getTimestamp(),
            ];
        } catch (\Throwable) {
            return null;
        }
    }

    /** @return array<string, mixed> */
    public static function config(): array
    {
        $baseUrl = rtrim(trim((string) Env::get('HIKVISION_ISAPI_BASE_URL', '')), '/');
        $username = trim((string) Env::get('HIKVISION_ISAPI_USERNAME', ''));
        $password = (string) Env::get('HIKVISION_ISAPI_PASSWORD', '');
        $branchId = (int) Env::get('HIKVISION_BRANCH_ID', 0);
        if ($branchId <= 0) {
            $branchId = BranchContext::id();
        }

        return [
            'base_url' => $baseUrl,
            'username' => $username,
            'password' => $password,
            'branch_id' => $branchId,
            'device_key' => $baseUrl === '' ? '' : hash('sha256', strtolower($baseUrl)),
            'configured' => $baseUrl !== '' && $username !== '' && $password !== '',
        ];
    }

    /**
     * An ISAPI request with Digest auth.
     *
     * @param array<string, mixed>|null $body
     * @return array<string, mixed>
     */
    public static function request(string $method, string $path, ?array $config = null, ?array $body = null): array
    {
        $config = $config ?? self::config();
        if (!$config['configured']) {
            throw new RuntimeException('The Hikvision terminal is not configured.');
        }
        if (!extension_loaded('curl')) {
            throw new RuntimeException('PHP cURL is required for the Hikvision ISAPI connection.');
        }

        $url = $config['base_url'] . $path;
        $curl = curl_init($url);
        if ($curl === false) {
            throw new RuntimeException('Could not initialize the Hikvision connection.');
        }
        $options = [
            CURLOPT_RETURNTRANSFER => true,
            CURLOPT_CONNECTTIMEOUT => 12,
            CURLOPT_TIMEOUT => 25,
            CURLOPT_HTTPAUTH => CURLAUTH_DIGEST,
            CURLOPT_USERPWD => $config['username'] . ':' . $config['password'],
            CURLOPT_SSL_VERIFYPEER => Env::bool('HIKVISION_ISAPI_VERIFY_TLS', true),
            CURLOPT_SSL_VERIFYHOST => Env::bool('HIKVISION_ISAPI_VERIFY_TLS', true) ? 2 : 0,
        ];
        if ($method === 'POST') {
            $options[CURLOPT_POST] = true;
            $options[CURLOPT_POSTFIELDS] = json_encode($body ?? [], JSON_THROW_ON_ERROR);
            $options[CURLOPT_HTTPHEADER] = ['Content-Type: application/json', 'Accept: application/json'];
        }
        curl_setopt_array($curl, $options);

        $raw = curl_exec($curl);
        $status = (int) curl_getinfo($curl, CURLINFO_RESPONSE_CODE);
        $error = curl_error($curl);

        if (!is_string($raw)) {
            throw new RuntimeException('Hikvision connection failed: ' . ($error !== '' ? $error : 'unknown cURL error'));
        }
        if ($status < 200 || $status >= 300) {
            throw new RuntimeException('Hikvision ISAPI returned HTTP ' . $status . '. Verify the terminal IP, account and ISAPI permission.');
        }
        $trimmed = ltrim($raw);
        // Some ISAPI endpoints (notably /ISAPI/System/deviceInfo on the
        // DS-K1T642EFW firmware) answer in XML even when JSON is requested.
        if (str_starts_with($trimmed, '<')) {
            return self::xmlToArray($trimmed);
        }
        $decoded = json_decode($raw, true);
        if (!is_array($decoded)) {
            throw new RuntimeException('Hikvision returned a non-JSON response. Confirm that this firmware supports ISAPI JSON.');
        }
        return $decoded;
    }

    /**
     * Convert an ISAPI XML document into the array shape the JSON endpoints use.
     *
     * @return array<string, mixed>
     */
    private static function xmlToArray(string $xml): array
    {
        $previous = libxml_use_internal_errors(true);
        $element = simplexml_load_string($xml);
        libxml_clear_errors();
        libxml_use_internal_errors($previous);
        if ($element === false) {
            throw new RuntimeException('Hikvision returned an unreadable XML response.');
        }
        $decoded = json_decode((string) json_encode($element), true);
        if (!is_array($decoded)) {
            throw new RuntimeException('Hikvision returned an unexpected XML response.');
        }
        return $decoded;
    }
}
