<?php

require __DIR__ . '/../bootstrap-cli.php';

$key = $argv[1] ?? '';
$value = $argv[2] ?? '';

if ($key === '' || $value === '') {
    exit("usage: php cli/set-ad-setting.php <key> <value>\n");
}

$pdo = \core\Application::$app->db->pdo;
$stmt = $pdo->prepare('UPDATE site_settings SET setting_value = ? WHERE setting_key = ?');
$stmt->execute([$value, $key]);

echo $stmt->rowCount() . " row(s) updated: $key = $value\n";
