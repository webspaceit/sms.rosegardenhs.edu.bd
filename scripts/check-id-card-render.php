<?php
// Exercise card views with sample records without a database.
define('BASE_PATH', dirname(__DIR__));
spl_autoload_register(static function (string $class): void {
    if (!str_starts_with($class, 'App\\')) return;
    $file = BASE_PATH . '/app/' . str_replace('\\', '/', substr($class, 4)) . '.php';
    if (is_file($file)) require $file;
});
set_error_handler(static function (int $severity, string $message, string $file, int $line): bool {
    if (!(error_reporting() & $severity)) return false;
    throw new ErrorException($message, 0, $severity, $file, $line);
});
$_SESSION['user'] = ['role' => 'superadmin'];
$schoolSettings = ['school_name' => 'Sample School', 'id_card_custom_background' => 'sample.jpg'];
$students = [['id' => 1, 'name' => 'Sample Staff', 'student_id' => 'STF-001', 'designation' => 'Assistant', 'qualification' => 'BSc']];
$classes = $sections = $peopleOptions = $years = [];
$classId = $sectionId = $personId = $yearId = 0;
$shift = '';
$campusName = 'Main Campus';
$canSaveTemplate = true;
$hasCustomTemplate = true;
$customLayout = App\Core\IdCardDesign::customLayout(null);
$templates = App\Core\IdCardDesign::templates();
foreach (['staff', 'teacher', 'student'] as $cardType) {
    foreach (array_keys($templates) as $template) {
        ob_start();
        try {
            require BASE_PATH . '/resources/views/results/id-cards.php';
            ob_end_clean();
        } catch (Throwable $error) {
            ob_end_clean();
            fwrite(STDERR, "$cardType template $template: $error\n");
            exit(1);
        }
    }
}
echo "All sample ID card templates rendered.\n";
