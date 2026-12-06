<?php

declare(strict_types=1);

if (PHP_SAPI !== 'cli') {
    exit("CLI only\n");
}

define('BASE_PATH', dirname(__DIR__));
require BASE_PATH . '/vendor/autoload.php';
require BASE_PATH . '/core/utils.php';

spl_autoload_register(static function (string $class): void {
    $file = BASE_PATH . '/' . str_replace('\\', '/', $class) . '.php';
    if (file_exists($file)) {
        require_once $file;
    }
});

(new \core\DotEnv(BASE_PATH . '/.env'))->load();
$cfg = require BASE_PATH . '/config.php';

$dsn = sprintf(
    'mysql:host=%s;port=%s;dbname=%s;charset=utf8mb4',
    $cfg['db']['host'] ?? '127.0.0.1',
    $cfg['db']['port'] ?? '3306',
    $cfg['db']['dbname'] ?? 'dailymonitor'
);
$pdo = new PDO($dsn, $cfg['db']['user'] ?? 'root', $cfg['db']['password'] ?? '', [
    PDO::ATTR_ERRMODE => PDO::ERRMODE_EXCEPTION,
    PDO::ATTR_DEFAULT_FETCH_MODE => PDO::FETCH_ASSOC,
]);

$dryRun = in_array('--dry-run', $argv, true);

$setting = static function (string $key, string $default) use ($pdo): string {
    $st = $pdo->prepare('SELECT setting_value FROM site_settings WHERE setting_key = ? LIMIT 1');
    $st->execute([$key]);
    $v = $st->fetchColumn();
    return $v === false ? $default : (string)$v;
};

$retentionDays = max(30, (int)$setting('analytics_retention_days', '400'));
$cutoff = date('Y-m-d H:i:s', strtotime('-' . $retentionDays . ' days'));

echo "Analytics retention\n";
echo "  retention: {$retentionDays} days\n";
echo "  cutoff:    {$cutoff}\n";
echo '  mode:      ' . ($dryRun ? 'dry run' : 'live') . "\n\n";

$counts = [
    'analytics_events' => 'SELECT COUNT(*) FROM analytics_events WHERE received_at < ?',
    'analytics_pageviews' => 'SELECT COUNT(*) FROM analytics_pageviews WHERE viewed_at < ?',
    'analytics_conversions' => 'SELECT COUNT(*) FROM analytics_conversions WHERE converted_at < ?',
    'analytics_sessions' => 'SELECT COUNT(*) FROM analytics_sessions WHERE started_at < ?',
];

$total = 0;
foreach ($counts as $table => $sql) {
    $st = $pdo->prepare($sql);
    $st->execute([$cutoff]);
    $n = (int)$st->fetchColumn();
    $total += $n;
    echo "  {$table}: {$n} rows\n";
}

if ($total === 0) {
    echo "\nNothing to purge.\n";
    exit(0);
}

if ($dryRun) {
    echo "\nDry run: no rows deleted.\n";
    exit(0);
}

$pdo->beginTransaction();
try {
    $pdo->prepare('DELETE FROM analytics_events WHERE received_at < ?')->execute([$cutoff]);
    $pdo->prepare('DELETE FROM analytics_pageviews WHERE viewed_at < ?')->execute([$cutoff]);
    $pdo->prepare('DELETE FROM analytics_conversions WHERE converted_at < ?')->execute([$cutoff]);
    $pdo->prepare('DELETE FROM analytics_sessions WHERE started_at < ?')->execute([$cutoff]);
    $pdo->commit();
    echo "\nDeleted {$total} rows older than {$cutoff}.\n";
} catch (Throwable $e) {
    $pdo->rollBack();
    fwrite(STDERR, 'Purge failed: ' . $e->getMessage() . "\n");
    exit(1);
}
