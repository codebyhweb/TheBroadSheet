<?php

namespace app\services;

use core\Application;
use PDO;

class RedirectService
{
    private PDO $pdo;

    public function __construct()
    {
        $this->pdo = Application::$app->db->pdo;
    }

    public static function pathFor(string $categorySlug, string $articleSlug): string
    {
        return '/' . trim($categorySlug, '/') . '/' . trim($articleSlug, '/');
    }

    public function record(string $fromPath, string $toPath): void
    {
        $fromPath = '/' . ltrim(trim($fromPath), '/');
        $toPath = '/' . ltrim(trim($toPath), '/');

        if ($fromPath === $toPath || $fromPath === '/' || $toPath === '') {
            return;
        }

        try {
            $existing = $this->pdo->prepare('SELECT id FROM redirects WHERE source_path = ? LIMIT 1');
            $existing->execute([$fromPath]);

            if ($existing->fetchColumn()) {
                $this->pdo->prepare("UPDATE redirects SET target_path = ?, status_code = 301, updated_at = NOW() WHERE source_path = ?")
                    ->execute([$toPath, $fromPath]);
                return;
            }

            $this->pdo->prepare("INSERT INTO redirects (uuid, source_path, target_path, status_code) VALUES (?, ?, ?, 301)")
                ->execute([bin2hex(random_bytes(16)), $fromPath, $toPath]);
        } catch (\Throwable $e) {
        }
    }

    public function resolve(string $path): ?array
    {
        $stmt = $this->pdo->prepare('SELECT target_path, status_code FROM redirects WHERE source_path = ? LIMIT 1');
        $stmt->execute(['/' . ltrim($path, '/')]);
        $row = $stmt->fetch(PDO::FETCH_ASSOC);

        if (!$row) {
            return null;
        }

        try {
            $this->pdo->prepare('UPDATE redirects SET hits = hits + 1 WHERE source_path = ?')->execute(['/' . ltrim($path, '/')]);
        } catch (\Throwable $e) {
        }

        return $row;
    }

    public function all(int $limit = 200): array
    {
        return $this->pdo->query(
            'SELECT * FROM redirects ORDER BY created_at DESC LIMIT ' . (int)$limit
        )->fetchAll(PDO::FETCH_ASSOC);
    }

    public function delete(int $id): void
    {
        $this->pdo->prepare('DELETE FROM redirects WHERE id = ?')->execute([$id]);
    }
}
