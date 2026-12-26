<?php
declare(strict_types=1);

define('BASE_PATH', dirname(__DIR__));
require BASE_PATH . '/app/Core/Env.php';
require BASE_PATH . '/app/Core/Url.php';
require BASE_PATH . '/app/Core/Request.php';
\App\Core\Env::load(BASE_PATH . '/.env');

foreach ([
    ['/wsit-school-management-system/public/index.php', '/wsit-school-management-system/', '/'],
    ['/wsit-school-management-system/public/index.php', '/wsit-school-management-system/public/', '/'],
    ['/wsit-school-management-system/public/index.php', '/wsit-school-management-system/public/students', '/students'],
    ['/wsit-school-management-system/public/index.php', '/wsit-school-management-system/students', '/students'],
] as [$script, $uri, $expected]) {
    $_SERVER['SCRIPT_NAME'] = $script;
    $_SERVER['REQUEST_URI'] = $uri;
    $actual = (new \App\Core\Request())->path();
    if ($actual !== $expected) throw new RuntimeException("Expected $expected, got $actual for $uri");
}
echo "Root route checks passed.\n";
