<?php
declare(strict_types=1);

$root = __DIR__;

spl_autoload_register(function (string $class) use ($root): void {
    if (class_exists($class, false)) {
        return;
    }
    $file = $root . '/' . str_replace('\\', '/', $class) . '.php';
    if (file_exists($file)) {
        require_once $file;
    }
});

require_once $root . '/core/utils.php';

$dotenv = new \core\DotEnv($root . '/.env');
$dotenv->load();

$config = require $root . '/config.php';

if (!isset(\core\Application::$app)) {
    new \core\Application($root, $config);
}
