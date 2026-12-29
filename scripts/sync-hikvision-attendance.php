<?php
declare(strict_types=1);

/**
 * Pull attendance events from a Hikvision MinMoe terminal and write them to
 * the student, teacher, and staff attendance registers.
 *
 * The terminal connection comes from the Attendance Terminal dashboard setup,
 * or from HIKVISION_* in .env. Schedule this with cron (server) or Task
 * Scheduler (school PC) every minute. Device employee numbers must match
 * student_id or employee_id, or a link created on the Attendance Terminal page.
 *
 * Usage:
 *   php scripts/sync-hikvision-attendance.php                 normal poll
 *   php scripts/sync-hikvision-attendance.php --since="2026-12-28 00:00:00"
 *                                                             backfill from a moment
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

Env::load(BASE_PATH . '/.env');
date_default_timezone_set((string) Env::get('APP_TIMEZONE', 'Asia/Dhaka'));

try {
    $since = null;
    foreach (array_slice($argv ?? [], 1) as $argument) {
        if (str_starts_with($argument, '--since=')) {
            $since = substr($argument, strlen('--since='));
        }
    }
    $result = HikvisionAttendanceSync::run($since);
    printf(
        "Hikvision sync complete: %d events, %d matched, %d inserted, %d updated, %d unmatched, %d ambiguous, %d unknown person.\n",
        $result['events'],
        $result['matched'],
        $result['inserted'],
        $result['updated'],
        $result['unmatched'],
        $result['ambiguous'],
        $result['unknown_person'],
    );
} catch (Throwable $error) {
    fwrite(STDERR, 'Hikvision sync failed: ' . $error->getMessage() . PHP_EOL);
    exit(1);
}
