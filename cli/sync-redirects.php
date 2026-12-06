<?php

require __DIR__ . '/../bootstrap-cli.php';

use app\services\RedirectService;

$pdo = \core\Application::$app->db->pdo;
$redirects = new RedirectService();

if (!$pdo->query("SHOW TABLES LIKE 'article_path_history'")->fetchColumn()) {
    $pdo->exec("CREATE TABLE article_path_history (
        id INT AUTO_INCREMENT PRIMARY KEY,
        uuid VARCHAR(36) NOT NULL UNIQUE,
        article_id INT NOT NULL,
        path VARCHAR(255) NOT NULL,
        created_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP,
        INDEX idx_article (article_id),
        INDEX idx_path (path)
    ) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci");
    echo 'created article_path_history', PHP_EOL;
}

$rows = $pdo->query("
    SELECT a.id, a.slug, c.slug AS category_slug
    FROM articles a
    JOIN categories c ON c.id = a.primary_category_id
    WHERE a.deleted_at IS NULL
")->fetchAll(PDO::FETCH_ASSOC);

$recorded = 0;
$redirected = 0;

foreach ($rows as $row) {
    $current = RedirectService::pathFor($row['category_slug'], $row['slug']);

    $known = $pdo->prepare('SELECT path FROM article_path_history WHERE article_id = ?');
    $known->execute([(int)$row['id']]);
    $pastPaths = $known->fetchAll(PDO::FETCH_COLUMN);

    foreach ($pastPaths as $past) {
        if ($past !== $current) {
            $redirects->record((string)$past, $current);
            $redirected++;
        }
    }

    if (!in_array($current, $pastPaths, true)) {
        $pdo->prepare('INSERT INTO article_path_history (uuid, article_id, path) VALUES (?, ?, ?)')
            ->execute([bin2hex(random_bytes(16)), (int)$row['id'], $current]);
        $recorded++;
    }
}

echo 'articles: ', count($rows), PHP_EOL;
echo 'paths recorded: ', $recorded, PHP_EOL;
echo 'redirects written: ', $redirected, PHP_EOL;

echo PHP_EOL, '--- redirects table ---', PHP_EOL;
foreach ($pdo->query('SELECT source_path, target_path, status_code, hits FROM redirects ORDER BY id DESC LIMIT 20')->fetchAll(PDO::FETCH_ASSOC) as $r) {
    echo $r['source_path'], ' -> ', $r['target_path'], ' [', $r['status_code'], '] hits=', $r['hits'], PHP_EOL;
}

foreach ($pdo->query('SELECT source_path, target_path, status_code, hits FROM redirects ORDER BY id DESC LIMIT 20')->fetchAll(PDO::FETCH_ASSOC) as $row) {
    echo $row['source_path'], ' -> ', $row['target_path'], ' [', $row['status_code'], '] hits=', $row['hits'], PHP_EOL;
}
