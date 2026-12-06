<?php

namespace app\services;

use core\Application;
use core\Cloudinary;
use PDO;

class MediaService
{
    private const ALLOWED_MIME = [
        'image/jpeg' => 'jpg',
        'image/png' => 'png',
        'image/gif' => 'gif',
        'image/webp' => 'webp',
        'image/avif' => 'avif',
    ];

    private const MAX_BYTES = 10 * 1024 * 1024;
    private const MIN_WIDTH = 400;
    private const MIN_HEIGHT = 225;
    private const MAX_WIDTH = 8000;
    private const MAX_HEIGHT = 8000;

    private Cloudinary $cloudinary;
    private PDO $pdo;

    public function __construct(?Cloudinary $cloudinary = null)
    {
        $this->cloudinary = $cloudinary ?? new Cloudinary();
        $this->pdo = Application::$app->db->pdo;
    }

    public function isConfigured(): bool
    {
        return $this->cloudinary->isConfigured();
    }

    public function folder(): string
    {
        return $this->cloudinary->folder();
    }

    private function validate(array $file): ?string
    {
        if (($file['error'] ?? UPLOAD_ERR_NO_FILE) !== UPLOAD_ERR_OK) {
            return 'The upload did not complete successfully.';
        }
        if (($file['size'] ?? 0) > self::MAX_BYTES) {
            return 'Images must be 10MB or smaller.';
        }
        $finfo = new \finfo(FILEINFO_MIME_TYPE);
        $mime = $finfo->file($file['tmp_name']);
        if (!isset(self::ALLOWED_MIME[$mime])) {
            return 'Only JPG, PNG, GIF, WEBP or AVIF images are allowed.';
        }
        $dimensions = @getimagesize($file['tmp_name']);
        if ($dimensions === false) {
            return 'The uploaded file is not a valid image.';
        }
        [$width, $height] = $dimensions;
        if ($width < self::MIN_WIDTH || $height < self::MIN_HEIGHT) {
            return 'Images must be at least ' . self::MIN_WIDTH . 'x' . self::MIN_HEIGHT . ' pixels.';
        }
        if ($width > self::MAX_WIDTH || $height > self::MAX_HEIGHT) {
            return 'Images must not exceed ' . self::MAX_WIDTH . 'x' . self::MAX_HEIGHT . ' pixels.';
        }
        return null;
    }

    public function usages(int $mediaId): array
    {
        $stmt = $this->pdo->prepare("
            SELECT a.id, a.uuid, a.title, a.slug, c.slug AS category_slug
            FROM article_media am
            JOIN articles a ON a.id = am.article_id
            LEFT JOIN categories c ON c.id = a.primary_category_id
            WHERE am.media_id = ?
            ORDER BY a.published_at DESC
        ");
        $stmt->execute([$mediaId]);
        return $stmt->fetchAll(PDO::FETCH_ASSOC);
    }

    public function search(string $term, int $limit = 50): array
    {
        $term = trim($term);
        if ($term === '') {
            return $this->pdo->query(
                'SELECT * FROM media ORDER BY created_at DESC LIMIT ' . (int)$limit
            )->fetchAll(PDO::FETCH_ASSOC);
        }

        $stmt = $this->pdo->prepare("
            SELECT * FROM media
            WHERE filename LIKE ? OR alt_text LIKE ? OR caption LIKE ? OR credit LIKE ?
            ORDER BY created_at DESC LIMIT " . (int)$limit);
        $like = '%' . $term . '%';
        $stmt->execute([$like, $like, $like, $like]);
        return $stmt->fetchAll(PDO::FETCH_ASSOC);
    }

    private function slugify(string $value): string
    {
        $value = strtolower(trim($value));
        $value = preg_replace('/[^a-z0-9]+/', '-', $value) ?? '';
        return trim($value, '-') ?: 'image';
    }

    public function uploadNewsImage(array $file, string $title, int $userId, ?string $altText = null, ?string $caption = null, ?string $credit = null): array
    {
        if (!$this->isConfigured()) {
            return ['ok' => false, 'error' => 'Cloudinary credentials are not configured.'];
        }

        $validationError = $this->validate($file);
        if ($validationError !== null) {
            return ['ok' => false, 'error' => $validationError];
        }

        $result = $this->cloudinary->upload($file['tmp_name'], [
            'public_id' => $this->slugify($title) . '-' . bin2hex(random_bytes(4)),
            'tags' => 'dailymonitor,news',
            'context' => 'caption=' . str_replace('|', ' ', (string)$caption) . '|alt=' . str_replace('|', ' ', (string)$altText),
        ]);

        if (!$result['ok']) {
            return $result;
        }

        $data = $result['data'];
        $mime = $data['resource_type'] === 'image' ? 'image/' . ($data['format'] ?? 'jpeg') : 'application/octet-stream';

        $stmt = $this->pdo->prepare("INSERT INTO media
            (uuid, filename, file_path, file_url, file_type, file_size, width, height, alt_text, caption, credit, source_url, uploaded_by, created_at, updated_at)
            VALUES (?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?, NOW(), NOW())");
        $stmt->execute([
            $this->uuid(),
            $data['public_id'] . '.' . ($data['format'] ?? 'jpg'),
            $data['public_id'],
            $data['secure_url'],
            $mime,
            (int)($data['bytes'] ?? 0),
            (int)($data['width'] ?? 0),
            (int)($data['height'] ?? 0),
            $altText ?? $title,
            $caption,
            $credit,
            $data['secure_url'],
            $userId,
        ]);

        return [
            'ok' => true,
            'id' => (int)$this->pdo->lastInsertId(),
            'url' => $data['secure_url'],
            'public_id' => $data['public_id'],
            'width' => (int)($data['width'] ?? 0),
            'height' => (int)($data['height'] ?? 0),
        ];
    }

    public function importFromUrl(string $url, string $title, string $credit, string $sourceUrl): array
    {
        if (!$this->cloudinary->isConfigured()) {
            return ['ok' => false, 'error' => 'Cloudinary credentials are not configured.'];
        }

        $context = stream_context_create(['http' => ['timeout' => 45, 'user_agent' => 'TheDailyMonitorBot/1.0']]);
        $binary = @file_get_contents($url, false, $context);
        if ($binary === false || strlen($binary) < 1024) {
            return ['ok' => false, 'error' => 'Could not download ' . $url];
        }

        $tmp = tempnam(sys_get_temp_dir(), 'tdm');
        file_put_contents($tmp, $binary);
        $mime = (new \finfo(FILEINFO_MIME_TYPE))->file($tmp);
        $ext = self::ALLOWED_MIME[$mime] ?? 'jpg';
        $renamed = $tmp . '.' . $ext;
        rename($tmp, $renamed);

        $result = $this->cloudinary->upload($renamed, [
            'public_id' => $this->slugify($title) . '-' . bin2hex(random_bytes(4)),
            'tags' => 'dailymonitor,news,imported',
            'context' => 'source=' . $sourceUrl . '|credit=' . $credit,
        ]);
        @unlink($renamed);

        if (!$result['ok']) {
            return $result;
        }

        $data = $result['data'];
        $stmt = $this->pdo->prepare("INSERT INTO media
            (uuid, filename, file_path, file_url, file_type, file_size, width, height, alt_text, caption, credit, source_url, uploaded_by, created_at, updated_at)
            VALUES (?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?, NULL, NOW(), NOW())");
        $stmt->execute([
            $this->uuid(),
            $data['public_id'] . '.' . ($data['format'] ?? $ext),
            $data['public_id'],
            $data['secure_url'],
            'image/' . ($data['format'] ?? $ext),
            (int)($data['bytes'] ?? 0),
            (int)($data['width'] ?? 0),
            (int)($data['height'] ?? 0),
            $title,
            null,
            $credit,
            $sourceUrl,
        ]);

        return [
            'ok' => true,
            'id' => (int)$this->pdo->lastInsertId(),
            'url' => $data['secure_url'],
            'public_id' => $data['public_id'],
        ];
    }

    public function attachToArticle(int $articleId, int $mediaId, int $position = 0): void
    {
        $stmt = $this->pdo->prepare("INSERT INTO article_media (uuid, article_id, media_id, position, created_at) VALUES (?, ?, ?, ?, NOW())");
        $stmt->execute([$this->uuid(), $articleId, $mediaId, $position]);
    }

    public function setFeaturedImage(int $articleId, int $mediaId, string $url): void
    {
        $stmt = $this->pdo->prepare("UPDATE articles SET featured_image_id = ?, featured_image_url = ?, updated_at = NOW() WHERE id = ?");
        $stmt->execute([$mediaId, $url, $articleId]);
    }

    private function uuid(): string
    {
        return sprintf(
            '%04x%04x-%04x-%04x-%04x-%04x%04x%04x',
            mt_rand(0, 0xffff), mt_rand(0, 0xffff), mt_rand(0, 0xffff),
            mt_rand(0, 0x0fff) | 0x4000, mt_rand(0, 0x3fff) | 0x8000,
            mt_rand(0, 0xffff), mt_rand(0, 0xffff), mt_rand(0, 0xffff)
        );
    }
}
