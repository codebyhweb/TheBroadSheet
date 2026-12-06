<?php

function ad_settings_map(): array
{
    static $cache = null;
    if ($cache !== null) {
        return $cache;
    }
    $cache = [];
    try {
        $stmt = \core\Application::$app->db->pdo->query('SELECT setting_key, setting_value FROM site_settings');
        foreach ($stmt->fetchAll(\PDO::FETCH_ASSOC) as $row) {
            $cache[$row['setting_key']] = (string)$row['setting_value'];
        }
    } catch (\Throwable $e) {
        $cache = [];
    }
    return $cache;
}

function ad_setting(string $key, string $default = ''): string
{
    $map = ad_settings_map();
    $value = trim((string)($map[$key] ?? ''));
    return $value !== '' ? $value : $default;
}

function ad_enabled(string $key, bool $default = true): bool
{
    $map = ad_settings_map();
    if (!array_key_exists($key, $map)) {
        return $default;
    }
    return $map[$key] === '1';
}

function ad_formats(): array
{
    return [
        'leaderboard' => ['w' => 728, 'h' => 90, 'note' => '728 &times; 90 Leaderboard', 'class' => 'h-[90px] w-full max-w-[728px]'],
        'billboard' => ['w' => 970, 'h' => 250, 'note' => '970 &times; 250 Billboard', 'class' => 'h-[250px] w-full max-w-[970px]'],
        'mpu' => ['w' => 300, 'h' => 250, 'note' => '300 &times; 250 MPU', 'class' => 'h-[250px] w-full max-w-[300px]'],
        'in-article' => ['w' => 728, 'h' => 90, 'note' => '728 &times; 90 In-Article Banner', 'class' => 'h-auto min-h-[90px] w-full max-w-[728px]'],
        'half-page' => ['w' => 300, 'h' => 600, 'note' => '300 &times; 600 Half Page', 'class' => 'h-[600px] w-full max-w-[300px]'],
    ];
}

function ad_creatives(): array
{
    return [
        'img-house-newsroom' => ['type' => 'image', 'name' => 'House — The Morning Brief', 'slot' => 'leaderboard'],
        'img-partner-hweb' => ['type' => 'image', 'name' => 'Sponsor - Billboard', 'slot' => 'billboard'],
        'img-house-network' => ['type' => 'image', 'name' => 'House — Newsroom Briefing MPU', 'slot' => 'mpu'],
        'img-partner-hweb-square' => ['type' => 'image', 'name' => 'Sponsor - In-Article Banner', 'slot' => 'in-article'],
        'img-house-halfpage' => ['type' => 'image', 'name' => 'House — Advertise Half Page', 'slot' => 'half-page'],
        'code-house-newsroom' => ['type' => 'code', 'name' => 'House — Newsletter In-Feed', 'slot' => 'leaderboard'],
        'code-partner-hweb' => ['type' => 'code', 'name' => 'Sponsor - Sponsored In-Feed', 'slot' => 'billboard'],
        'code-house-network' => ['type' => 'code', 'name' => 'House — Media Kit Card', 'slot' => 'mpu'],
        'code-partner-hweb-square' => ['type' => 'code', 'name' => 'Sponsor - In-Article Banner', 'slot' => 'in-article'],
        'code-house-halfpage' => ['type' => 'code', 'name' => 'House — Services Half Page', 'slot' => 'half-page'],
    ];
}

function ad_partner_tag(): string
{
    return '<span class="rounded-sm bg-gold px-1.5 py-0.5 text-[9px] font-bold uppercase tracking-[0.12em] text-navy">Partner</span>';
}

function ad_sponsor_tag(): string
{
    return '<span class="rounded-sm border border-divider px-1.5 py-0.5 text-[9px] font-bold uppercase tracking-[0.12em] text-muted">Sponsored</span>';
}

