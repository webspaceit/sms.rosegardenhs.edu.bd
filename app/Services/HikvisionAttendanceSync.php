<?php
declare(strict_types=1);

namespace App\Services;

use App\Core\Database;
use App\Core\Env;
use App\Core\TeacherAttendancePolicy;
use DateTimeImmutable;
use DateTimeZone;
use RuntimeException;

/**
 * Pulls attendance-marked access events from a Hikvision MinMoe terminal and
 * writes them into the student, teacher and staff attendance registers.
 *
 * The same processing pipeline serves two setups:
 *   - "direct": the app itself can reach the terminal (same LAN or a VPN).
 *   - "agent":  the app runs on a PC inside the school network, reads the
 *               terminal, and posts the events to the production server.
 */
final class HikvisionAttendanceSync
{
    /**
     * Poll the terminal and save the result. Settings come from the dashboard
     * first and fall back to .env (see HikvisionSettings).
     *
     * @param string|null $since  Optional catch-up start (Y-m-d H:i:s, app timezone).
     * @return array{events:int,matched:int,unmatched:int,ambiguous:int,inserted:int,updated:int,unknown_person:int}
     */
    public static function run(?string $since = null): array
    {
        $connection = HikvisionSettings::connection();
        if (!$connection['configured']) {
            throw new RuntimeException('Set the terminal address, account and password in the Attendance Terminal setup, or in .env.');
        }
        if (!str_starts_with($connection['base_url'], 'http://') && !str_starts_with($connection['base_url'], 'https://')) {
            throw new RuntimeException('The terminal address must start with http:// or https://.');
        }
        if (!extension_loaded('curl')) {
            throw new RuntimeException('PHP cURL is required for the Hikvision ISAPI connection.');
        }

        $timezone = new DateTimeZone(date_default_timezone_get());
        $now = new DateTimeImmutable('now', $timezone);
        $branchId = $connection['branch_id'];
        $deviceKey = $connection['device_key'];

        $pdo = Database::connection();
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

        $rawEvents = self::fetchEvents($connection, $queryStart, $queryEnd, $skew, $timezone);

        $result = self::process($rawEvents, $deviceKey, $branchId, $now, $lastPolled, $since);
        self::savePollWatermark($deviceKey, $branchId, $result['polled_at']);
        unset($result['polled_at']);
        return $result;
    }

    /**
     * Read every attendance-marked access event from the terminal in the window.
     *
     * @return list<array<string, mixed>>  events with an extra "local_time" key (Y-m-d H:i:s, app timezone)
     */
    public static function fetchEvents(array $connection, DateTimeImmutable $queryStart, DateTimeImmutable $queryEnd, int $skew = 0, ?DateTimeZone $timezone = null): array
    {
        $timezone = $timezone ?? new DateTimeZone(date_default_timezone_get());
        $events = [];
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
            $response = self::postJson(
                $connection['base_url'] . '/ISAPI/AccessControl/AcsEvent?format=json',
                $connection['username'],
                $connection['password'],
                $body,
                (bool) ($connection['verify_tls'] ?? true)
            );
            $container = $response['AcsEvent'] ?? $response;
            $list = $container['InfoList'] ?? [];
            if (!is_array($list)) {
                throw new RuntimeException('Hikvision returned an invalid access event list.');
            }
            $total = max(0, (int) ($container['totalMatches'] ?? count($list)));
            if ($list === []) {
                break;
            }
            foreach ($list as $event) {
                if (!is_array($event)) {
                    continue;
                }
                if (!self::isAttendanceEvent($event)) {
                    continue;
                }
                $localTime = null;
                $rawTime = trim((string) ($event['time'] ?? $event['dateTime'] ?? ''));
                if ($rawTime !== '') {
                    try {
                        // Event times use the terminal clock. Move them to server
                        // time so the day matches the real day of the mark.
                        $eventDate = new DateTimeImmutable($rawTime);
                        if ($skew !== 0) {
                            $eventDate = $eventDate->modify(($skew >= 0 ? '-' : '+') . abs($skew) . ' seconds');
                        }
                        $localTime = $eventDate->setTimezone($timezone)->format('Y-m-d H:i:s');
                    } catch (\Throwable) {
                        $localTime = null;
                    }
                }
                // Only the fields the server needs cross the wire. A raw event
                // from the device carries no image, but keep the payload tight.
                $events[] = [
                    'employeeNo' => trim((string) ($event['employeeNoString'] ?? $event['employeeNo'] ?? '')),
                    'name' => mb_substr(trim((string) ($event['name'] ?? '')), 0, 120),
                    'local_time' => $localTime,
                    'direction' => self::attendanceDirection($event),
                    'raw_status' => mb_substr(trim((string) ($event['attendanceStatus'] ?? '')), 0, 32),
                ];
            }
            $received = count($list);
            $position += $received;
            // Some firmware caps the page below maxResults (for example 30
            // events). Keep reading with the page offset until totalMatches
            // is reached, not until a full requested page comes back.
            if ($received === 0) {
                break;
            }
        }
        return $events;
    }

    /**
     * Write fetched events into the registers.
     *
     * @param list<array<string, mixed>> $events  each with employeeNo, local_time (Y-m-d H:i:s), direction (check_in|check_out|null), raw_status
     * @param string|null $lastPolled  previous watermark (so a catch-up pass never moves it backwards)
     * @param string|null $since       when this was a catch-up pass
     * @return array{events:int,matched:int,unmatched:int,ambiguous:int,inserted:int,updated:int,unknown_person:int,polled_at:string}
     */
    public static function process(array $events, string $deviceKey, int $branchId, DateTimeImmutable $now, ?string $lastPolled = null, ?string $since = null): array
    {
        $timezone = $now->getTimezone();
        $pdo = Database::connection();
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

        foreach ($events as $event) {
            $result['events']++;
            $employeeNo = trim((string) ($event['employeeNo'] ?? ''));
            $localTime = trim((string) ($event['local_time'] ?? ''));
            if ($employeeNo === '' || $localTime === '') {
                // An event with no employee number belongs to a person the
                // terminal does not know (or a card that is not enrolled).
                // It cannot be matched to a school record at all.
                $result[$employeeNo === '' ? 'unknown_person' : 'unmatched']++;
                continue;
            }
            try {
                $eventDate = new DateTimeImmutable($localTime, $timezone);
            } catch (\Throwable) {
                $result['unmatched']++;
                continue;
            }
            $date = $eventDate->format('Y-m-d');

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
            $direction = (string) ($event['direction'] ?? '');
            if ($direction !== 'check_in' && $direction !== 'check_out') {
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
                'raw' => mb_substr(trim((string) ($event['raw_status'] ?? '')), 0, 32),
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

        // A catch-up pass must not move the poll watermark backwards: the next
        // cron tick should still continue from where normal polling left off.
        $polledAt = $now->format('Y-m-d H:i:s');
        if (is_string($since) && trim($since) !== '' && is_string($lastPolled) && $lastPolled > $polledAt) {
            $polledAt = $lastPolled;
        }
        $result['polled_at'] = $polledAt;
        return $result;
    }

    /** Save the poll watermark so the next poll continues from here. */
    public static function savePollWatermark(string $deviceKey, int $branchId, string $polledAt): void
    {
        $saveState = Database::connection()->prepare(
            'INSERT INTO hikvision_sync_state (device_key,branch_id,last_polled_at) VALUES (:device,:branch,:polled) '
            . 'ON DUPLICATE KEY UPDATE last_polled_at=VALUES(last_polled_at),updated_at=CURRENT_TIMESTAMP'
        );
        $saveState->execute(['device' => $deviceKey, 'branch' => $branchId, 'polled' => $polledAt]);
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
    private static function postJson(string $url, string $username, string $password, array $body, bool $verifyTls = true): array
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
            // The terminal is on the local network. Ignore HTTP_PROXY from the
            // shell or web server so the request goes straight to the device.
            CURLOPT_PROXY => '',
            CURLOPT_HTTPAUTH => CURLAUTH_DIGEST,
            CURLOPT_USERPWD => $username . ':' . $password,
            CURLOPT_SSL_VERIFYPEER => $verifyTls,
            CURLOPT_SSL_VERIFYHOST => $verifyTls ? 2 : 0,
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
