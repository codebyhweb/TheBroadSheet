<?php

declare(strict_types=1);

if (PHP_SAPI !== 'cli') {
    exit("CLI only\n");
}

define('BASE_PATH', dirname(__DIR__));
require BASE_PATH . '/vendor/autoload.php';
require BASE_PATH . '/core/utils.php';

(new \core\DotEnv(BASE_PATH . '/.env'))->load();
$cfg = require BASE_PATH . '/config.php';

$geoDir = BASE_PATH . '/storage/geo';
$gz = $geoDir . '/dbip-city-lite-2026-10.csv.gz';
$tsv = $geoDir . '/dbip-ipv4.tsv';

if (!is_file($gz)) {
    fwrite(STDERR, "missing {$gz}\n");
    fwrite(STDERR, "download it: curl -L -o storage/geo/dbip-city-lite-2026-10.csv.gz https://download.db-ip.com/free/dbip-city-lite-2026-10.csv.gz\n");
    exit(1);
}

echo "Step 1/3: extracting IPv4 ranges to TSV\n";
$in = gzopen($gz, 'rb');
$out = fopen($tsv, 'wb');
$kept = 0;
$skipped = 0;
while (($line = gzgets($in)) !== false) {
    $row = str_getcsv(trim($line));
    if (count($row) < 4) {
        $skipped++;
        continue;
    }
    $code = strtoupper(trim($row[3]));
    if (!filter_var($row[0], FILTER_VALIDATE_IP, FILTER_FLAG_IPV4) || $code === '') {
        $skipped++;
        continue;
    }
    $s = ip2long($row[0]);
    $e = ip2long($row[1]);
    if ($s === false || $e === false || $e < $s) {
        $skipped++;
        continue;
    }
    fwrite($out, "{$s}\t{$e}\t{$code}\n");
    $kept++;
    if ($kept % 500000 === 0) {
        echo "  {$kept} rows...\n";
    }
}
gzclose($in);
fclose($out);
echo "  kept {$kept}, skipped {$skipped} (IPv6 / malformed)\n";
echo "  tsv: " . round(filesize($tsv) / 1048576, 1) . " MB\n";

echo "\nStep 2/3: LOAD DATA\n";
$pdo = new PDO(
    sprintf('mysql:host=%s;port=%s;dbname=%s;charset=utf8mb4', $cfg['db']['host'], $cfg['db']['port'], $cfg['db']['dbname']),
    $cfg['db']['user'],
    $cfg['db']['password'],
    [
        PDO::ATTR_ERRMODE => PDO::ERRMODE_EXCEPTION,
        PDO::ATTR_DEFAULT_FETCH_MODE => PDO::FETCH_ASSOC,
        PDO::MYSQL_ATTR_LOCAL_INFILE => true,
    ]
);

$pdo->exec('TRUNCATE TABLE analytics_ip_ranges');
$pdo->exec('SET SESSION unique_checks = 0');

$pdo->prepare(
    'LOAD DATA LOCAL INFILE ? INTO TABLE analytics_ip_ranges
     FIELDS TERMINATED BY \'\\t\'
     LINES TERMINATED BY \'\\n\'
     (ip_from, ip_to, country_code)'
)->execute([$tsv]);

echo "  loaded " . $pdo->query('SELECT COUNT(*) FROM analytics_ip_ranges')->fetchColumn() . " rows\n";

echo "\nStep 3/3: naming countries\n";
$names = require __DIR__ . '/geo-country-names.php';
$update = $pdo->prepare('UPDATE analytics_ip_ranges SET country_name = ? WHERE country_code = ?');
$named = 0;
foreach ($names as $code => $name) {
    $update->execute([$code, $code]);
    $update->execute([$name, $code]);
    $named += $update->rowCount();
}
echo "  processed {$named} row updates\n";

$pdo->exec('SET SESSION unique_checks = 1');

$unnamed = $pdo->query("SELECT country_code, COUNT(*) c FROM analytics_ip_ranges WHERE country_name = country_code GROUP BY country_code ORDER BY c DESC LIMIT 15")->fetchAll();
if ($unnamed) {
    echo "\n  codes still showing raw:\n";
    foreach ($unnamed as $r) {
        echo "    {$r['country_code']}: {$r['c']}\n";
    }
}

echo "\nTotal ranges: " . $pdo->query('SELECT COUNT(*) FROM analytics_ip_ranges')->fetchColumn() . "\n";
echo "Countries: " . $pdo->query('SELECT COUNT(DISTINCT country_code) FROM analytics_ip_ranges')->fetchColumn() . "\n";

@unlink($tsv);
echo "tsv cleaned up\n";
