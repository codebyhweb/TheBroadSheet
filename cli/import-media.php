<?php

spl_autoload_register(function ($class) {
    if (class_exists($class, false)) return;
    $file = dirname(__DIR__) . '/' . str_replace('\\', '/', $class) . '.php';
    if (file_exists($file)) require_once $file;
});

require_once dirname(__DIR__) . '/core/utils.php';

$config = require dirname(__DIR__) . '/config.php';
$app = new \core\Application(dirname(__DIR__), $config);

$cloudinary = new \core\Cloudinary();
$folder = $cloudinary->folder();

if (!$cloudinary->isConfigured()) {
    fwrite(STDERR, "Cloudinary is not configured. Set CLOUDINARY_CLOUD_NAME, CLOUDINARY_API_KEY and CLOUDINARY_API_SECRET in .env." . PHP_EOL);
    exit(1);
}

function uuidv4(): string
{
    return sprintf(
        '%04x%04x-%04x-%04x-%04x-%04x%04x%04x',
        mt_rand(0, 0xffff), mt_rand(0, 0xffff), mt_rand(0, 0xffff),
        mt_rand(0, 0x0fff) | 0x4000, mt_rand(0, 0x3fff) | 0x8000,
        mt_rand(0, 0xffff), mt_rand(0, 0xffff), mt_rand(0, 0xffff)
    );
}

$pdo = $app->db->pdo;
$pdo->setAttribute(PDO::ATTR_ERRMODE, PDO::ERRMODE_EXCEPTION);

$rows = $pdo->query("SELECT id, title, featured_image_url, slug FROM articles WHERE featured_image_url LIKE 'http%' ORDER BY id")->fetchAll(PDO::FETCH_ASSOC);

if (!$rows) {
    echo "No remote images to import." . PHP_EOL;
    exit(0);
}

echo "Importing " . count($rows) . " images into Cloudinary folder '{$folder}'..." . PHP_EOL;

$insertMedia = $pdo->prepare("INSERT INTO media
    (uuid, filename, file_path, file_url, file_type, file_size, width, height, alt_text, caption, credit, source_url, uploaded_by, created_at, updated_at)
    VALUES (?, ?, ?, ?, 'image/jpeg', ?, ?, ?, ?, NULL, ?, ?, NULL, NOW(), NOW())");

$insertLink = $pdo->prepare("INSERT INTO article_media (uuid, article_id, media_id, position, created_at) VALUES (?, ?, ?, 0, NOW())");
$updateArticle = $pdo->prepare("UPDATE articles SET featured_image_url = ?, featured_image_id = ?, updated_at = NOW() WHERE id = ?");

$ok = 0;
$failed = 0;

foreach ($rows as $row) {
    $source = $row['featured_image_url'];
    $publicId = preg_replace('/[^a-z0-9]+/i', '-', $row['slug']);
    $publicId = trim(strtolower($publicId), '-');
    $publicId = substr($publicId, 0, 80) . '-' . bin2hex(random_bytes(3));

    $result = $cloudinary->uploadFromUrl($source, [
        'public_id' => $publicId,
        'tags' => 'dailymonitor,news,imported',
        'context' => 'source=' . $source . '|credit=Punch Nigeria',
    ]);

    if (!empty($result['ok'])) {
        $data = $result['data'];
        $secureUrl = $data['secure_url'];
        $remoteId = $data['public_id'];
        $format = $data['format'] ?? 'jpg';

        $insertMedia->execute([
            uuidv4(),
            $remoteId . '.' . $format,
            $remoteId,
            $secureUrl,
            (int)($data['bytes'] ?? 0),
            (int)($data['width'] ?? 0),
            (int)($data['height'] ?? 0),
            $row['title'],
            'Punch Nigeria',
            $source,
        ]);
        $mediaId = (int)$pdo->lastInsertId();

        $insertLink->execute([uuidv4(), (int)$row['id'], $mediaId]);
        $updateArticle->execute([$secureUrl, $mediaId, (int)$row['id']]);

        echo "  OK   {$row['id']}  {$secureUrl}" . PHP_EOL;
        $ok++;
    } else {
        echo "  FAIL {$row['id']}  {$row['title']}  -> " . ($result['error'] ?? 'unknown error') . PHP_EOL;
        $failed++;
    }
}

echo PHP_EOL . "Imported: {$ok}, Failed: {$failed}" . PHP_EOL;
