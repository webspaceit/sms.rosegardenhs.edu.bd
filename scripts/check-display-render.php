<?php
// Render Display Preferences with sample settings without connecting to a database.
define('BASE_PATH', dirname(__DIR__));
spl_autoload_register(static function (string $class): void {
    if (str_starts_with($class, 'App\\')) {
        $file = BASE_PATH . '/app/' . str_replace('\\', '/', substr($class, 4)) . '.php';
        if (is_file($file)) require $file;
    }
});
set_error_handler(static function (int $severity, string $message, string $file, int $line): bool {
    if (!(error_reporting() & $severity)) return false;
    throw new ErrorException($message, 0, $severity, $file, $line);
});
$all = App\Controllers\SchoolSettingController::groups();
$front = $back = [];
$isBack = false;
foreach ($all['id_cards']['fields'] as $key => $field) {
    if ($key === 'id_card_front_section' || $key === 'id_card_back_section') {
        $isBack = $key === 'id_card_back_section';
        continue;
    }
    if ($isBack) $back[$key] = $field;
    else $front[$key] = $field;
}
$groups = [
    'display' => $all['display'],
    'id_cards_front' => array_replace($all['id_cards'], ['title' => 'Front of ID card', 'fields' => $front]),
    'id_cards_back' => array_replace($all['id_cards'], ['title' => 'Back of ID card', 'fields' => $back]),
];
$values = [];
$paletteTemplate = 1;
$formAction = '/settings/display';
$wideLayout = true;
ob_start();
try {
    require BASE_PATH . '/resources/views/settings/school.php';
    $length = strlen((string) ob_get_clean());
    echo "Display preferences rendered ($length bytes).\n";
} catch (Throwable $error) {
    ob_end_clean();
    fwrite(STDERR, (string) $error . "\n");
    exit(1);
}
