<?php

namespace core\middlewares;

use core\Access;
use core\Auth;

class AdminAuthMiddleware
{
    public array $except = [];
    public string $loginPath = '/managedm/login';

    public function __construct(array $except = [], string $loginPath = '/managedm/login')
    {
        $this->except = $except;
        $this->loginPath = $loginPath;
    }

    public function execute()
    {
        $path = parse_url($_SERVER['REQUEST_URI'] ?? '/', PHP_URL_PATH) ?: '/';

        foreach ($this->except as $skip) {
            if ($path === $skip) {
                return;
            }
        }

        $user = Auth::user();

        if (!$user) {
            $target = $path !== '/' && $path !== $this->loginPath
                ? $this->loginPath . '?next=' . rawurlencode($path)
                : $this->loginPath;
            header('Location: ' . $target, true, 302);
            exit;
        }

        if ((int)$user->status !== 1) {
            Auth::logout();
            Access::flush();
            header('Location: ' . $this->loginPath . '?inactive=1', true, 302);
            exit;
        }

        Access::flush();
    }
}
