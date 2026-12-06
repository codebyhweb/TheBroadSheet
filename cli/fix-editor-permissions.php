<?php

require __DIR__ . '/../bootstrap-cli.php';

$pdo = \core\Application::$app->db->pdo;

$pdo->beginTransaction();

$bad = $pdo->query("SELECT id, name, slug, group_name FROM permissions WHERE group_name = 'Articles' AND slug <> 'articles.edit_any'")->fetchAll(PDO::FETCH_ASSOC);
foreach ($bad as $row) {
    if (in_array($row['name'], ['Edit articles by other authors', 'Articles'], true) || strlen($row['slug']) > 40) {
        $pdo->prepare('DELETE FROM role_permissions WHERE permission_id = ?')->execute([(int)$row['id']]);
        $pdo->prepare('DELETE FROM permissions WHERE id = ?')->execute([(int)$row['id']]);
        echo 'removed stray permission id ' . $row['id'] . ' (' . $row['slug'] . ')' . PHP_EOL;
    }
}

$permId = (int)$pdo->query("SELECT id FROM permissions WHERE slug = 'articles.edit_any'")->fetchColumn();
if ($permId <= 0) {
    $pdo->prepare('INSERT INTO permissions (uuid, name, slug, group_name) VALUES (?, ?, ?, ?)')
        ->execute([bin2hex(random_bytes(16)), 'Edit articles by other authors', 'articles.edit_any', 'Articles']);
    $permId = (int)$pdo->lastInsertId();
    echo 'created articles.edit_any' . PHP_EOL;
} else {
    $pdo->prepare("UPDATE permissions SET name = 'Edit articles by other authors', group_name = 'Articles' WHERE id = ?")->execute([$permId]);
}

$keep = [
    'articles.view', 'articles.create', 'articles.edit', 'articles.edit_any', 'articles.publish',
    'articles.feature', 'articles.revisions',
    'categories.view',
    'media.view', 'media.upload',
    'tags.manage',
    'breaking.manage',
    'homepage.manage',
];

$editorRoleId = (int)$pdo->query("SELECT id FROM roles WHERE slug = 'editor'")->fetchColumn();

$current = $pdo->prepare("
    SELECT p.id, p.slug
    FROM role_permissions rp
    JOIN permissions p ON p.id = rp.permission_id
    WHERE rp.role_id = ?
");
$current->execute([$editorRoleId]);
$currentPerms = $current->fetchAll(PDO::FETCH_ASSOC);

foreach ($currentPerms as $perm) {
    if (!in_array($perm['slug'], $keep, true)) {
        $pdo->prepare('DELETE FROM role_permissions WHERE role_id = ? AND permission_id = ?')
            ->execute([$editorRoleId, (int)$perm['id']]);
        echo 'revoked from editor: ' . $perm['slug'] . PHP_EOL;
    }
}

$has = $pdo->prepare('SELECT COUNT(*) FROM role_permissions WHERE role_id = ? AND permission_id = ?');
$permIds = $pdo->query("SELECT id, slug FROM permissions")->fetchAll(PDO::FETCH_KEY_PAIR);

foreach ($keep as $slug) {
    $pid = (int)($permIds[$slug] ?? 0);
    if ($pid <= 0) {
        continue;
    }
    $has->execute([$editorRoleId, $pid]);
    if ((int)$has->fetchColumn() === 0) {
        $pdo->prepare('INSERT INTO role_permissions (uuid, role_id, permission_id) VALUES (?, ?, ?)')
            ->execute([bin2hex(random_bytes(16)), $editorRoleId, $pid]);
        echo 'granted to editor: ' . $slug . PHP_EOL;
    }
}

$pdo->commit();
echo "done\n";
