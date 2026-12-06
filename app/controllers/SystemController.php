<?php

namespace app\controllers;

use app\services\AuditService;
use core\Access;
use core\Application;
use core\Controller;
use core\Logger;
use core\Request;

class SystemController extends Controller
{
    public string $layout = 'system';

    private function guard(): void
    {
        Access::requireAdmin();
        Access::require('settings.manage');
    }

    private function redirect(string $path, string $message = '', string $kind = 'success'): void
    {
        if ($message !== '') {
            Application::$app->session->set('migrate_notice', ['message' => $message, 'kind' => $kind]);
        }
        header('Location: ' . $path, true, 303);
        exit;
    }

    public function migrate()
    {
        $this->guard();
        $db = Application::$app->db;
        $session = Application::$app->session;

        $notice = $session->get('migrate_notice');
        if ($notice) {
            $session->remove('migrate_notice');
        }

        try {
            $pending = $db->pendingMigrations();
            $applied = $db->appliedMigrations();
        } catch (\Throwable $e) {
            Logger::error('Migration page failed: ' . $e->getMessage() . ' in ' . $e->getFile() . ':' . $e->getLine());
            $pending = [];
            $applied = [];
            $notice = ['message' => 'Could not read the migrations table: ' . $e->getMessage(), 'kind' => 'error'];
        }

        return $this->render('admin/system/migrate', [
            'pageTitle' => 'Database Migrations',
            'notice' => $notice ?: null,
            'pending' => $pending,
            'applied' => $applied,
        ]);
    }

    public function migrateRun(Request $request)
    {
        $this->guard();

        if (!csrf_valid()) {
            $this->redirect('/system/migrate', 'Your session expired. Please try again.', 'error');
        }

        $db = Application::$app->db;
        $applied = [];

        try {
            $applied = $db->runPendingMigrations();
        } catch (\Throwable $e) {
            AuditService::log('system.migration_failed', 'system', null, ['error' => $e->getMessage()]);
            $this->redirect('/system/migrate', 'Migration failed: ' . $e->getMessage(), 'error');
        }

        AuditService::log('system.migration_run', 'system', null, ['applied' => $applied]);

        $this->redirect(
            '/system/migrate',
            $applied ? count($applied) . ' migration(s) applied.' : 'Nothing to migrate. Database is up to date.'
        );
    }
}
