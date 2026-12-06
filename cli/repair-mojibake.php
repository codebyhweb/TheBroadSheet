<?php

require __DIR__ . '/../bootstrap-cli.php';

function repairMojibake(string $s): string
{
    if ($s === '' || (!str_contains($s, 'Ã') && !str_contains($s, 'â€'))) {
        return $s;
    }

    $map = [
        'Ã¢â‚¬Å“' => '“', 'Ã¢â‚¬Â' => '”', 'Ã¢â‚¬Âœ' => '“',
        'Ã¢â‚¬â„¢' => '’', 'Ã¢â‚¬Ëœ' => '‘', 'Ã¢â‚¬Â�' => '”',
        'Ã¢â‚¬â€' => '—', 'Ã¢â‚¬â€œ' => '–', 'Ã¢â‚¬â€¦' => '…', 'Ã¢â‚¬Â¦' => '…',
        'Ã¢â‚¬Â¢' => '•', 'Ã¢â€šÂ¦' => '₦',
        'Ã‚Â·' => '·', 'Ã‚Â£' => '£', 'Ã‚Â©' => '©', 'Ã‚Â®' => '®', 'Ã‚Â°' => '°',
        'ÃƒÂ©' => 'é', 'Ã©' => 'é', 'ÃƒÂ¨' => 'è', 'Ã¨' => 'è',
        'ÃƒÂ¡' => 'á', 'Ã¡' => 'á', 'ÃƒÂ­' => 'í', 'Ã­' => 'í',
        'ÃƒÂ³' => 'ó', 'Ã³' => 'ó', 'ÃƒÂº' => 'ú', 'Ãº' => 'ú',
        'ÃƒÂ±' => 'ñ', 'Ã±' => 'ñ', 'ÃƒÂ¼' => 'ü', 'Ã¼' => 'ü',
        'Ã‚Â ' => ' ',
    ];

    return strtr($s, $map);
}

$pdo = \core\Application::$app->db->pdo;
$apply = in_array('--apply', $argv, true);
$target = $argv[1] ?? null;

$sql = 'SELECT id, uuid, title, body, excerpt FROM articles ORDER BY id';
$params = [];
if ($target && !str_starts_with($target, '--')) {
    $sql = 'SELECT id, uuid, title, body, excerpt FROM articles WHERE uuid = ? LIMIT 1';
    $params[] = $target;
}

$stmt = $pdo->prepare($sql);
$stmt->execute($params);
$rows = $stmt->fetchAll(PDO::FETCH_ASSOC);

$found = 0;
$fixed = 0;

foreach ($rows as $r) {
    $body = (string)$r['body'];
    $excerpt = (string)$r['excerpt'];
    $title = (string)$r['title'];

    $nb = repairMojibake($body);
    $ne = repairMojibake($excerpt);
    $nt = repairMojibake($title);

    if ($nb === $body && $ne === $excerpt && $nt === $title) {
        continue;
    }

    $found++;
    echo "--- id={$r['id']} uuid={$r['uuid']}" . PHP_EOL;
    if ($nt !== $title) {
        echo '  title : ' . $title . '  =>  ' . $nt . PHP_EOL;
    }
    if (preg_match('/.{0,45}(Ã¢|â€|Ã‚).{0,45}/u', $body, $m)) {
        echo '  before: ' . $m[0] . PHP_EOL;
    }
    if (preg_match('/.{0,45}[“”’—–].{0,45}/u', $nb, $m2)) {
        echo '  after : ' . $m2[0] . PHP_EOL;
    }

    if ($apply) {
        $pdo->prepare('UPDATE articles SET title = ?, body = ?, excerpt = ?, updated_at = NOW() WHERE id = ?')
            ->execute([$nt, $nb, $ne !== '' ? $ne : null, (int)$r['id']]);
        $fixed++;
    }
}

echo PHP_EOL . "Scanned: " . count($rows) . ", corrupted: {$found}" . PHP_EOL;
echo $apply ? "Repaired: {$fixed}" . PHP_EOL : "Dry run — pass --apply to write changes." . PHP_EOL;
