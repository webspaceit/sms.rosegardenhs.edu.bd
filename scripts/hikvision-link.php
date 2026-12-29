<?php
declare(strict_types=1);

/**
 * Link a Hikvision terminal employee number to a school record.
 *
 * The terminal keeps short numeric user numbers ("1", "42"), while school
 * records use formatted IDs (STU-2026-078, TCH-111, STF-001). This command
 * stores that association in the database so the sync can resolve the swipe
 * to the right person.
 *
 * Usage:
 *   php scripts/hikvision-link.php list
 *   php scripts/hikvision-link.php add <employeeNo> <student|teacher|staff> <schoolRecordId> [branchId]
 *   php scripts/hikvision-link.php remove <employeeNo> [branchId]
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
use App\Core\Database;

Env::load(BASE_PATH . '/.env');
date_default_timezone_set((string) Env::get('APP_TIMEZONE', 'Asia/Dhaka'));

$command = $argv[1] ?? 'list';
$branchId = (int) (\App\Services\HikvisionSettings::connection()['branch_id'] ?? 0);
if ($branchId <= 0) {
    $branchId = 1;
}

try {
    $pdo = Database::connection();

    if ($command === 'list') {
        $rows = $pdo->query(
            'SELECT l.employee_no,l.person_type,l.person_id,l.branch_id,'
            . 'CASE l.person_type '
            . "WHEN 'student' THEN (SELECT name FROM students WHERE id=l.person_id) "
            . "WHEN 'teacher' THEN (SELECT name FROM teachers WHERE id=l.person_id) "
            . "ELSE (SELECT name FROM staff WHERE id=l.person_id) END AS person_name,"
            . "CASE l.person_type "
            . "WHEN 'student' THEN (SELECT student_id FROM students WHERE id=l.person_id) "
            . "WHEN 'teacher' THEN (SELECT employee_id FROM teachers WHERE id=l.person_id) "
            . "ELSE (SELECT employee_id FROM staff WHERE id=l.person_id) END AS school_id "
            . 'FROM hikvision_person_links l ORDER BY l.person_type,l.employee_no'
        )->fetchAll(PDO::FETCH_ASSOC);
        if ($rows === []) {
            echo "No links. Terminal numbers are matched to school records by exact ID, or add one:\n";
            echo "  php scripts/hikvision-link.php add 1 teacher TCH-111\n";
            exit(0);
        }
        printf("%-12s %-9s %-16s %s\n", 'TERMINAL', 'TYPE', 'SCHOOL ID', 'NAME');
        foreach ($rows as $row) {
            printf("%-12s %-9s %-16s %s\n", $row['employee_no'], $row['person_type'], $row['school_id'], (string) $row['person_name']);
        }
        exit(0);
    }

    if ($command === 'add') {
        $employeeNo = trim((string) ($argv[2] ?? ''));
        $type = trim((string) ($argv[3] ?? ''));
        $schoolId = trim((string) ($argv[4] ?? ''));
        if ($employeeNo === '' || $type === '' || $schoolId === '') {
            fwrite(STDERR, "Usage: php scripts/hikvision-link.php add <employeeNo> <student|teacher|staff> <schoolRecordId> [branchId]\n");
            exit(1);
        }
        if (!in_array($type, ['student', 'teacher', 'staff'], true)) {
            fwrite(STDERR, "Type must be student, teacher, or staff.\n");
            exit(1);
        }
        if (isset($argv[5])) {
            $branchId = (int) $argv[5];
        }

        $table = $type === 'student' ? 'students' : ($type === 'teacher' ? 'teachers' : 'staff');
        $column = $type === 'student' ? 'student_id' : 'employee_id';
        $find = $pdo->prepare("SELECT id,name FROM {$table} WHERE {$column}=:id AND branch_id=:branch LIMIT 1");
        $find->execute(['id' => $schoolId, 'branch' => $branchId]);
        $person = $find->fetch(PDO::FETCH_ASSOC);
        if ($person === false) {
            fwrite(STDERR, "No {$type} with {$column} '{$schoolId}' in branch {$branchId}.\n");
            exit(1);
        }

        $save = $pdo->prepare(
            'INSERT INTO hikvision_person_links (branch_id,employee_no,person_type,person_id) VALUES (:branch,:employee,:type,:person) '
            . 'ON DUPLICATE KEY UPDATE person_type=VALUES(person_type),person_id=VALUES(person_id)'
        );
        $save->execute(['branch' => $branchId, 'employee' => $employeeNo, 'type' => $type, 'person' => (int) $person['id']]);
        echo "Linked terminal number '{$employeeNo}' to {$type} {$schoolId} ({$person['name']}).\n";
        exit(0);
    }

    if ($command === 'remove') {
        $employeeNo = trim((string) ($argv[2] ?? ''));
        if ($employeeNo === '') {
            fwrite(STDERR, "Usage: php scripts/hikvision-link.php remove <employeeNo> [branchId]\n");
            exit(1);
        }
        if (isset($argv[3])) {
            $branchId = (int) $argv[3];
        }
        $delete = $pdo->prepare('DELETE FROM hikvision_person_links WHERE branch_id=:branch AND employee_no=:employee');
        $delete->execute(['branch' => $branchId, 'employee' => $employeeNo]);
        echo "Removed link for terminal number '{$employeeNo}'." . PHP_EOL;
        exit(0);
    }

    fwrite(STDERR, "Unknown command '{$command}'. Use list, add, or remove.\n");
    exit(1);
} catch (Throwable $error) {
    fwrite(STDERR, 'Hikvision link failed: ' . $error->getMessage() . PHP_EOL);
    exit(1);
}
