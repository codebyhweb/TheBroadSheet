<?php

require __DIR__ . '/../bootstrap-cli.php';

$pdo = \core\Application::$app->db->pdo;

$pdo->beginTransaction();

$stray = $pdo->query("SELECT id, name, slug, group_name FROM permissions WHERE name IN ('Edit articles by other authors', 'articles.edit_any') OR slug IN ('Articles', 'Edit articles by other authors')")->fetchAll(PDO::FETCH_ASSOC);

$keepId = 0;
foreach ($stray as $row) {
    if ($row['slug'] === 'articles.edit_any' && $row['group_name'] === 'Articles') {
        $keepId = (int)$row['id'];
        continue;
    }
    $pdo->prepare('DELETE FROM role_permissions WHERE permission_id = ?')->execute([(int)$row['id']]);
    $pdo->prepare('DELETE FROM permissions WHERE id = ?')->execute([(int)$row['id']]);
    echo 'deleted stray permission id ' . $row['id'] . ' | name=' . $row['name'] . ' | slug=' . $row['slug'] . PHP_EOL;
}

if ($keepId === 0) {
    $pdo->prepare('INSERT INTO permissions (uuid, name, slug, group_name) VALUES (?, ?, ?, ?)')
        ->execute([bin2hex(random_bytes(16)), 'Edit articles by other authors', 'articles.edit_any', 'Articles']);
    $keepId = (int)$pdo->lastInsertId();
    echo 'created articles.edit_any' . PHP_EOL;
}

$roles = ['admin', 'editor'];
$permIds = $pdo->query("SELECT slug, id FROM permissions")->fetchAll(PDO::FETCH_KEY_PAIR);

$wanted = [
    'admin' => null,
    'editor' => [
        'articles.view', 'articles.create', 'articles.edit', 'articles.edit_any', 'articles.publish',
        'articles.feature', 'articles.revisions',
        'categories.view',
        'media.view', 'media.upload',
        'tags.manage',
        'breaking.manage',
        'homepage.manage',
    ],
];

foreach ($roles as $roleSlug) {
    $roleId = (int)$pdo->query("SELECT id FROM roles WHERE slug = " . $pdo->quote($roleSlug))->fetchColumn();
    if ($roleId <= 0) {
        continue;
    }

    $grants = $wanted[$roleSlug];
    if ($grants === null) {
        $grants = array_keys($permIds);
    }

    $stmt = $pdo->prepare('SELECT COUNT(*) FROM role_permissions WHERE role_id = ? AND permission_id = ?');

    foreach ($grants as $slug) {
        $pid = (int)($permIds[$slug] ?? 0);
        if ($pid <= 0) {
            echo "missing permission: $slug\n";
            continue;
        }
        $stmt->execute([$roleId, $pid]);
        if ((int)$stmt->fetchColumn() === 0) {
            $pdo->prepare('INSERT INTO role_permissions (uuid, role_id, permission_id) VALUES (?, ?, ?)')
                ->execute([bin2hex(random_bytes(16)), $roleId, $pid]);
            echo "granted $roleSlug <- $slug\n";
        }
    }
}

$pdo->commit();
echo "done\n";
