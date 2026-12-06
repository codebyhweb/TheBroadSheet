<?php

namespace app\services;

use core\Application;
use core\Auth;

class AuditService
{
    public static function log(string $action, ?string $targetType = null, ?string $targetUuid = null, array $details = []): void
    {
        try {
            $user = Auth::user();

            foreach (['password', 'password_confirm', 'token', '_token', 'api_key', 'secret', 'session'] as $key) {
                unset($details[$key]);
            }

            Application::$app->db->pdo->prepare(
                'INSERT INTO audit_logs (uuid, user_id, action, target_type, target_uuid, details, ip_address, user_agent, created_at)
                 VALUES (?, ?, ?, ?, ?, ?, ?, ?, NOW())'
            )->execute([
                bin2hex(random_bytes(16)),
                $user ? (int)$user->id : null,
                mb_substr($action, 0, 100),
                $targetType ? mb_substr($targetType, 0, 100) : null,
                $targetUuid ? mb_substr($targetUuid, 0, 36) : null,
                $details ? json_encode($details, JSON_UNESCAPED_SLASHES | JSON_UNESCAPED_UNICODE) : null,
                substr($_SERVER['REMOTE_ADDR'] ?? '', 0, 45),
                substr($_SERVER['HTTP_USER_AGENT'] ?? '', 0, 255),
            ]);
        } catch (\Throwable $e) {
        }
    }

    public static function recent(int $limit = 50): array
    {
        return Application::$app->db->pdo->query("
            SELECT al.*, u.username, u.first_name, u.last_name
            FROM audit_logs al
            LEFT JOIN users u ON u.id = al.user_id
            ORDER BY al.id DESC LIMIT " . max(1, $limit)
        )->fetchAll(\PDO::FETCH_ASSOC);
    }

    public static function search(array $filters = [], int $limit = 100): array
    {
        $where = ['1=1'];
        $params = [];

        if (!empty($filters['action'])) {
            $where[] = 'al.action LIKE ?';
            $params[] = '%' . $filters['action'] . '%';
        }
        if (!empty($filters['user_id'])) {
            $where[] = 'al.user_id = ?';
            $params[] = (int)$filters['user_id'];
        }
        if (!empty($filters['target_type'])) {
            $where[] = 'al.target_type = ?';
            $params[] = $filters['target_type'];
        }

        $stmt = Application::$app->db->pdo->prepare("
            SELECT al.*, u.username, u.first_name, u.last_name
            FROM audit_logs al
            LEFT JOIN users u ON u.id = al.user_id
            WHERE " . implode(' AND ', $where) . "
            ORDER BY al.id DESC LIMIT " . max(1, $limit)
        );
        $stmt->execute($params);
        return $stmt->fetchAll(\PDO::FETCH_ASSOC);
    }
}
