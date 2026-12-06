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

$args = array_slice($argv, 1);
$rebuild = in_array('--rebuild', $args, true);
$daysArg = null;
foreach ($args as $a) {
    if (preg_match('/^--days=(\d+)$/', $a, $m)) {
        $daysArg = (int)$m[1];
    }
}

$dimensions = [
    'source' => "COALESCE(NULLIF(source,''),'(direct)')",
    'medium' => "COALESCE(NULLIF(medium,''),'(none)')",
    'campaign' => "COALESCE(NULLIF(campaign,''),'(none)')",
    'device' => "COALESCE(NULLIF(device_type,''),'(unknown)')",
    'browser' => "COALESCE(NULLIF(browser,''),'(unknown)')",
    'os' => "COALESCE(NULLIF(os,''),'(unknown)')",
    'country' => "COALESCE(NULLIF(country_name,''),'(not set)')",
    'landing' => "COALESCE(NULLIF(landing_path,''),'(none)')",
];

if ($rebuild) {
    $from = $daysArg ? date('Y-m-d', strtotime('-' . $daysArg . ' days')) : '2000-01-01';
    $to = date('Y-m-d');
    $pdo->prepare('DELETE FROM analytics_daily WHERE day BETWEEN ? AND ?')->execute([$from, $to]);
} else {
    $last = $pdo->query('SELECT MAX(day) FROM analytics_daily')->fetchColumn();
    $from = $last ? date('Y-m-d', strtotime((string)$last . ' +1 day')) : ($daysArg ? date('Y-m-d', strtotime('-' . $daysArg . ' days')) : date('Y-m-d', strtotime('-30 days')));
    $to = date('Y-m-d', strtotime('-1 day'));
}

echo "Analytics aggregation\n";
echo "  from: {$from}\n";
echo "  to:   {$to}\n\n";

if (strtotime($from) > strtotime($to)) {
    echo "Nothing to roll up.\n";
    exit(0);
}

$insert = $pdo->prepare(
    'INSERT INTO analytics_daily (day, dimension, dim_value, sessions, visitors, pageviews, events, conversions, revenue, engaged_sessions, bounces, duration_total)
     VALUES (?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?)
     ON DUPLICATE KEY UPDATE
        sessions = VALUES(sessions), visitors = VALUES(visitors), pageviews = VALUES(pageviews),
        events = VALUES(events), conversions = VALUES(conversions), revenue = VALUES(revenue),
        engaged_sessions = VALUES(engaged_sessions), bounces = VALUES(bounces), duration_total = VALUES(duration_total)'
);

$totalRows = 0;

foreach ($dimensions as $dimension => $expr) {
    $sql = "SELECT DATE(started_at) AS day,
                   {$expr} AS dim_value,
                   COUNT(*) AS sessions,
                   COUNT(DISTINCT visitor_key) AS visitors,
                   SUM(page_view_count) AS pageviews,
                   SUM(event_count) AS events,
                   SUM(is_engaged) AS engaged,
                   SUM(is_bounce) AS bounces,
                   SUM(duration_seconds) AS duration_total
            FROM analytics_sessions
            WHERE started_at >= ? AND started_at < ?
            GROUP BY day, dim_value";

    $st = $pdo->prepare($sql);
    $st->execute([$from . ' 00:00:00', date('Y-m-d', strtotime($to . ' +1 day')) . ' 00:00:00']);

    $rows = $st->fetchAll();
    if (!$rows) {
        continue;
    }

    $pdo->beginTransaction();
    foreach ($rows as $r) {
        $day = (string)$r['day'];
        $value = substr((string)$r['dim_value'], 0, 191);

        $convRow = ['c' => 0, 'v' => 0];
        try {
            $cst = $pdo->prepare(
                'SELECT COUNT(*) AS c, COALESCE(SUM(cv.value),0) AS v
                 FROM analytics_conversions cv
                 LEFT JOIN analytics_sessions s ON s.id = cv.session_id
                 WHERE DATE(cv.converted_at) = ? AND ' . $expr . ' = ?'
            );
            $cst->execute([$day, $r['dim_value']]);
            $found = $cst->fetch();
            if ($found) {
                $convRow = $found;
            }
        } catch (Throwable $e) {
            $convRow = ['c' => 0, 'v' => 0];
        }

        $insert->execute([
            $day,
            $dimension,
            $value,
            (int)$r['sessions'],
            (int)$r['visitors'],
            (int)$r['pageviews'],
            (int)$r['events'],
            (int)$convRow['c'],
            (float)$convRow['v'],
            (int)$r['engaged'],
            (int)$r['bounces'],
            (int)$r['duration_total'],
        ]);
        $totalRows++;
    }
    $pdo->commit();

    printf("  %-10s %d rows\n", $dimension, count($rows));
}

echo "\nRolled up {$totalRows} rows into analytics_daily.\n";
