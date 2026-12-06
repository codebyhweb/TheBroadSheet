<?php

require __DIR__ . '/../bootstrap-cli.php';

$pdo = \core\Application::$app->db->pdo;

$pdo->beginTransaction();

$exists = $pdo->prepare('SELECT id FROM permissions WHERE slug = ? LIMIT 1');
$exists->execute(['articles.edit_any']);

$permId = (int)$exists->fetchColumn();

if ($permId <= 0) {
    $pdo->prepare('INSERT INTO permissions (uuid, name, slug, group_name) VALUES (?, ?, ?, ?)')
        ->execute([bin2hex(random_bytes(16)), 'articles.edit_any', 'Articles', 'Edit articles by other authors']);
    $permId = (int)$pdo->lastInsertId();
    echo "created permission articles.edit_any (id $permId)\n";
} else {
    echo "permission already exists (id $permId)\n";
}

$pdo->prepare("UPDATE permissions SET name = 'Edit own articles' WHERE slug = 'articles.edit'")->execute();

foreach (['admin', 'editor'] as $roleSlug) {
    $roleId = (int)$pdo->query("SELECT id FROM roles WHERE slug = " . $pdo->quote($roleSlug))->fetchColumn();
    if ($roleId <= 0) {
        echo "role $roleSlug not found, skipped\n";
        continue;
    }

    $has = $pdo->prepare('SELECT 1 FROM role_permissions WHERE role_id = ? AND permission_id = ? LIMIT 1');
    $has->execute([$roleId, $permId]);
    if ($has->fetchColumn()) {
        echo "role $roleSlug already granted\n";
        continue;
    }

    $pdo->prepare('INSERT INTO role_permissions (uuid, role_id, permission_id) VALUES (?, ?, ?)')
        ->execute([bin2hex(random_bytes(16)), $roleId, $permId]);

    echo "granted articles.edit_any to $roleSlug\n";
}

$pdo->commit();
