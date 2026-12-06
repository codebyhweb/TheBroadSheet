<?php

namespace core;

use app\models\User;

class Access
{
    private static ?array $cache = null;

    public static function permissionsFor(?User $user): array
    {
        if (!$user) {
            return [];
        }

        if (self::$cache !== null) {
            return self::$cache;
        }

        try {
            $stmt = Application::$app->db->pdo->prepare("
                SELECT DISTINCT p.slug
                FROM user_roles ur
                JOIN role_permissions rp ON rp.role_id = ur.role_id
                JOIN permissions p ON p.id = rp.permission_id
                WHERE ur.user_id = ?
            ");
            $stmt->execute([(int)$user->id]);
            self::$cache = $stmt->fetchAll(\PDO::FETCH_COLUMN) ?: [];
        } catch (\Throwable $e) {
            self::$cache = [];
        }

        return self::$cache;
    }

    public static function rolesFor(?User $user): array
    {
        if (!$user) {
            return [];
        }

        try {
            $stmt = Application::$app->db->pdo->prepare("
                SELECT r.slug FROM user_roles ur
                JOIN roles r ON r.id = ur.role_id
                WHERE ur.user_id = ?
            ");
            $stmt->execute([(int)$user->id]);
            return $stmt->fetchAll(\PDO::FETCH_COLUMN) ?: [];
        } catch (\Throwable $e) {
            return [];
        }
    }

    public static function can(string $permission): bool
    {
        $user = Auth::user();
        if (!$user) {
            return false;
        }

        if ((int)$user->status !== 1) {
            return false;
        }

        return in_array($permission, self::permissionsFor($user), true);
    }

    public static function canAny(array $permissions): bool
    {
        foreach ($permissions as $permission) {
            if (self::can($permission)) {
                return true;
            }
        }
        return false;
    }

    public static function require(string $permission): void
    {
        if (!self::can($permission)) {
            self::deny('You do not have permission to perform that action.');
        }
    }

    public static function requireAdmin(): void
    {
        if (!Auth::user()) {
            header('Location: /managedm/login', true, 302);
            exit;
        }

        if ((int)Auth::user()->status !== 1) {
            Auth::logout();
            header('Location: /managedm/login?inactive=1', true, 302);
            exit;
        }
    }

    public static function deny(string $message = 'Access denied.'): void
    {
        http_response_code(403);
        $controller = Application::$app->controller;
        if ($controller) {
            $controller->setLayout('admin');
            echo $controller->render('admin/errors/403', ['message' => $message]);
            exit;
        }
        echo $message;
        exit;
    }

    public static function flush(): void
    {
        self::$cache = null;
    }
}
