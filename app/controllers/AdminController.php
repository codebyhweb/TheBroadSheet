<?php

namespace app\controllers;

use app\models\Taxonomy;
use app\models\User;
use app\services\AuditService;
use core\Access;
use core\Application;
use core\Auth;
use core\Controller;
use core\Logger;
use core\Request;
use core\Sanitizer;
use PDO;

class AdminController extends Controller
{
    public string $layout = 'admin';

    private function pdo(): PDO
    {
        return Application::$app->db->pdo;
    }

    private function guard(string $permission = ''): void
    {
        Access::requireAdmin();
        if ($permission !== '') {
            Access::require($permission);
        }
    }

    private function canManageAnyArticle(): bool
    {
        return Access::can('articles.edit_any');
    }

    private function articleOwnedBy(int $authorId): bool
    {
        $user = Auth::user();
        return $user !== null && (int)$user->id === $authorId;
    }

    private function canEditArticleRow(array $article): bool
    {
        return $this->canManageAnyArticle() || $this->articleOwnedBy((int)($article['author_id'] ?? 0));
    }

    private function denyArticleAccess()
    {
        http_response_code(403);
        return $this->adminRender('admin/errors/404', [
            'adminTitle' => 'Not allowed',
            'message' => 'You can only edit articles you created.',
        ]);
    }

    private function adminRender(string $view, array $params = [])
    {
        $params['flash'] = $params['flash'] ?? null;
        return $this->render($view, $params);
    }

    private function redirect(string $path, string $message = '', string $kind = 'success'): void
    {
        if ($message !== '') {
            Application::$app->session->set('flash', ['message' => $message, 'kind' => $kind]);
        }
        header('Location: ' . $path, true, 303);
        exit;
    }

    private function pullFlash(): ?array
    {
        $flash = Application::$app->session->get('flash');
        if ($flash) {
            Application::$app->session->remove('flash');
        }
        return $flash ?: null;
    }

    public function login(Request $request)
    {
        if (Auth::user()) {
            header('Location: /managedm/dashboard', true, 302);
            exit;
        }

        $error = null;
        $next = $this->safeNext((string)($_GET['next'] ?? $_POST['next'] ?? ''));

        if ($request->isPost()) {
            if (!csrf_valid()) {
                $error = 'Your session expired. Please try again.';
            } elseif ($this->throttled()) {
                $error = 'Too many attempts. Please wait a few minutes and try again.';
                AuditService::log('auth.login_throttled', 'user', null, ['ip' => $_SERVER['REMOTE_ADDR'] ?? '']);
            } else {
                $email = trim((string)($_POST['email'] ?? ''));
                $password = (string)($_POST['password'] ?? '');

                if (Auth::attempt($email, $password)) {
                    $user = Auth::user();
                    if ((int)$user->status !== 1) {
                        Auth::logout();
                        AuditService::log('auth.login_blocked', 'user', $user->uuid, ['reason' => 'inactive']);
                        $error = 'This account is deactivated. Contact an administrator.';
                    } else {
                        $this->clearThrottle();
                        session_regenerate_id(true);
                        AuditService::log('auth.login', 'user', $user->uuid, ['ip' => $_SERVER['REMOTE_ADDR'] ?? '']);
                        header('Location: ' . ($next ?: '/managedm/dashboard'), true, 302);
                        exit;
                    }
                } else {
                    $this->recordFailure();
                    AuditService::log('auth.login_failed', 'user', null, ['email' => $email, 'ip' => $_SERVER['REMOTE_ADDR'] ?? '']);
                    $error = 'Those credentials do not match our records.';
                }
            }
        }

        $this->setLayout('auth');
        return $this->render('admin/auth/login', [
            'error' => $error,
            'inactive' => isset($_GET['inactive']),
            'next' => $next,
        ]);
    }

    private function throttleKey(): string
    {
        return 'login_' . md5(($_SERVER['REMOTE_ADDR'] ?? 'cli') . '|' . strtolower(trim((string)($_POST['email'] ?? ''))));
    }

    private function throttleFile(): string
    {
        $dir = Application::$ROOT_DIR . '/storage/cache';
        if (!is_dir($dir)) {
            @mkdir($dir, 0775, true);
        }
        return $dir . '/throttle-' . $this->throttleKey() . '.json';
    }

    private function throttled(): bool
    {
        $file = $this->throttleFile();
        if (!is_file($file)) {
            return false;
        }
        $data = json_decode((string)@file_get_contents($file), true);
        if (!is_array($data)) {
            return false;
        }
        if ((int)($data['count'] ?? 0) < 5) {
            return false;
        }
        return (time() - (int)($data['first'] ?? 0)) < 900;
    }

    private function recordFailure(): void
    {
        $file = $this->throttleFile();
        $data = is_file($file) ? json_decode((string)@file_get_contents($file), true) : null;
        if (!is_array($data) || (time() - (int)($data['first'] ?? 0)) >= 900) {
            $data = ['count' => 0, 'first' => time()];
        }
        $data['count'] = (int)$data['count'] + 1;
        $data['last'] = time();
        @file_put_contents($file, json_encode($data), LOCK_EX);
    }

    private function clearThrottle(): void
    {
        @unlink($this->throttleFile());
    }

    private function safeNext(string $next): string
    {
        if ($next === '' || !str_starts_with($next, '/') || str_starts_with($next, '//')) {
            return '';
        }
        if (!str_starts_with($next, '/managedm')) {
            return '';
        }
        return $next;
    }

    public function logout()
    {
        if (!csrf_valid()) {
            header('Location: /managedm/dashboard', true, 303);
            exit;
        }

        $user = Auth::user();
        if ($user) {
            AuditService::log('auth.logout', 'user', $user->uuid);
        }
        Auth::logout();
        session_regenerate_id(true);
        header('Location: /managedm/login', true, 302);
        exit;
    }

    public function index()
    {
        $this->guard();
        $pdo = $this->pdo();

        $counts = [];
        foreach (['published', 'draft', 'submitted', 'scheduled', 'archived', 'rejected'] as $status) {
            $stmt = $pdo->prepare('SELECT COUNT(*) FROM articles WHERE status = ? AND deleted_at IS NULL');
            $stmt->execute([$status]);
            $counts[$status] = (int)$stmt->fetchColumn();
        }

        $counts['breaking'] = (int)$pdo->query("
            SELECT COUNT(*) FROM breaking_news
            WHERE is_active = 1 AND (expires_at IS NULL OR expires_at >= NOW())
        ")->fetchColumn();

        $counts['views'] = (int)$pdo->query('SELECT COALESCE(SUM(view_count), 0) FROM articles WHERE deleted_at IS NULL')->fetchColumn();
        $counts['subscribers'] = (int)$pdo->query("SELECT COUNT(*) FROM newsletter_subscribers WHERE status = 'subscribed'")->fetchColumn();
        $counts['contact_unread'] = (int)$pdo->query("SELECT COUNT(*) FROM contact_submissions WHERE status = 'unread'")->fetchColumn();

        $recentArticles = $this->pdo()->query("
            SELECT a.id, a.title, a.slug, a.status, a.published_at, a.created_at, a.updated_at, c.name AS category_name
            FROM articles a
            LEFT JOIN categories c ON c.id = a.primary_category_id
            WHERE a.deleted_at IS NULL
            ORDER BY COALESCE(a.published_at, a.created_at) DESC, a.id DESC LIMIT 8
        ")->fetchAll(PDO::FETCH_ASSOC);

        $recentCorrections = $this->pdo()->query("
            SELECT id, title, slug, correction_note, updated_at
            FROM articles
            WHERE correction_note IS NOT NULL AND correction_note != '' AND deleted_at IS NULL
            ORDER BY updated_at DESC LIMIT 5
        ")->fetchAll(PDO::FETCH_ASSOC);

        $audit = AuditService::recent(8);

        return $this->adminRender('admin/index', [
            'adminTitle' => 'Overview',
            'counts' => $counts,
            'recentArticles' => $recentArticles,
            'recentCorrections' => $recentCorrections,
            'audit' => $audit,
            'flash' => $this->pullFlash(),
        ]);
    }

    public function articles(Request $request)
    {
        $this->guard('articles.view');
        $pdo = $this->pdo();

        $status = trim((string)($_GET['status'] ?? ''));
        $categoryId = (int)($_GET['category'] ?? 0);
        $term = trim((string)($_GET['q'] ?? ''));
        $page = max(1, (int)($_GET['page'] ?? 1));
        $perPage = 20;

        $where = ['a.deleted_at IS NULL'];
        $params = [];

        if (!$this->canManageAnyArticle()) {
            $where[] = 'a.author_id = ?';
            $params[] = (int)Auth::user()->id;
        }

        if ($status !== '' && isset(Taxonomy::STATUSES[$status])) {
            $where[] = 'a.status = ?';
            $params[] = $status;
        }
        if ($categoryId > 0) {
            $where[] = 'a.primary_category_id = ?';
            $params[] = $categoryId;
        }
        if ($term !== '') {
            $where[] = '(a.title LIKE ? OR a.slug LIKE ?)';
            $params[] = '%' . $term . '%';
            $params[] = '%' . $term . '%';
        }

        $whereSql = implode(' AND ', $where);

        $count = $pdo->prepare("SELECT COUNT(*) FROM articles a WHERE $whereSql");
        $count->execute($params);
        $total = (int)$count->fetchColumn();

        $totalPages = max(1, (int)ceil($total / $perPage));
        $page = min($page, $totalPages);
        $offset = ($page - 1) * $perPage;

        $stmt = $pdo->prepare("
            SELECT a.*, c.name AS category_name, u.username, u.first_name, u.last_name
            FROM articles a
            LEFT JOIN categories c ON c.id = a.primary_category_id
            LEFT JOIN users u ON u.id = a.author_id
            WHERE $whereSql
            ORDER BY COALESCE(a.published_at, a.created_at) DESC, a.id DESC
            LIMIT $perPage OFFSET $offset
        ");
        $stmt->execute($params);

        $categories = $pdo->query("SELECT id, name FROM categories WHERE status = 'active' ORDER BY display_order")->fetchAll(PDO::FETCH_ASSOC);

        $adminAction = Access::can('articles.create')
            ? '<a href="/managedm/articles/create" class="inline-block bg-navy px-4 py-2 text-[12px] font-bold uppercase tracking-[0.08em] text-white transition hover:bg-gold-deep">New Article</a>'
            : '';

        return $this->adminRender('admin/articles/index', [
            'adminTitle' => 'Articles',
            'adminAction' => $adminAction,
            'articles' => $stmt->fetchAll(PDO::FETCH_ASSOC),
            'categories' => $categories,
            'statuses' => Taxonomy::STATUSES,
            'filters' => ['status' => $status, 'category' => $categoryId, 'q' => $term],
            'page' => $page,
            'perPage' => $perPage,
            'totalPages' => $totalPages,
            'total' => $total,
            'flash' => $this->pullFlash(),
        ]);
    }

    private function seoTitle(string $title, string $excerpt): string
    {
        $candidate = trim($title) !== '' ? trim($title) : trim($excerpt);
        $candidate = preg_replace('/\s+/u', ' ', $candidate) ?? $candidate;

        if (mb_strlen($candidate, 'UTF-8') > 65) {
            $candidate = rtrim(mb_substr($candidate, 0, 62, 'UTF-8'), " ,.;:-") . '…';
        }

        return mb_substr($candidate, 0, 255, 'UTF-8');
    }

    private function seoDescription(string $excerpt, string $plainBody): string
    {
        $source = trim($excerpt) !== '' ? trim($excerpt) : trim($plainBody);
        $source = preg_replace('/\s+/u', ' ', $source) ?? '';

        if ($source === '') {
            return '';
        }

        if (mb_strlen($source, 'UTF-8') > 160) {
            $cut = mb_substr($source, 0, 157, 'UTF-8');
            $lastSpace = mb_strrpos($cut, ' ', 0, 'UTF-8');
            if ($lastSpace !== false && $lastSpace > 120) {
                $cut = mb_substr($cut, 0, $lastSpace, 'UTF-8');
            }
            $source = rtrim($cut, " ,.;:-") . '…';
        }

        return $source;
    }

    public function articleForm(Request $request, ?string $uuid = null)
    {
        $this->guard($uuid ? 'articles.edit' : 'articles.create');
        $pdo = $this->pdo();

        $article = null;
        if ($uuid) {
            $stmt = $pdo->prepare('SELECT * FROM articles WHERE uuid = ? AND deleted_at IS NULL LIMIT 1');
            $stmt->execute([$uuid]);
            $article = $stmt->fetch(PDO::FETCH_ASSOC);
            if (!$article) {
                http_response_code(404);
                return $this->adminRender('admin/errors/404', ['adminTitle' => 'Not found', 'message' => 'That article does not exist.']);
            }
            if (!$this->canEditArticleRow($article)) {
                return $this->denyArticleAccess();
            }
        }

        $categories = $pdo->query("SELECT id, name FROM categories WHERE status = 'active' ORDER BY display_order")->fetchAll(PDO::FETCH_ASSOC);

        $selectedCategoryIds = [];
        if ($article) {
            $stmt = $pdo->prepare('SELECT category_id FROM article_categories WHERE article_id = ?');
            $stmt->execute([(int)$article['id']]);
            $selectedCategoryIds = array_map('intval', $stmt->fetchAll(PDO::FETCH_COLUMN));
        }

        $tagList = $pdo->query('SELECT name FROM tags ORDER BY name LIMIT 200')->fetchAll(PDO::FETCH_COLUMN);
        $articleTags = [];
        if ($article) {
            $stmt = $pdo->prepare('SELECT t.name FROM tags t JOIN article_tags at ON at.tag_id = t.id WHERE at.article_id = ?');
            $stmt->execute([(int)$article['id']]);
            $articleTags = $stmt->fetchAll(PDO::FETCH_COLUMN);
        }

        $revisions = [];
        if ($article) {
            $stmt = $pdo->prepare('SELECT id, title, change_summary, created_at FROM article_revisions WHERE article_id = ? ORDER BY id DESC LIMIT 20');
            $stmt->execute([(int)$article['id']]);
            $revisions = $stmt->fetchAll(PDO::FETCH_ASSOC);
        }

        return $this->adminRender('admin/articles/form', [
            'adminTitle' => $article ? 'Edit Article' : 'New Article',
            'article' => $article,
            'categories' => $categories,
            'selectedCategoryIds' => $selectedCategoryIds,
            'tagList' => $tagList,
            'articleTags' => $articleTags,
            'revisions' => $revisions,
            'contentTypes' => Taxonomy::CONTENT_TYPES,
            'statuses' => Taxonomy::STATUSES,
            'flash' => $this->pullFlash(),
        ]);
    }

    public function articleSave(Request $request, ?string $uuid = null)
    {
        $this->guard($uuid ? 'articles.edit' : 'articles.create');

        if (!csrf_valid()) {
            $this->redirect('/managedm/articles', 'Your session expired. Please try again.', 'error');
        }

        $backTo = $uuid ? '/managedm/articles/edit/' . $uuid : '/managedm/articles/create';

        try {
            return $this->saveArticle($uuid, $backTo);
        } catch (\Throwable $e) {
            Logger::error('Article save failed: ' . $e->getMessage() . ' in ' . $e->getFile() . ':' . $e->getLine());
            $this->redirect($backTo, 'Could not save the article: ' . $e->getMessage(), 'error');
        }
    }

    private function saveArticle(?string $uuid, string $backTo)
    {
        $pdo = $this->pdo();

        if ($uuid) {
            $ownerStmt = $pdo->prepare('SELECT author_id FROM articles WHERE uuid = ? AND deleted_at IS NULL LIMIT 1');
            $ownerStmt->execute([$uuid]);
            $ownerRow = $ownerStmt->fetch(PDO::FETCH_ASSOC);
            if ($ownerRow && !$this->canEditArticleRow($ownerRow)) {
                $this->redirect('/managedm/articles', 'You can only edit articles you created.', 'error');
            }
        }

        $title = trim((string)($_POST['title'] ?? ''));
        $slug = trim((string)($_POST['slug'] ?? ''));
        $body = (string)($_POST['body'] ?? '');
        $excerpt = trim((string)($_POST['excerpt'] ?? ''));
        $categoryId = (int)($_POST['primary_category_id'] ?? 0);
        $contentType = trim((string)($_POST['content_type'] ?? 'standard'));
        $status = trim((string)($_POST['status'] ?? 'draft'));

        if ($title === '' || $categoryId <= 0) {
            $this->redirect($backTo, 'A headline and primary category are required.', 'error');
        }

        if (!isset(Taxonomy::CONTENT_TYPES[$contentType])) {
            $contentType = 'standard';
        }
        if (!isset(Taxonomy::STATUSES[$status])) {
            $status = 'draft';
        }

        if ($status === 'published' && !Access::can('articles.publish')) {
            $status = 'submitted';
        }

        $requestedSlug = trim((string)($_POST['slug'] ?? ''));

        $existingSlug = null;
        if ($uuid) {
            $slugStmt = $pdo->prepare('SELECT slug, status FROM articles WHERE uuid = ? LIMIT 1');
            $slugStmt->execute([$uuid]);
            $slugRow = $slugStmt->fetch(PDO::FETCH_ASSOC);
            $existingSlug = $slugRow['slug'] ?? null;
        }

        if ($existingSlug !== null && $existingSlug !== '') {
            $slug = $existingSlug;
        } else {
            $slug = $this->uniqueSlug($title, $uuid);
        }

        $cleanBody = Sanitizer::html($body);
        if ($cleanBody === '' && trim($body) !== '') {
            $cleanBody = '<p>' . nl2br(htmlspecialchars(strip_tags($body), ENT_QUOTES | ENT_SUBSTITUTE, 'UTF-8')) . '</p>';
        }
        $readingTime = max(1, (int)round(str_word_count(strip_tags($cleanBody)) / 220));

        $publishedAt = null;
        if (!empty($_POST['published_at'])) {
            $stamp = strtotime((string)$_POST['published_at']);
            $publishedAt = $stamp ? date('Y-m-d H:i:s', $stamp) : null;
        } elseif ($status === 'published') {
            $publishedAt = date('Y-m-d H:i:s');
        }

        $scheduledAt = null;
        if (!empty($_POST['scheduled_at'])) {
            $stamp = strtotime((string)$_POST['scheduled_at']);
            $scheduledAt = $stamp ? date('Y-m-d H:i:s', $stamp) : null;
        }

        $plainBody = trim(preg_replace('/\s+/u', ' ', strip_tags($cleanBody)) ?? '');
        $seoTitle = $this->seoTitle($title, $excerpt);
        $seoDescription = $this->seoDescription($excerpt, $plainBody);

        $utf8 = static function (?string $v): ?string {
            if ($v === null) {
                return null;
            }
            if (preg_match('//u', $v) !== 1) {
                $v = mb_convert_encoding($v, 'UTF-8', 'UTF-8');
            }
            return $v;
        };

        $fields = [
            'title' => $utf8(mb_substr($title, 0, 255, 'UTF-8')),
            'slug' => $slug,
            'excerpt' => $utf8($excerpt ?: null),
            'body' => $cleanBody,
            'content_type' => $contentType,
            'primary_category_id' => $categoryId,
            'status' => $status,
            'featured_image_id' => ((int)($_POST['featured_image_id'] ?? 0)) ?: null,
            'featured_image_url' => $utf8(trim((string)($_POST['featured_image_url'] ?? '')) ?: null),
            'is_featured' => isset($_POST['is_featured']) ? 1 : 0,
            'is_breaking' => isset($_POST['is_breaking']) ? 1 : 0,
            'is_sponsored' => isset($_POST['is_sponsored']) ? 1 : 0,
            'sponsored_by' => $utf8(trim((string)($_POST['sponsored_by'] ?? '')) ?: null),
            'reading_time_minutes' => $readingTime,
            'seo_title' => $utf8($seoTitle),
            'seo_description' => $utf8($seoDescription),
            'correction_note' => $utf8(trim((string)($_POST['correction_note'] ?? '')) ?: null),
            'source_name' => $utf8(trim((string)($_POST['source_name'] ?? '')) ?: null),
            'source_url' => $utf8(trim((string)($_POST['source_url'] ?? '')) ?: null),
            'published_at' => $publishedAt,
            'scheduled_at' => $scheduledAt,
        ];

        if ($uuid) {
            $current = $pdo->prepare('SELECT * FROM articles WHERE uuid = ? LIMIT 1');
            $current->execute([$uuid]);
            $existing = $current->fetch(PDO::FETCH_ASSOC);
            if (!$existing) {
                $this->redirect('/managedm/articles', 'Article not found.', 'error');
            }

            $pdo->prepare('INSERT INTO article_revisions (uuid, article_id, user_id, title, excerpt, body, change_summary) VALUES (?, ?, ?, ?, ?, ?, ?)')
                ->execute([
                    bin2hex(random_bytes(16)),
                    (int)$existing['id'],
                    (int)Auth::user()->id,
                    $existing['title'],
                    $existing['excerpt'],
                    $existing['body'],
                    'Revision before edit on ' . date('Y-m-d H:i'),
                ]);

            $set = implode(', ', array_map(static fn($k) => "$k = ?", array_keys($fields)));
            $values = array_values($fields);
            $values[] = $uuid;
            $pdo->prepare("UPDATE articles SET $set, updated_at = NOW() WHERE uuid = ?")->execute($values);
            $articleId = (int)$existing['id'];

            if ($existing['status'] !== $status) {
                AuditService::log('article.status_changed', 'article', $uuid, ['from' => $existing['status'], 'to' => $status]);
            }
            AuditService::log('article.updated', 'article', $uuid, ['title' => $title]);

            $redirectUuid = $uuid;
        } else {
            $newUuid = bin2hex(random_bytes(16));
            $pdo->prepare("INSERT INTO articles (uuid, title, slug, excerpt, body, content_type, primary_category_id, author_id, status, featured_image_id, featured_image_url, is_featured, is_breaking, is_sponsored, sponsored_by, reading_time_minutes, seo_title, seo_description, correction_note, source_name, source_url, published_at, scheduled_at, created_by, created_at, updated_at) VALUES (?,?,?,?,?,?,?,?,?,?,?,?,?,?,?,?,?,?,?,?,?,?,?,?,NOW(),NOW())")
                ->execute([
                    $newUuid, $fields['title'], $fields['slug'], $fields['excerpt'], $fields['body'], $fields['content_type'],
                    $fields['primary_category_id'], (int)Auth::user()->id, $fields['status'], $fields['featured_image_id'],
                    $fields['featured_image_url'], $fields['is_featured'],
                    $fields['is_breaking'], $fields['is_sponsored'], $fields['sponsored_by'], $fields['reading_time_minutes'],
                    $fields['seo_title'], $fields['seo_description'], $fields['correction_note'],
                    $fields['source_name'], $fields['source_url'], $fields['published_at'], $fields['scheduled_at'],
                    (int)Auth::user()->id,
                ]);
            $articleId = (int)$pdo->lastInsertId();
            $redirectUuid = $newUuid;
            AuditService::log('article.created', 'article', $newUuid, ['title' => $title]);
        }

        $pdo->prepare('DELETE FROM article_categories WHERE article_id = ?')->execute([$articleId]);
        $pdo->prepare('INSERT INTO article_categories (uuid, article_id, category_id) VALUES (?, ?, ?)')
            ->execute([bin2hex(random_bytes(16)), $articleId, $categoryId]);
        foreach ((array)($_POST['extra_categories'] ?? []) as $extraId) {
            $extraId = (int)$extraId;
            if ($extraId > 0 && $extraId !== $categoryId) {
                $pdo->prepare('INSERT INTO article_categories (uuid, article_id, category_id) VALUES (?, ?, ?)')
                    ->execute([bin2hex(random_bytes(16)), $articleId, $extraId]);
            }
        }

        $pdo->prepare('DELETE FROM article_tags WHERE article_id = ?')->execute([$articleId]);
        $tagNames = array_filter(array_map('trim', explode(',', (string)($_POST['tags'] ?? ''))));
        foreach ($tagNames as $tagName) {
            $tagSlug = strtolower(preg_replace('/[^a-z0-9]+/', '-', $tagName) ?? '');
            $tagSlug = trim($tagSlug, '-');
            if ($tagSlug === '') {
                continue;
            }
            $find = $pdo->prepare('SELECT id FROM tags WHERE slug = ? LIMIT 1');
            $find->execute([$tagSlug]);
            $tagId = $find->fetchColumn();
            if (!$tagId) {
                $pdo->prepare('INSERT INTO tags (uuid, name, slug, created_at) VALUES (?, ?, ?, NOW())')
                    ->execute([bin2hex(random_bytes(16)), $tagName, $tagSlug]);
                $tagId = $pdo->lastInsertId();
            }
            $pdo->prepare('INSERT IGNORE INTO article_tags (uuid, article_id, tag_id) VALUES (?, ?, ?)')
                ->execute([bin2hex(random_bytes(16)), $articleId, (int)$tagId]);
        }

        try {
            (new \app\services\RedirectService())->record('/' . $fields['slug'], '/' . $this->categorySlug($categoryId) . '/' . $fields['slug']);
        } catch (\Throwable $e) {
        }

        $this->redirect('/managedm/articles/edit/' . $redirectUuid, 'Article saved.');
    }

    private function categorySlug(int $categoryId): string
    {
        $stmt = $this->pdo()->prepare('SELECT slug FROM categories WHERE id = ? LIMIT 1');
        $stmt->execute([$categoryId]);
        return (string)($stmt->fetchColumn() ?: 'news');
    }

    private function uniqueSlug(string $value, ?string $ignoreUuid = null): string
    {
        $base = strtolower(trim(preg_replace('/[^a-zA-Z0-9]+/', '-', $value) ?? ''));
        $base = trim($base, '-') ?: 'article';
        $slug = $base;
        $n = 2;

        while (true) {
            $stmt = $this->pdo()->prepare('SELECT uuid FROM articles WHERE slug = ? AND deleted_at IS NULL LIMIT 1');
            $stmt->execute([$slug]);
            $found = $stmt->fetchColumn();

            if (!$found || ($ignoreUuid !== null && $found === $ignoreUuid)) {
                return $slug;
            }
            $slug = $base . '-' . $n++;
        }
    }

    public function articleStatus(Request $request, string $uuid)
    {
        $this->guard('articles.publish');

        if (!csrf_valid()) {
            $this->redirect('/managedm/articles', 'Your session expired.', 'error');
        }

        $newStatus = trim((string)($_POST['status'] ?? $_POST['quick_status'] ?? ''));
        if (!isset(Taxonomy::STATUSES[$newStatus])) {
            $this->redirect('/managedm/articles', 'Unknown status.', 'error');
        }

        $pdo = $this->pdo();
        $stmt = $pdo->prepare('SELECT id, author_id, status FROM articles WHERE uuid = ? LIMIT 1');
        $stmt->execute([$uuid]);
        $row = $stmt->fetch(PDO::FETCH_ASSOC);

        if (!$row) {
            $this->redirect('/managedm/articles', 'Article not found.', 'error');
        }

        if (!$this->canEditArticleRow($row)) {
            $this->redirect('/managedm/articles', 'You can only change the status of articles you created.', 'error');
        }

        $extra = $newStatus === 'published' ? ', published_at = COALESCE(published_at, NOW())' : '';
        $pdo->prepare("UPDATE articles SET status = ?, updated_at = NOW() $extra WHERE id = ?")
            ->execute([$newStatus, (int)$row['id']]);

        AuditService::log('article.status_changed', 'article', $uuid, ['from' => $row['status'], 'to' => $newStatus]);
        $this->redirect('/managedm/articles', 'Status changed to ' . Taxonomy::statusLabel($newStatus) . '.');
    }

    public function articleArchive(Request $request, string $uuid)
    {
        $this->guard('articles.delete');

        if (!csrf_valid()) {
            $this->redirect('/managedm/articles', 'Your session expired.', 'error');
        }

        $check = $this->pdo()->prepare('SELECT author_id FROM articles WHERE uuid = ? LIMIT 1');
        $check->execute([$uuid]);
        $owner = $check->fetch(PDO::FETCH_ASSOC);
        if (!$owner || !$this->canEditArticleRow($owner)) {
            $this->redirect('/managedm/articles', 'You can only archive articles you created.', 'error');
        }

        $this->pdo()->prepare("UPDATE articles SET deleted_at = NOW(), status = 'archived' WHERE uuid = ?")->execute([$uuid]);
        AuditService::log('article.archived', 'article', $uuid);
        $this->redirect('/managedm/articles', 'Article archived. It can be restored from the database.');
    }

    public function articleRestore(Request $request, string $uuid)
    {
        $this->guard('articles.delete');

        if (!csrf_valid()) {
            $this->redirect('/managedm/articles?status=archived', 'Your session expired.', 'error');
        }

        $check = $this->pdo()->prepare('SELECT author_id FROM articles WHERE uuid = ? LIMIT 1');
        $check->execute([$uuid]);
        $owner = $check->fetch(PDO::FETCH_ASSOC);
        if (!$owner || !$this->canEditArticleRow($owner)) {
            $this->redirect('/managedm/articles?status=archived', 'You can only restore articles you created.', 'error');
        }

        $this->pdo()->prepare("UPDATE articles SET deleted_at = NULL, status = 'draft' WHERE uuid = ?")->execute([$uuid]);
        AuditService::log('article.restored', 'article', $uuid);
        $this->redirect('/managedm/articles?status=draft', 'Article restored as draft.');
    }

    public function revisionRestore(Request $request, string $uuid, int $revisionId)
    {
        $this->guard('articles.revisions');

        if (!csrf_valid()) {
            $this->redirect('/managedm/articles/edit/' . $uuid, 'Your session expired.', 'error');
        }

        $pdo = $this->pdo();
        $stmt = $pdo->prepare('SELECT * FROM articles WHERE uuid = ? LIMIT 1');
        $stmt->execute([$uuid]);
        $article = $stmt->fetch(PDO::FETCH_ASSOC);

        if ($article && !$this->canEditArticleRow($article)) {
            $this->redirect('/managedm/articles', 'You can only restore revisions of articles you created.', 'error');
        }

        $rev = $pdo->prepare('SELECT * FROM article_revisions WHERE id = ? AND article_id = ? LIMIT 1');
        $rev->execute([$revisionId, (int)($article['id'] ?? 0)]);
        $revision = $rev->fetch(PDO::FETCH_ASSOC);

        if (!$article || !$revision) {
            $this->redirect('/managedm/articles', 'Revision not found.', 'error');
        }

        $pdo->prepare('INSERT INTO article_revisions (uuid, article_id, user_id, title, excerpt, body, change_summary) VALUES (?, ?, ?, ?, ?, ?, ?)')
            ->execute([
                bin2hex(random_bytes(16)), (int)$article['id'], (int)Auth::user()->id,
                $article['title'], $article['excerpt'], $article['body'],
                'Snapshot before restoring revision #' . $revisionId,
            ]);

        $pdo->prepare('UPDATE articles SET title = ?, excerpt = ?, body = ?, updated_at = NOW() WHERE id = ?')
            ->execute([$revision['title'], $revision['excerpt'], $revision['body'], (int)$article['id']]);

        AuditService::log('article.revision_restored', 'article', $uuid, ['revision_id' => $revisionId]);
        $this->redirect('/managedm/articles/edit/' . $uuid, 'Revision restored.');
    }
}
