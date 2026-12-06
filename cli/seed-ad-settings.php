<?php

require __DIR__ . '/../bootstrap-cli.php';

$pdo = \core\Application::$app->db->pdo;

$settings = [
    'ads_enabled' => ['advertising', '1'],
    'ads_label_text' => ['advertising', 'Advertisement'],
    'ad_slot_leaderboard' => ['advertising', '1'],
    'ad_slot_billboard' => ['advertising', '1'],
    'ad_slot_mpu' => ['advertising', '1'],
    'ad_slot_in-article' => ['advertising', '1'],
    'ad_slot_half-page' => ['advertising', '1'],
    'ad_hweb_url' => ['advertising', 'https://hwebtechnologies.com/'],
    'ad_hweb_phone' => ['advertising', '+2348139097039'],
    'ad_type_leaderboard' => ['advertising', 'image'],
    'ad_type_billboard' => ['advertising', 'image'],
    'ad_type_mpu' => ['advertising', 'image'],
    'ad_type_in-article' => ['advertising', 'image'],
    'ad_type_half-page' => ['advertising', 'image'],
];

$find = $pdo->prepare('SELECT id FROM site_settings WHERE setting_key = ? LIMIT 1');
$insert = $pdo->prepare('INSERT INTO site_settings (uuid, setting_group, setting_key, setting_value, created_at, updated_at) VALUES (?,?,?,?,NOW(),NOW())');

$created = 0;
foreach ($settings as $key => [$group, $value]) {
    $find->execute([$key]);
    if ($find->fetchColumn()) {
        echo "exists  $key\n";
        continue;
    }
    $insert->execute([$key === 'ads_enabled' ? 'ad-set-ads-enabled' : 'ad-set-' . substr(md5($key), 0, 24), $group, $key, $value]);
    $created++;
    echo "created $key\n";
}

echo "\nDone. $created new advertising settings.\n";
