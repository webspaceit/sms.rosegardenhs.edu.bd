<?php
declare(strict_types=1);

namespace App\Services;

use App\Core\BranchContext;
use App\Core\Database;
use App\Core\Env;
use App\Core\TeacherAttendancePolicy;
use DateTimeImmutable;
use DateTimeZone;
use RuntimeException;

/** Pulls attendance-marked access events from a Hikvision MinMoe terminal. */
final class HikvisionAttendanceSync
{
    /**
     * @param string|null $since  Optional catch-up start (Y-m-d H:i:s, app timezone).
     *                            When given, events are read from that moment instead
     *                            of the last poll, e.g. to backfill a day the cron missed.
     * @return array{events:int,matched:int,unmatched:int,ambiguous:int,inserted:int,updated:int,unknown_person:int}
     */
    public static function run(?string $since = null): array
    {
        $baseUrl = rtrim(trim((string) Env::get('HIKVISION_ISAPI_BASE_URL', '')), '/');
        $username = trim((string) Env::get('HIKVISION_ISAPI_USERNAME', ''));
        $password = (string) Env::get('HIKVISION_ISAPI_PASSWORD', '');
        if ($baseUrl === '' || $username === '' || $password === '') {
            throw new RuntimeException('Set HIKVISION_ISAPI_BASE_URL, HIKVISION_ISAPI_USERNAME, and HIKVISION_ISAPI_PASSWORD in .env.');
        }
        if (!str_starts_with($baseUrl, 'http://') && !str_starts_with($baseUrl, 'https://')) {
            throw new RuntimeException('HIKVISION_ISAPI_BASE_URL must start with http:// or https://.');
        }
        if (!extension_loaded('curl')) {
            throw new RuntimeException('PHP cURL is required for the Hikvision ISAPI connection.');
        }

        $timezone = new DateTimeZone(date_default_timezone_get());
        $now = new DateTimeImmutable('now', $timezone);
        $branchId = (int) Env::get('HIKVISION_BRANCH_ID', 0);
        if ($branchId <= 0) {
            $branchId = BranchContext::id();
        }

        $pdo = Database::connection();
        $deviceKey = hash('sha256', strtolower($baseUrl));
        $lastPolled = HikvisionDevice::lastPolledAt($deviceKey, $branchId);
        if (is_string($since) && trim($since) !== '') {
            $start = new DateTimeImmutable($since, $timezone);
        } else {
            $start = is_string($lastPolled) && $lastPolled !== ''
                ? (new DateTimeImmutable($lastPolled, $timezone))->modify('-2 minutes')
                : $now->modify('-3 days');
        }

        // The terminal keeps its own clock and can be wrong by minutes or hours.
        // It filters the event query against that clock, so ask in device time.
        $clock = HikvisionDevice::clock();
        $skew = $clock !== null && abs($clock['skew_seconds']) >= 30 ? $clock['skew_seconds'] : 0;
        $deviceZone = $clock !== null ? $clock['device_time']->getTimezone() : $timezone;
        $queryStart = $start->modify(($skew >= 0 ? '+' : '-') . abs($skew) . ' seconds')->setTimezone($deviceZone);
        $queryEnd = $now->modify(($skew >= 0 ? '+' : '-') . abs($skew) . ' seconds')->modify('+1 minute')->setTimezone($deviceZone);
        $result = ['events' => 0, 'matched' => 0, 'unmatched' => 0, 'ambiguous' => 0, 'inserted' => 0, 'updated' => 0, 'unknown_person' => 0];
        $recordNumber = $pdo->prepare(
            'INSERT INTO hikvision_reported_numbers (device_key,branch_id,employee_no,person_type,matched_person_id,reported_at) '
            . 'VALUES (:device,:branch,:employee,:type,:person,:now) '
            . 'ON DUPLICATE KEY UPDATE reported_at=VALUES(reported_at),person_type=VALUES(person_type),matched_person_id=VALUES(matched_person_id)'
        );
        $queries = [
            'student' => $pdo->prepare('SELECT id FROM students WHERE student_id=:employee AND branch_id=:branch LIMIT 2'),
            'teacher' => $pdo->prepare('SELECT id FROM teachers WHERE employee_id=:employee AND branch_id=:branch LIMIT 2'),
            'staff' => $pdo->prepare('SELECT id FROM staff WHERE employee_id=:employee AND branch_id=:branch LIMIT 2'),
        ];
        // The terminal stores short numeric user numbers, while school records
        // use formatted IDs (STU-2026-078, TCH-111, ...). A link row maps one
        // terminal number onto one school record for this campus.
        $linkQuery = $pdo->prepare(
            'SELECT person_type,person_id FROM hikvision_person_links '
            . 'WHERE branch_id=:branch AND employee_no=:employee AND (device_key IS NULL OR device_key=:device) LIMIT 2'
        );
        $saves = [
            'student' => $pdo->prepare(
                "INSERT INTO attendances (student_id,date,status,remarks,marked_by,branch_id) VALUES (:person,:date,'present','Hikvision terminal',NULL,:branch) "
                . "ON DUPLICATE KEY UPDATE status=IF(status='absent','present',status),remarks=IF(remarks IS NULL OR remarks='',VALUES(remarks),remarks),updated_at=CURRENT_TIMESTAMP"
            ),
            'teacher' => $pdo->prepare(
                "INSERT INTO teacher_attendances (teacher_id,date,status,remarks,branch_id) VALUES (:person,:date,'present','Hikvision terminal',:branch) "
                . "ON DUPLICATE KEY UPDATE status=IF(status='absent','present',status),remarks=IF(remarks IS NULL OR remarks='',VALUES(remarks),remarks),updated_at=CURRENT_TIMESTAMP"
            ),
            'staff' => $pdo->prepare(
                "INSERT INTO staff_attendances (staff_id,date,status,remarks,branch_id) VALUES (:person,:date,'present','Hikvision terminal',:branch) "
                . "ON DUPLICATE KEY UPDATE status=IF(status='absent','present',status),remarks=IF(remarks IS NULL OR remarks='',VALUES(remarks),remarks),updated_at=CURRENT_TIMESTAMP"
            ),
        ];
        // One row per person, day and direction. A terminal can report the same
        // check-in several times while a face is held in front of the camera;
        // the first check-in and the first check-out that follows it are the
        // ones that count. A later check-in (someone coming back after leaving)
        // must not move the earlier check-in, and must not replace the
        // check-out either.
        $eventKey = static fn (string $type, int $personId, string $date, string $direction): string => hash('sha256', $deviceKey . '|' . $type . '|' . $personId . '|' . $date . '|' . $direction);
        $findEvent = $pdo->prepare('SELECT id FROM hikvision_attendance_events WHERE event_key=:key LIMIT 1');
        $insertEvent = $pdo->prepare(
            'INSERT IGNORE INTO hikvision_attendance_events (event_key,device_key,branch_id,person_type,person_id,date,direction,event_time,raw_status,created_at) '
            . 'VALUES (:key,:device,:branch,:type,:person,:date,:direction,:time,:raw,:now)'
        );
        $readRegister = [
            'teacher' => $pdo->prepare('SELECT status,check_in,check_out FROM teacher_attendances WHERE teacher_id=:person AND date=:date AND branch_id=:branch LIMIT 1'),
            'student' => $pdo->prepare('SELECT status,check_in,check_out FROM attendances WHERE student_id=:person AND date=:date AND branch_id=:branch LIMIT 1'),
            'staff' => $pdo->prepare('SELECT status,check_in,check_out FROM staff_attendances WHERE staff_id=:person AND date=:date AND branch_id=:branch LIMIT 1'),
        ];
        $setRegisterTime = [
            'teacher' => $pdo->prepare('UPDATE teacher_attendances SET check_in=:check_in,check_out=:check_out WHERE teacher_id=:person AND date=:date AND branch_id=:branch'),
            'student' => $pdo->prepare('UPDATE attendances SET check_in=:check_in,check_out=:check_out WHERE student_id=:person AND date=:date AND branch_id=:branch'),
            'staff' => $pdo->prepare('UPDATE staff_attendances SET check_in=:check_in,check_out=:check_out WHERE staff_id=:person AND date=:date AND branch_id=:branch'),
        ];
        $attendancePolicies = [
            'student' => TeacherAttendancePolicy::load($branchId),
            'teacher' => TeacherAttendancePolicy::load($branchId),
            'staff' => TeacherAttendancePolicy::load($branchId, 'staff'),
        ];
        $approvedLeave = [
            'teacher' => $pdo->prepare("SELECT 1 FROM leave_requests WHERE teacher_id=:person AND status='approved' AND start_date<=:start_date AND end_date>=:end_date LIMIT 1"),
            'staff' => $pdo->prepare("SELECT 1 FROM staff_leave_requests WHERE branch_id=:branch AND staff_id=:person AND status='approved' AND start_date<=:start_date AND end_date>=:end_date LIMIT 1"),
        ];
        $setCalculatedStatus = [
            'student' => $pdo->prepare("UPDATE attendances SET status=:status WHERE student_id=:person AND date=:date AND branch_id=:branch AND status IN ('absent','present','late')"),
            'teacher' => $pdo->prepare('UPDATE teacher_attendances SET status=:status WHERE teacher_id=:person AND date=:date AND branch_id=:branch'),
            'staff' => $pdo->prepare('UPDATE staff_attendances SET status=:status WHERE staff_id=:person AND date=:date AND branch_id=:branch'),
        ];

        $position = 0;
        $total = PHP_INT_MAX;
        $pageSize = 100;
        while ($position < $total) {
            $body = [
                'AcsEventCond' => [
                    'searchID' => bin2hex(random_bytes(12)),
                    'searchResultPosition' => $position,
                    'maxResults' => $pageSize,
                    'major' => 5,
                    'minor' => 0,
                    'startTime' => $queryStart->format('Y-m-d\TH:i:sP'),
                    'endTime' => $queryEnd->format('Y-m-d\TH:i:sP'),
                ],
            ];
            $response = self::postJson($baseUrl . '/ISAPI/AccessControl/AcsEvent?format=json', $username, $password, $body);
            $container = $response['AcsEvent'] ?? $response;
            $events = $container['InfoList'] ?? [];
            if (!is_array($events)) {
                throw new RuntimeException('Hikvision returned an invalid access event list.');
            }
            $total = max(0, (int) ($container['totalMatches'] ?? count($events)));
            if ($events === []) {
                break;
            }

            foreach ($events as $event) {
                if (!is_array($event)) {
                    continue;
                }
                $result['events']++;
                $employeeNo = trim((string) ($event['employeeNoString'] ?? $event['employeeNo'] ?? ''));
                $eventTime = trim((string) ($event['time'] ?? $event['dateTime'] ?? ''));
                if ($employeeNo === '' || $eventTime === '' || !self::isAttendanceEvent($event)) {
                    // An event with no employee number belongs to a person the
                    // terminal does not know (or a card that is not enrolled).
                    // It cannot be matched to a school record at all.
                    $result[$employeeNo === '' ? 'unknown_person' : 'unmatched']++;
                    continue;
                }
                try {
                    // Event times use the terminal clock. Move them to server time
                    // so the day matches the real day of the mark.
                    $eventDate = new DateTimeImmutable($eventTime);
                    if ($skew !== 0) {
                        $eventDate = $eventDate->modify(($skew >= 0 ? '-' : '+') . abs($skew) . ' seconds');
                    }
                    $eventDate = $eventDate->setTimezone($timezone);
                    $date = $eventDate->format('Y-m-d');
                } catch (\Throwable) {
                    $result['unmatched']++;
                    continue;
                }

                $matches = [];
                foreach ($queries as $type => $query) {
                    $query->execute(['employee' => $employeeNo, 'branch' => $branchId]);
                    foreach ($query->fetchAll() as $row) {
                        $matches[] = [$type, (int) $row['id']];
                    }
                }
                if ($matches === []) {
                    // No direct ID match: fall back to an explicit link row that
                    // binds this terminal number to one school record.
                    $linkQuery->execute(['branch' => $branchId, 'employee' => $employeeNo, 'device' => $deviceKey]);
                    foreach ($linkQuery->fetchAll() as $link) {
                        $matches[] = [(string) $link['person_type'], (int) $link['person_id']];
                    }
                }
                if (count($matches) !== 1) {
                    $result[count($matches) > 1 ? 'ambiguous' : 'unmatched']++;
                    $recordNumber->execute([
                        'device' => $deviceKey,
                        'branch' => $branchId,
                        'employee' => $employeeNo,
                        'type' => null,
                        'person' => null,
                        'now' => $now->format('Y-m-d H:i:s'),
                    ]);
                    continue;
                }

                [$type, $personId] = $matches[0];
                $recordNumber->execute([
                    'device' => $deviceKey,
                    'branch' => $branchId,
                    'employee' => $employeeNo,
                    'type' => $type,
                    'person' => $personId,
                    'now' => $now->format('Y-m-d H:i:s'),
                ]);
                $save = $saves[$type];
                $save->execute(['person' => $personId, 'date' => $date, 'branch' => $branchId]);
                $result['matched']++;
                if ($save->rowCount() === 1) {
                    $result['inserted']++;
                } elseif ($save->rowCount() === 2) {
                    $result['updated']++;
                }

                // The register row now exists; stamp the check-in / check-out
                // time the terminal attached to the event.
                $direction = self::attendanceDirection($event);
                if ($direction === null) {
                    continue;
                }
                $key = $eventKey($type, $personId, $date, $direction);
                $findEvent->execute(['key' => $key]);
                if ($findEvent->fetchColumn() !== false) {
                    continue;
                }
                $insertEvent->execute([
                    'key' => $key,
                    'device' => $deviceKey,
                    'branch' => $branchId,
                    'type' => $type,
                    'person' => $personId,
                    'date' => $date,
                    'direction' => $direction,
                    'time' => $eventDate->format('Y-m-d H:i:s'),
                    'raw' => mb_substr(trim((string) ($event['attendanceStatus'] ?? '')), 0, 32),
                    'now' => $now->format('Y-m-d H:i:s'),
                ]);
                if ($insertEvent->rowCount() !== 1) {
                    continue;
                }
                $read = $readRegister[$type];
                $read->execute(['person' => $personId, 'date' => $date, 'branch' => $branchId]);
                $row = $read->fetch() ?: ['check_in' => null, 'check_out' => null];
                $time = $eventDate->format('H:i:s');
                $next = self::mergeRegisterTimes($direction, $time, $row['check_in'] ?? null, $row['check_out'] ?? null);
                if ($next === null) {
                    continue;
                }
                $setRegisterTime[$type]->execute([
                    'check_in' => $next['check_in'],
                    'check_out' => $next['check_out'],
                    'person' => $personId,
                    'date' => $date,
                    'branch' => $branchId,
                ]);
                if (isset($attendancePolicies[$type])) {
                    $leaveParameters = ['person' => $personId, 'start_date' => $date, 'end_date' => $date];
                    if ($type === 'staff') $leaveParameters['branch'] = $branchId;
                    if ($type === 'student') {
                        $status = self::studentLateStatus(
                            $attendancePolicies['student'],
                            $next['check_in'],
                            (string) ($row['status'] ?? 'present')
                        );
                    } else {
                        $approvedLeave[$type]->execute($leaveParameters);
                        $status = TeacherAttendancePolicy::status(
                            $attendancePolicies[$type],
                            $next['check_in'],
                            $next['check_out'],
                            $approvedLeave[$type]->fetchColumn() !== false,
                            (string) ($row['status'] ?? 'present')
                        );
                    }
                    $setCalculatedStatus[$type]->execute([
                        'status' => $status,
                        'person' => $personId,
                        'date' => $date,
                        'branch' => $branchId,
                    ]);
                }
            }
            $position += count($events);
            if (count($events) < $pageSize) {
                break;
            }
        }

        $saveState = $pdo->prepare(
            'INSERT INTO hikvision_sync_state (device_key,branch_id,last_polled_at) VALUES (:device,:branch,:polled) '
            . 'ON DUPLICATE KEY UPDATE last_polled_at=VALUES(last_polled_at),updated_at=CURRENT_TIMESTAMP'
        );
        // A catch-up pass must not move the poll watermark backwards: the next
        // cron tick should still continue from where normal polling left off.
        $polledAt = $now->format('Y-m-d H:i:s');
        if (is_string($since) && trim($since) !== '' && is_string($lastPolled) && $lastPolled > $polledAt) {
            $polledAt = $lastPolled;
        }
        $saveState->execute(['device' => $deviceKey, 'branch' => $branchId, 'polled' => $polledAt]);

        return $result;
    }

    /**
     * Fold one terminal event into the day's check-in / check-out pair.
     *
     * The first check-in is kept. The first check-out that comes after that
     * check-in is kept too; a later check-in (someone returning after they
     * already left) is ignored so the two times can never cross. A check-out
     * without any check-in yet is only kept when nothing else is stored, so a
     * missing morning scan does not block the real check-out.
     *
     * @return array{check_in: string|null, check_out: string|null}|null
     *         Null when the event changes nothing.
     */
    private static function mergeRegisterTimes(string $direction, string $time, ?string $checkIn, ?string $checkOut): ?array
    {
        if ($direction === 'check_in') {
            if ($checkIn !== null && $checkIn !== '') {
                return null;
            }
            return ['check_in' => $time, 'check_out' => $checkOut];
        }
        if ($checkOut !== null && $checkOut !== '') {
            return null;
        }
        if ($checkIn !== null && $checkIn !== '' && $time < $checkIn) {
            return null;
        }
        return ['check_in' => $checkIn, 'check_out' => $time];
    }

    /** Mark device-recorded student check-ins Late after the configured start plus grace period. */
    private static function studentLateStatus(array $rules, ?string $checkIn, string $fallback): string
    {
        $in = self::timeSeconds($checkIn ?? '');
        $start = self::timeSeconds((string) ($rules['teacher_attendance_start'] ?? '09:00')) ?? 32400;
        $grace = max(0, min(180, (int) ($rules['teacher_attendance_grace'] ?? 10)));
        if ($in === null) return $fallback;
        return $in > $start + ($grace * 60) ? 'late' : 'present';
    }

    private static function timeSeconds(string $time): ?int
    {
        if (!preg_match('/^([01]?[0-9]|2[0-3]):([0-5][0-9])(?::([0-5][0-9]))?$/', trim($time), $parts)) return null;
        return (int) $parts[1] * 3600 + (int) $parts[2] * 60 + (int) ($parts[3] ?? 0);
    }

    /** @param array<string, mixed> $event */
    private static function isAttendanceEvent(array $event): bool
    {
        $status = strtolower(trim((string) ($event['attendanceStatus'] ?? '')));
        if ($status !== '') {
            return true;
        }
        // On the DS-K1T642EFW firmware (V3.7.20) an event that carries an
        // employee number but no attendanceStatus is still a successful
        // identification by a recognised person, so it counts as attendance.
        if (isset($event['employeeNoString']) && trim((string) $event['employeeNoString']) !== '') {
            return true;
        }
        // Access-control search results vary by firmware. Successful attendance
        // records commonly expose statusValue=1 even when attendanceStatus is blank.
        return isset($event['statusValue']) && (string) $event['statusValue'] === '1';
    }

    /**
     * Which register time the event belongs to, if the terminal said so.
     *
     * The DS-K1T642EFW reports attendanceStatus "checkIn" / "checkOut"
     * (and a label of "Check In" / "Check Out") on the events it marks as
     * attendance. Some firmware uses checkin / checkout or the minor codes
     * 75 / 76 instead. Events without any of these are a plain identification
     * and only keep the person's status as present.
     *
     * @param array<string, mixed> $event
     */
    private static function attendanceDirection(array $event): ?string
    {
        $raw = strtolower(trim((string) ($event['attendanceStatus'] ?? '')));
        $raw = str_replace([' ', '_', '-'], '', $raw);
        $label = strtolower(trim((string) ($event['label'] ?? '')));
        $label = str_replace([' ', '_', '-'], '', $label);
        foreach ([$raw, $label] as $value) {
            if ($value === '') {
                continue;
            }
            if (str_starts_with($value, 'checkin') || $value === 'in') {
                return 'check_in';
            }
            if (str_starts_with($value, 'checkout') || $value === 'out') {
                return 'check_out';
            }
        }
        $minor = (int) ($event['minor'] ?? 0);
        if ($minor === 75) {
            return 'check_in';
        }
        if ($minor === 76) {
            return 'check_out';
        }
        return null;
    }

    /** @param array<string, mixed> $body @return array<string, mixed> */
    private static function postJson(string $url, string $username, string $password, array $body): array
    {
        $curl = curl_init($url);
        if ($curl === false) {
            throw new RuntimeException('Could not initialize the Hikvision connection.');
        }
        curl_setopt_array($curl, [
            CURLOPT_POST => true,
            CURLOPT_POSTFIELDS => json_encode($body, JSON_THROW_ON_ERROR),
            CURLOPT_HTTPHEADER => ['Content-Type: application/json', 'Accept: application/json'],
            CURLOPT_RETURNTRANSFER => true,
            CURLOPT_CONNECTTIMEOUT => 12,
            CURLOPT_TIMEOUT => 25,
            CURLOPT_HTTPAUTH => CURLAUTH_DIGEST,
            CURLOPT_USERPWD => $username . ':' . $password,
            CURLOPT_SSL_VERIFYPEER => Env::bool('HIKVISION_ISAPI_VERIFY_TLS', true),
            CURLOPT_SSL_VERIFYHOST => Env::bool('HIKVISION_ISAPI_VERIFY_TLS', true) ? 2 : 0,
        ]);
        $raw = curl_exec($curl);
        $status = (int) curl_getinfo($curl, CURLINFO_RESPONSE_CODE);
        $error = curl_error($curl);
        if (!is_string($raw)) {
            throw new RuntimeException('Hikvision connection failed: ' . ($error !== '' ? $error : 'unknown cURL error'));
        }
        if ($status < 200 || $status >= 300) {
            throw new RuntimeException('Hikvision ISAPI returned HTTP ' . $status . '. Verify the terminal IP, account, and ISAPI permission.');
        }
        $decoded = json_decode($raw, true);
        if (!is_array($decoded)) {
            throw new RuntimeException('Hikvision returned a non-JSON response. Confirm that this terminal firmware supports ISAPI JSON.');
        }
        return $decoded;
    }
}
