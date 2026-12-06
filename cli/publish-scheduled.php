<?php

require __DIR__ . '/../bootstrap-cli.php';

$pdo = \core\Application::$app->db->pdo;

$due = $pdo->query("
    SELECT id, slug, title
    FROM articles
    WHERE status = 'scheduled'
      AND scheduled_at IS NOT NULL
      AND scheduled_at <= NOW()
      AND deleted_at IS NULL
")->fetchAll(PDO::FETCH_ASSOC);

$publish = $pdo->prepare("
    UPDATE articles
    SET status = 'published', published_at = COALESCE(published_at, scheduled_at), updated_at = NOW()
    WHERE id = ?
");

foreach ($due as $row) {
    $publish->execute([(int)$row['id']]);
    echo 'published: #', $row['id'], ' ', $row['title'], PHP_EOL;
}

echo 'published ', count($due), ' scheduled article(s)', PHP_EOL;
