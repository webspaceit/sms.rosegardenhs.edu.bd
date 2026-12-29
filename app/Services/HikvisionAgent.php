<?php
declare(strict_types=1);

namespace App\Services;

use App\Core\Database;
use App\Core\Env;
use DateTimeImmutable;
use DateTimeZone;

/**
 * Server side of the school-PC sync agent.
 *
 * When the production app cannot reach the school network directly, a small
 * agent runs on a PC in the school, reads the terminal and POSTs the events
 * here. This class verifies the agent's key and hands the events to the same
 * processor the direct sync uses, so the result is identical either way.
 */
final class HikvisionAgent
{
    /** Pull a random hex token out of the .env key HIKVISION_AGENT_KEY. */
    public static function configuredKey(): string
    {
        return trim((string) Env::get('HIKVISION_AGENT_KEY', ''));
    }

    public static function isConfigured(): bool
    {
        return self::configuredKey() !== '';
    }

    public static function keyMatches(string $provided): bool
    {
        $expected = self::configuredKey();
        return $expected !== '' && $provided !== '' && hash_equals($expected, $provided);
    }

    /**
     * @param list<array<string, mixed>> $events
     * @return array{events:int,matched:int,unmatched:int,ambiguous:int,inserted:int,updated:int,unknown_person:int}
     */
    public static function ingest(array $events, string $deviceKey, int $branchId): array
    {
        $now = new DateTimeImmutable('now', new DateTimeZone(date_default_timezone_get()));
        $pdo = Database::connection();
        $state = $pdo->prepare('SELECT last_polled_at FROM hikvision_sync_state WHERE device_key=:device AND branch_id=:branch LIMIT 1');
        $state->execute(['device' => $deviceKey, 'branch' => $branchId]);
        $lastPolled = $state->fetchColumn();
        $lastPolled = is_string($lastPolled) && $lastPolled !== '' ? $lastPolled : null;

        $result = HikvisionAttendanceSync::process($events, $deviceKey, $branchId, $now, $lastPolled, null);
        HikvisionAttendanceSync::savePollWatermark($deviceKey, $branchId, $result['polled_at']);
        unset($result['polled_at']);
        return $result;
    }

    /** The most recent event time the terminal reported (app timezone), if any. */
    public static function latestEventTime(string $deviceKey, int $branchId): ?string
    {
        try {
            $statement = Database::connection()->prepare(
                'SELECT MAX(event_time) FROM hikvision_attendance_events WHERE device_key=:device AND branch_id=:branch'
            );
            $statement->execute(['device' => $deviceKey, 'branch' => $branchId]);
            $value = $statement->fetchColumn();
            return is_string($value) && $value !== '' ? $value : null;
        } catch (\Throwable) {
            return null;
        }
    }
}
