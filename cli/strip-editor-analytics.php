<?php

require __DIR__ . '/../bootstrap-cli.php';

$pdo = \core\Application::$app->db->pdo;

$pdo->beginTransaction();

$permIds = $pdo->query("SELECT slug, id FROM permissions")->fetchAll(PDO::FETCH_KEY_PAIR);

$editorAllowed = [
    'articles.view', 'articles.create', 'articles.edit', 'articles.edit_any', 'articles.publish',
    'articles.feature', 'articles.revisions',
    'categories.view',
    'media.view', 'media.upload',
    'tags.manage',
    'breaking.manage',
    'homepage.manage',
];

$editorRoleId = (int)$pdo->query("SELECT id FROM roles WHERE slug = 'editor'")->fetchColumn();
if ($editorRoleId <= 0) {
    $pdo->rollBack();
    fwrite(STDERR, "editor role not found\n");
    exit(1);
}

$current = $pdo->prepare("
    SELECT p.id, p.slug
    FROM role_permissions rp
    JOIN permissions p ON p.id = rp.permission_id
    WHERE rp.role_id = ?
");
$current->execute([$editorRoleId]);

foreach ($current->fetchAll(PDO::FETCH_ASSOC) as $perm) {
    if (!in_array($perm['slug'], $editorAllowed, true)) {
        $pdo->prepare('DELETE FROM role_permissions WHERE role_id = ? AND permission_id = ?')
            ->execute([$editorRoleId, (int)$perm['id']]);
        echo 'revoked from editor role: ' . $perm['slug'] . PHP_EOL;
    }
}

$has = $pdo->prepare('SELECT COUNT(*) FROM role_permissions WHERE role_id = ? AND permission_id = ?');

foreach ($editorAllowed as $slug) {
    $pid = (int)($permIds[$slug] ?? 0);
    if ($pid <= 0) {
        echo "missing permission: $slug\n";
        continue;
    }
    $has->execute([$editorRoleId, $pid]);
    if ((int)$has->fetchColumn() === 0) {
        $pdo->prepare('INSERT INTO role_permissions (uuid, role_id, permission_id) VALUES (?, ?, ?)')
            ->execute([bin2hex(random_bytes(16)), $editorRoleId, $pid]);
        echo 'granted to editor role: ' . $slug . PHP_EOL;
    }
}

$tableCheck = $pdo->query("SHOW TABLES LIKE 'user_permissions'")->fetchColumn();
if ($tableCheck) {
    $users = $pdo->query("
        SELECT u.id, u.username
        FROM users u
        JOIN user_roles ur ON ur.user_id = u.id
        JOIN roles r ON r.id = ur.role_id
        WHERE r.slug = 'editor'
    ")->fetchAll(PDO::FETCH_ASSOC);

    foreach ($users as $u) {
        $overrides = $pdo->prepare("
            SELECT p.id, p.slug
            FROM user_permissions up
            JOIN permissions p ON p.id = up.permission_id
            WHERE up.user_id = ?
        ");
        $overrides->execute([(int)$u['id']]);

        foreach ($overrides->fetchAll(PDO::FETCH_ASSOC) as $perm) {
            if (!in_array($perm['slug'], $editorAllowed, true)) {
                $pdo->prepare('DELETE FROM user_permissions WHERE user_id = ? AND permission_id = ?')
                    ->execute([(int)$u['id'], (int)$perm['id']]);
                echo 'revoked direct override from ' . $u['username'] . ': ' . $perm['slug'] . PHP_EOL;
            }
        }
    }
}

$pdo->commit();

echo PHP_EOL . "EDITOR ROLE PERMISSIONS NOW:" . PHP_EOL;
$final = $pdo->prepare("
    SELECT p.slug
    FROM role_permissions rp
    JOIN permissions p ON p.id = rp.permission_id
    WHERE rp.role_id = ?
    ORDER BY p.slug
");
$final->execute([$editorRoleId]);
foreach ($final->fetchAll(PDO::FETCH_COLUMN) as $slug) {
    echo ' - ' . $slug . PHP_EOL;
}

echo PHP_EOL . "EDITORS AND THEIR ANALYTICS GRANTS:" . PHP_EOL;
$editors = $pdo->query("
    SELECT u.id, u.username
    FROM users u
    JOIN user_roles ur ON ur.user_id = u.id
    JOIN roles r ON r.id = ur.role_id
    WHERE r.slug = 'editor'
    ORDER BY u.id
")->fetchAll(PDO::FETCH_ASSOC);

foreach ($editors as $u) {
    $stmt = $pdo->prepare("
        SELECT DISTINCT p.slug
        FROM user_roles ur
        JOIN role_permissions rp ON rp.role_id = ur.role_id
        JOIN permissions p ON p.id = rp.permission_id
        WHERE ur.user_id = ? AND p.slug LIKE 'analytics.%'
    ");
    $stmt->execute([(int)$u['id']]);
    $a = $stmt->fetchAll(PDO::FETCH_COLUMN);
    echo ' ' . $u['username'] . ': ' . (empty($a) ? 'NONE' : implode(',', $a)) . PHP_EOL;
}
