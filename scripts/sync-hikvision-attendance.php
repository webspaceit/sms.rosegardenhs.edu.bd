<?php
declare(strict_types=1);

/**
 * Pull attendance events from a Hikvision MinMoe terminal and write them to
 * the student, teacher, and staff attendance registers.
 *
 * Configure HIKVISION_ISAPI_* in .env, then schedule this with cron every
 * minute. Device employee numbers must match student_id or employee_id.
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
    $result = HikvisionAttendanceSync::run();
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
