<?php
declare(strict_types=1);

// Preview with php scripts/remove-id-hyphens.php
// Apply after backing up the database with php scripts/remove-id-hyphens.php --apply
if (PHP_SAPI !== 'cli') {
    http_response_code(404);
    exit;
}

define('BASE_PATH', dirname(__DIR__));
spl_autoload_register(static function (string $class): void {
    if (!str_starts_with($class, 'App\\')) return;
    $file = BASE_PATH . '/app/' . str_replace('\\', '/', substr($class, 4)) . '.php';
    if (is_file($file)) require $file;
});

try {
    $db = \App\Core\Database::connection();
    $apply = in_array('--apply', $argv, true);
    $columns = ['students' => 'student_id', 'teachers' => 'employee_id', 'staff' => 'employee_id'];
    $changes = [];
    foreach ($columns as $table => $column) {
        $seen = [];
        $changes[$table] = [];
        foreach ($db->query("SELECT id, `$column` AS identifier FROM `$table`")->fetchAll(PDO::FETCH_ASSOC) as $row) {
            $old = (string) $row['identifier'];
            $new = str_replace('-', '', $old);
            $key = mb_strtolower($new, 'UTF-8');
            if ($new === '' || isset($seen[$key])) {
                throw new RuntimeException("Empty or duplicate normalized ID in $table. Resolve it before applying.");
            }
            $seen[$key] = true;
            if ($old !== $new) $changes[$table][] = ['id' => (int) $row['id'], 'old' => $old, 'new' => $new];
        }
        echo $table . ': ' . count($changes[$table]) . " IDs to update.\n";
    }
    if (!$apply) {
        echo "Preview only. Use --apply to update the database.\n";
        exit(0);
    }
    $directory = BASE_PATH . '/storage/backups';
    if (!is_dir($directory) && !mkdir($directory, 0700, true) && !is_dir($directory)) {
        throw new RuntimeException('Cannot create backup directory.');
    }
    $backup = $directory . '/id-hyphens-' . date('Ymd-His') . '-' . bin2hex(random_bytes(4)) . '.json';
    if (file_put_contents($backup, json_encode($changes, JSON_PRETTY_PRINT | JSON_THROW_ON_ERROR), LOCK_EX) === false) {
        throw new RuntimeException('Cannot save ID mapping backup.');
    }
    $db->beginTransaction();
    foreach ($columns as $table => $column) {
        $update = $db->prepare("UPDATE `$table` SET `$column` = :new WHERE id = :id AND `$column` = :old");
        foreach ($changes[$table] as $change) {
            $update->execute($change);
            if ($update->rowCount() !== 1) throw new RuntimeException("A record changed in $table. Retry the preview.");
        }
    }
    $db->commit();
    echo "Updated IDs. Original ID mapping saved to $backup\n";
} catch (Throwable $error) {
    if (isset($db) && $db->inTransaction()) $db->rollBack();
    fwrite(STDERR, $error->getMessage() . "\n");
    exit(1);
}
