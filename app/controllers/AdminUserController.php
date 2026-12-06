<?php

namespace app\controllers;

use app\services\AuditService;
use core\Access;
use core\Application;
use core\Controller;
use core\Request;
use PDO;

class AdminUserController extends Controller
{
    public string $layout = 'admin';

    protected function pdo(): PDO
    {
        return Application::$app->db->pdo;
    }

    protected function guard(string $permission = 'users.view'): void
    {
        Access::requireAdmin();
        Access::require($permission);
    }

    protected function redirect(string $path, string $message = '', string $kind = 'success'): void
    {
        if ($message !== '') {
            Application::$app->session->set('flash', ['message' => $message, 'kind' => $kind]);
        }
        header('Location: ' . $path, true, 303);
        exit;
    }

    protected function pullFlash(): ?array
    {
        $flash = Application::$app->session->get('flash');
        if ($flash) {
            Application::$app->session->remove('flash');
        }
        return $flash ?: null;
    }

    protected function view(string $view, array $params = [])
    {
        $params['flash'] = $params['flash'] ?? $this->pullFlash();
        return $this->render($view, $params);
    }

    protected function roles(): array
    {
        return $this->pdo()->query('SELECT id, slug, name FROM roles ORDER BY id')->fetchAll(PDO::FETCH_ASSOC);
    }

    protected function roleFor(int $userId): string
    {
        $stmt = $this->pdo()->prepare('SELECT r.slug FROM user_roles ur JOIN roles r ON r.id = ur.role_id WHERE ur.user_id = ? ORDER BY r.id LIMIT 1');
        $stmt->execute([$userId]);
        return (string)($stmt->fetchColumn() ?: 'writer');
    }

    protected function syncRole(int $userId, string $roleSlug): void
    {
        $stmt = $this->pdo()->prepare('SELECT id FROM roles WHERE slug = ? LIMIT 1');
        $stmt->execute([$roleSlug]);
        $roleId = $stmt->fetchColumn();
        if (!$roleId) {
            return;
        }
        $this->pdo()->prepare('DELETE FROM user_roles WHERE user_id = ?')->execute([$userId]);
        $this->pdo()->prepare('INSERT INTO user_roles (uuid, user_id, role_id, created_at) VALUES (?,?,?,NOW())')
            ->execute([bin2hex(random_bytes(16)), $userId, (int)$roleId]);
    }

    public function index(Request $request)
    {
        $this->guard();

        $q = trim((string)($_GET['q'] ?? ''));
        $role = trim((string)($_GET['role'] ?? ''));

        $where = ['u.deleted_at IS NULL'];
        $params = [];

        if ($q !== '') {
            $where[] = '(u.first_name LIKE ? OR u.last_name LIKE ? OR u.username LIKE ? OR u.email LIKE ?)';
            $like = '%' . $q . '%';
            array_push($params, $like, $like, $like, $like);
        }
        if ($role !== '') {
            $where[] = 'EXISTS (SELECT 1 FROM user_roles ur JOIN roles r ON r.id = ur.role_id WHERE ur.user_id = u.id AND r.slug = ?)';
            $params[] = $role;
        }

        $stmt = $this->pdo()->prepare('
            SELECT u.*,
                   (SELECT r.slug FROM user_roles ur JOIN roles r ON r.id = ur.role_id WHERE ur.user_id = u.id ORDER BY r.id LIMIT 1) AS role_slug
            FROM users u
            WHERE ' . implode(' AND ', $where) . '
            ORDER BY u.id ASC
        ');
        $stmt->execute($params);

        return $this->view('admin/users/index', [
            'adminTitle' => 'Users',
            'adminAction' => Access::can('users.manage')
                ? '<a href="/managedm/users/create" class="inline-block bg-navy px-4 py-2 text-[12px] font-bold uppercase tracking-[0.08em] text-white transition hover:bg-gold-deep">New User</a>'
                : '',
            'users' => $stmt->fetchAll(PDO::FETCH_ASSOC),
            'q' => $q,
            'role' => $role,
        ]);
    }

    public function form(Request $request, ?string $uuid = null)
    {
        $this->guard('users.manage');

        $user = null;
        if ($uuid !== null) {
            $stmt = $this->pdo()->prepare('SELECT * FROM users WHERE uuid = ? LIMIT 1');
            $stmt->execute([$uuid]);
            $user = $stmt->fetch(PDO::FETCH_ASSOC);
            if (!$user) {
                return $this->view('admin/errors/404', ['adminTitle' => 'Not found', 'message' => 'User not found.']);
            }
            $user['role'] = $this->roleFor((int)$user['id']);
        }

        return $this->view('admin/users/form', [
            'adminTitle' => $user ? 'Edit User' : 'New User',
            'user' => $user,
            'roles' => $this->roles(),
        ]);
    }

    public function save(Request $request, ?string $uuid = null)
    {
        $this->guard('users.manage');

        if (!csrf_valid()) {
            $this->redirect('/managedm/users', 'Your session expired.', 'error');
        }

        $pdo = $this->pdo();

        $displayName = trim((string)($_POST['display_name'] ?? ''));
        $username = trim((string)($_POST['username'] ?? ''));
        $email = trim((string)($_POST['email'] ?? ''));
        $bio = trim((string)($_POST['bio'] ?? ''));
        $role = trim((string)($_POST['role'] ?? 'writer'));
        $password = (string)($_POST['password'] ?? '');
        $isActive = isset($_POST['is_active']) ? 1 : 0;
        $back = $uuid !== null ? '/managedm/users/edit/' . $uuid : '/managedm/users/create';

        if ($displayName === '' || $username === '' || $email === '') {
            $this->redirect($back, 'Display name, username and email are required.', 'error');
        }
        if (!filter_var($email, FILTER_VALIDATE_EMAIL)) {
            $this->redirect($back, 'That email address is not valid.', 'error');
        }

        $validRoles = array_column($this->roles(), 'slug');
        if (!in_array($role, $validRoles, true)) {
            $role = 'writer';
        }

        if ($uuid === null && strlen($password) < 10) {
            $this->redirect($back, 'Passwords must be at least 10 characters.', 'error');
        }
        if ($password !== '' && strlen($password) < 10) {
            $this->redirect($back, 'Passwords must be at least 10 characters.', 'error');
        }

        $parts = preg_split('/\s+/', $displayName) ?: [$displayName];
        $firstName = (string)array_shift($parts);
        $lastName = trim(implode(' ', $parts));

        $dupeCheck = $pdo->prepare('SELECT id FROM users WHERE (username = ? OR email = ?)' . ($uuid !== null ? ' AND uuid <> ?' : '') . ' LIMIT 1');
        $dupeParams = [$username, $email];
        if ($uuid !== null) {
            $dupeParams[] = $uuid;
        }
        $dupeCheck->execute($dupeParams);
        if ($dupeCheck->fetchColumn()) {
            $this->redirect($back, 'That username or email is already taken.', 'error');
        }

        if ($uuid !== null) {
            $findId = $pdo->prepare('SELECT id FROM users WHERE uuid = ? LIMIT 1');
            $findId->execute([$uuid]);
            $userId = (int)$findId->fetchColumn();

            if ($userId <= 0) {
                $this->redirect('/managedm/users', 'User not found.', 'error');
            }

            $sql = 'UPDATE users SET first_name = ?, last_name = ?, username = ?, email = ?, bio = ?, status = ?, updated_at = NOW()';
            $params = [$firstName, $lastName, $username, $email, $bio ?: null, $isActive];

            if ($password !== '') {
                $sql .= ', password = ?';
                $params[] = password_hash($password, PASSWORD_DEFAULT);
            }

            $sql .= ' WHERE id = ?';
            $params[] = $userId;
            $pdo->prepare($sql)->execute($params);

            $this->syncRole($userId, $role);
            AuditService::log('user.updated', 'user', $uuid, ['role' => $role]);
            $this->redirect('/managedm/users/edit/' . $uuid, 'User saved.');
        }

        $pdo->prepare('INSERT INTO users (uuid, first_name, last_name, username, email, bio, status, password, created_at, updated_at) VALUES (?,?,?,?,?,?,?,?,NOW(),NOW())')
            ->execute([
                bin2hex(random_bytes(16)), $firstName, $lastName, $username, $email,
                $bio ?: null, $isActive, password_hash($password, PASSWORD_DEFAULT),
            ]);

        $this->syncRole((int)$pdo->lastInsertId(), $role);
        AuditService::log('user.created', 'user', null, ['username' => $username, 'role' => $role]);
        $this->redirect('/managedm/users', 'User created.');
    }

    public function toggle(Request $request, string $uuid)
    {
        $this->guard('users.manage');

        if (!csrf_valid()) {
            $this->redirect('/managedm/users', 'Your session expired.', 'error');
        }

        $pdo = $this->pdo();
        $stmt = $pdo->prepare('SELECT id, status FROM users WHERE uuid = ? AND deleted_at IS NULL LIMIT 1');
        $stmt->execute([$uuid]);
        $row = $stmt->fetch(PDO::FETCH_ASSOC);

        if (!$row) {
            $this->redirect('/managedm/users', 'User not found.', 'error');
        }

        $id = (int)$row['id'];
        $status = $row['status'];

        if ((int)$status === 1 && $this->roleFor($id) === 'admin') {
            $admins = (int)$pdo->query("SELECT COUNT(*) FROM users u JOIN user_roles ur ON ur.user_id = u.id JOIN roles r ON r.id = ur.role_id WHERE r.slug = 'admin' AND u.status = 1 AND u.deleted_at IS NULL")->fetchColumn();
            if ($admins <= 1) {
                $this->redirect('/managedm/users', 'You cannot disable the last active administrator.', 'error');
            }
        }

        $pdo->prepare('UPDATE users SET status = 1 - status, updated_at = NOW() WHERE id = ?')->execute([$id]);
        AuditService::log('user.toggled', 'user', $uuid);
        $this->redirect('/managedm/users', 'Account status changed.');
    }
}
