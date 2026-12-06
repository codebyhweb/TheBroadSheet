<?php

namespace app\controllers;

use app\models\Taxonomy;
use app\services\AuditService;
use core\Access;
use core\Application;
use core\Auth;
use core\Controller;
use core\Request;
use PDO;

class AdminContentController extends Controller
{
    public string $layout = 'admin';

    protected function pdo(): PDO
    {
        return Application::$app->db->pdo;
    }

    protected function guard(string $permission = ''): void
    {
        Access::requireAdmin();
        if ($permission !== '') {
            Access::require($permission);
        }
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

    protected function paginate(int $total, int $perPage): array
    {
        $totalPages = max(1, (int)ceil($total / max(1, $perPage)));
        $page = min(max(1, (int)($_GET['page'] ?? 1)), $totalPages);

        return [
            'page' => $page,
            'perPage' => $perPage,
            'totalPages' => $totalPages,
            'total' => $total,
            'offset' => ($page - 1) * $perPage,
        ];
    }

    protected function pageUrl(int $page): string
    {
        $params = $_GET;
        $params['page'] = $page;
        $path = parse_url($_SERVER['REQUEST_URI'] ?? '/', PHP_URL_PATH) ?: '/';
        return $path . '?' . http_build_query($params);
    }

    // ---------------- Categories ----------------

    public function categories()
    {
        $this->guard('categories.view');
        $pdo = $this->pdo();

        $rows = $pdo->query("
            SELECT c.*, p.name AS parent_name,
                   (SELECT COUNT(*) FROM articles a WHERE a.primary_category_id = c.id AND a.deleted_at IS NULL) AS article_count
            FROM categories c
            LEFT JOIN categories p ON p.id = c.parent_id
            ORDER BY c.display_order, c.name
        ")->fetchAll(PDO::FETCH_ASSOC);

        return $this->view('admin/categories/index', [
            'adminTitle' => 'Categories',
            'adminAction' => Access::can('categories.manage')
                ? '<button type="button" data-modal-add-cat class="inline-block bg-navy px-4 py-2 text-[12px] font-bold uppercase tracking-[0.08em] text-white transition hover:bg-gold-deep">New Category</button>'
                : '',
            'categories' => $rows,
            'parents' => array_values(array_filter($rows, static fn($c) => (int)($c['parent_id'] ?? 0) === 0 && $c['status'] === 'active')),
        ]);
    }

    public function categorySave(Request $request, ?string $id = null)
    {
        $this->guard('categories.manage');

        if (!csrf_valid()) {
            $this->redirect('/managedm/categories', 'Your session expired.', 'error');
        }

        $pdo = $this->pdo();
        $name = trim((string)($_POST['name'] ?? ''));
        $slug = trim((string)($_POST['slug'] ?? ''));
        if ($name === '') {
            $this->redirect('/managedm/categories', 'A category name is required.', 'error');
        }

        $slug = $slug !== '' ? strtolower(trim(preg_replace('/[^a-zA-Z0-9]+/', '-', $slug), '-')) : strtolower(trim(preg_replace('/[^a-zA-Z0-9]+/', '-', $name), '-'));

        $dupe = $pdo->prepare('SELECT id FROM categories WHERE slug = ? AND id != ? LIMIT 1');
        $dupe->execute([$slug, (int)($id ?? 0)]);
        if ($dupe->fetchColumn()) {
            $this->redirect('/managedm/categories', 'That slug is already used by another category.', 'error');
        }

        $fields = [
            'name' => $name,
            'slug' => $slug,
            'description' => trim((string)($_POST['description'] ?? '')) ?: null,
            'image_url' => trim((string)($_POST['image_url'] ?? '')) ?: null,
            'display_order' => (int)($_POST['display_order'] ?? 0),
            'parent_id' => (int)($_POST['parent_id'] ?? 0) ?: null,
            'seo_title' => trim((string)($_POST['seo_title'] ?? '')) ?: null,
            'seo_description' => trim((string)($_POST['seo_description'] ?? '')) ?: null,
            'status' => in_array($_POST['status'] ?? 'active', ['active', 'inactive'], true) ? $_POST['status'] : 'active',
        ];

        if ($id) {
            $set = implode(', ', array_map(static fn($k) => "$k = ?", array_keys($fields)));
            $vals = array_values($fields);
            $vals[] = (int)$id;
            $pdo->prepare("UPDATE categories SET $set WHERE id = ?")->execute($vals);
            AuditService::log('category.updated', 'category', null, ['id' => (int)$id, 'name' => $name]);
        } else {
            $pdo->prepare('INSERT INTO categories (uuid, name, slug, description, image_url, display_order, parent_id, seo_title, seo_description, status) VALUES (?,?,?,?,?,?,?,?,?,?)')
                ->execute([
                    bin2hex(random_bytes(16)), $fields['name'], $fields['slug'], $fields['description'],
                    $fields['image_url'], $fields['display_order'], $fields['parent_id'],
                    $fields['seo_title'], $fields['seo_description'], $fields['status'],
                ]);
            AuditService::log('category.created', 'category', null, ['name' => $name]);
        }

        $this->redirect('/managedm/categories', 'Category saved.');
    }

    public function categoryDelete(Request $request, int $id)
    {
        $this->guard('categories.manage');

        if (!csrf_valid()) {
            $this->redirect('/managedm/categories', 'Your session expired.', 'error');
        }

        $pdo = $this->pdo();
        $count = $pdo->prepare('SELECT COUNT(*) FROM articles WHERE primary_category_id = ? AND deleted_at IS NULL');
        $count->execute([$id]);

        if ((int)$count->fetchColumn() > 0) {
            $this->redirect('/managedm/categories', 'Cannot delete a category that still has published articles.', 'error');
        }

        $pdo->prepare('UPDATE categories SET status = ? WHERE id = ?')->execute(['inactive', $id]);
        AuditService::log('category.deactivated', 'category', null, ['id' => $id]);
        $this->redirect('/managedm/categories', 'Category deactivated.');
    }

    // ---------------- Tags ----------------

    public function tags()
    {
        $this->guard('tags.manage');
        $pdo = $this->pdo();

        $perPage = 20;
        $total = (int)$pdo->query('SELECT COUNT(*) FROM tags')->fetchColumn();
        $page = $this->paginate($total, $perPage);

        $stmt = $pdo->prepare("
            SELECT t.*, (SELECT COUNT(*) FROM article_tags at JOIN articles a ON a.id = at.article_id AND a.deleted_at IS NULL WHERE at.tag_id = t.id) AS usage_count
            FROM tags t ORDER BY t.name LIMIT {$perPage} OFFSET {$page['offset']}
        ");
        $stmt->execute();
        $rows = $stmt->fetchAll(PDO::FETCH_ASSOC);

        return $this->view('admin/tags/index', [
            'adminTitle' => 'Tags',
            'tags' => $rows,
            'adminAction' => '<button type="button" data-modal-add-tag class="inline-block bg-navy px-4 py-2 text-[12px] font-bold uppercase tracking-[0.08em] text-white transition hover:bg-gold-deep">New Tag</button>',
            'page' => $page['page'],
            'perPage' => $perPage,
            'totalPages' => $page['totalPages'],
            'total' => $total,
            'shown' => count($rows),
            'buildUrl' => fn(int $p): string => $this->pageUrl($p),
        ]);
    }

    public function tagSave(Request $request)
    {
        $this->guard('tags.manage');

        if (!csrf_valid()) {
            $this->redirect('/managedm/tags', 'Your session expired.', 'error');
        }

        $pdo = $this->pdo();
        $name = trim((string)($_POST['name'] ?? ''));
        if ($name === '') {
            $this->redirect('/managedm/tags', 'A tag name is required.', 'error');
        }

        $slug = strtolower(trim(preg_replace('/[^a-zA-Z0-9]+/', '-', $name) ?? '', '-'));

        $dupe = $pdo->prepare('SELECT id FROM tags WHERE slug = ? LIMIT 1');
        $dupe->execute([$slug]);
        if ($dupe->fetchColumn()) {
            $this->redirect('/managedm/tags', 'That tag already exists.', 'error');
        }

        $pdo->prepare('INSERT INTO tags (uuid, name, slug, created_at) VALUES (?, ?, ?, NOW())')
            ->execute([bin2hex(random_bytes(16)), $name, $slug]);

        AuditService::log('tag.created', 'tag', null, ['name' => $name]);
        $this->redirect('/managedm/tags', 'Tag created.');
    }

    public function tagRename(Request $request, int $id)
    {
        $this->guard('tags.manage');

        if (!csrf_valid()) {
            $this->redirect('/managedm/tags', 'Your session expired.', 'error');
        }

        $pdo = $this->pdo();
        $name = trim((string)($_POST['name'] ?? ''));
        if ($name === '') {
            $this->redirect('/managedm/tags', 'A tag name is required.', 'error');
        }

        $slug = strtolower(trim(preg_replace('/[^a-zA-Z0-9]+/', '-', $name) ?? '', '-'));

        $dupe = $pdo->prepare('SELECT id FROM tags WHERE slug = ? AND id != ? LIMIT 1');
        $dupe->execute([$slug, $id]);
        if ($dupe->fetchColumn()) {
            $this->redirect('/managedm/tags', 'Another tag already uses that slug.', 'error');
        }

        $pdo->prepare('UPDATE tags SET name = ?, slug = ? WHERE id = ?')->execute([$name, $slug, $id]);
        AuditService::log('tag.renamed', 'tag', null, ['id' => $id, 'name' => $name]);
        $this->redirect('/managedm/tags', 'Tag updated.');
    }

    public function tagDelete(Request $request, int $id)
    {
        $this->guard('tags.manage');

        if (!csrf_valid()) {
            $this->redirect('/managedm/tags', 'Your session expired.', 'error');
        }

        $this->pdo()->prepare('DELETE FROM article_tags WHERE tag_id = ?')->execute([$id]);
        $this->pdo()->prepare('DELETE FROM tags WHERE id = ?')->execute([$id]);
        AuditService::log('tag.deleted', 'tag', null, ['id' => $id]);
        $this->redirect('/managedm/tags', 'Tag deleted.');
    }

    // ---------------- Media ----------------

    public function media(Request $request)
    {
        $this->guard('media.view');
        $pdo = $this->pdo();

        $term = trim((string)($_GET['q'] ?? ''));
        $perPage = 24;

        if ($term === '') {
            $total = (int)$pdo->query('SELECT COUNT(*) FROM media')->fetchColumn();
            $page = $this->paginate($total, $perPage);
            $stmt = $pdo->prepare("SELECT * FROM media ORDER BY created_at DESC LIMIT {$perPage} OFFSET {$page['offset']}");
            $stmt->execute();
        } else {
            $like = '%' . $term . '%';
            $counter = $pdo->prepare('SELECT COUNT(*) FROM media WHERE filename LIKE ? OR alt_text LIKE ? OR caption LIKE ? OR credit LIKE ?');
            $counter->execute([$like, $like, $like, $like]);
            $total = (int)$counter->fetchColumn();
            $page = $this->paginate($total, $perPage);
            $stmt = $pdo->prepare("SELECT * FROM media WHERE filename LIKE ? OR alt_text LIKE ? OR caption LIKE ? OR credit LIKE ? ORDER BY created_at DESC LIMIT {$perPage} OFFSET {$page['offset']}");
            $stmt->execute([$like, $like, $like, $like]);
        }

        $assets = $stmt->fetchAll(PDO::FETCH_ASSOC);

        return $this->view('admin/media/index', [
            'adminTitle' => 'Media Library',
            'assets' => $assets,
            'term' => $term,
            'page' => $page['page'],
            'perPage' => $perPage,
            'totalPages' => $page['totalPages'],
            'total' => $total,
            'shown' => count($assets),
            'buildUrl' => fn(int $p): string => $this->pageUrl($p),
        ]);
    }

    public function mediaUpload(Request $request)
    {
        $this->guard('media.upload');
        header('Content-Type: application/json');

        if (!csrf_valid()) {
            http_response_code(419);
            echo json_encode(['ok' => false, 'error' => 'Your session expired. Reload the page and try again.']);
            return;
        }

        $file = $_FILES['image'] ?? null;
        if (!$file || ($file['error'] ?? UPLOAD_ERR_NO_FILE) === UPLOAD_ERR_NO_FILE) {
            http_response_code(422);
            echo json_encode(['ok' => false, 'error' => 'No image was received.']);
            return;
        }

        $title = trim((string)($_POST['title'] ?? pathinfo((string)($file['name'] ?? 'image'), PATHINFO_FILENAME))) ?: 'image';

        try {
            $service = new \app\services\MediaService();
            $result = $service->uploadNewsImage(
                $file,
                $title,
                (int)Auth::user()->id,
                trim((string)($_POST['alt_text'] ?? '')) ?: $title
            );
        } catch (\Throwable $e) {
            http_response_code(500);
            echo json_encode(['ok' => false, 'error' => 'Upload failed: ' . $e->getMessage()]);
            return;
        }

        if (!($result['ok'] ?? false)) {
            http_response_code(422);
            echo json_encode($result);
            return;
        }

        AuditService::log('media.uploaded', 'media', null, ['id' => (int)$result['id'], 'title' => $title]);
        echo json_encode($result);
    }

    public function mediaList(Request $request)
    {
        $this->guard('media.view');
        header('Content-Type: application/json');

        $limit = max(1, min(120, (int)($_GET['limit'] ?? 60)));
        $items = $this->pdo()->query(
            'SELECT id, uuid, filename, file_url, width, height, alt_text FROM media ORDER BY created_at DESC LIMIT ' . $limit
        )->fetchAll(PDO::FETCH_ASSOC);

        echo json_encode(['ok' => true, 'items' => $items]);
    }

    public function mediaEdit(Request $request, int $id)
    {
        $this->guard('media.view');        $pdo = $this->pdo();

        $stmt = $pdo->prepare('SELECT * FROM media WHERE id = ? LIMIT 1');
        $stmt->execute([$id]);
        $asset = $stmt->fetch(PDO::FETCH_ASSOC);

        if (!$asset) {
            return $this->view('admin/errors/404', ['adminTitle' => 'Not found', 'message' => 'Media asset not found.']);
        }

        $usages = $pdo->prepare("
            SELECT a.uuid, a.title, a.status, a.published_at, c.slug AS category_slug, c.name AS category_name
            FROM article_media am JOIN articles a ON a.id = am.article_id
            LEFT JOIN categories c ON c.id = a.primary_category_id
            WHERE am.media_id = ? ORDER BY COALESCE(a.published_at, a.created_at) DESC, a.id DESC
        ");
        $usages->execute([$id]);

        return $this->view('admin/media/edit', [
            'adminTitle' => 'Edit Media',
            'asset' => $asset,
            'usages' => $usages->fetchAll(PDO::FETCH_ASSOC),
        ]);
    }

    public function mediaSave(Request $request, int $id)
    {
        $this->guard('media.upload');

        if (!csrf_valid()) {
            $this->redirect('/managedm/media', 'Your session expired.', 'error');
        }

        $this->pdo()->prepare('UPDATE media SET alt_text = ?, caption = ?, credit = ?, source_url = ?, updated_at = NOW() WHERE id = ?')
            ->execute([
                trim((string)($_POST['alt_text'] ?? '')) ?: null,
                trim((string)($_POST['caption'] ?? '')) ?: null,
                trim((string)($_POST['credit'] ?? '')) ?: null,
                trim((string)($_POST['source_url'] ?? '')) ?: null,
                $id,
            ]);

        AuditService::log('media.updated', 'media', null, ['id' => $id]);
        $this->redirect('/managedm/media/edit/' . $id, 'Media details saved.');
    }

    // ---------------- Breaking news ----------------

    public function breaking()
    {
        $this->guard('breaking.manage');

        $rows = $this->pdo()->query("
            SELECT bn.*, a.title AS article_title, c.slug AS article_category
            FROM breaking_news bn
            LEFT JOIN articles a ON a.id = bn.article_id
            LEFT JOIN categories c ON c.id = a.primary_category_id
            ORDER BY bn.priority DESC, bn.id DESC
        ")->fetchAll(PDO::FETCH_ASSOC);

        return $this->view('admin/breaking/index', [
            'adminTitle' => 'Breaking News',
            'adminAction' => '<a href="/managedm/breaking/create" class="inline-block bg-navy px-4 py-2 text-[12px] font-bold uppercase tracking-[0.08em] text-white transition hover:bg-gold-deep">New Alert</a>',
            'items' => $rows,
        ]);
    }

    public function breakingForm(Request $request, ?string $id = null)
    {
        $this->guard('breaking.manage');
        $pdo = $this->pdo();

        $item = null;
        if ($id) {
            $stmt = $pdo->prepare('SELECT * FROM breaking_news WHERE id = ? LIMIT 1');
            $stmt->execute([(int)$id]);
            $item = $stmt->fetch(PDO::FETCH_ASSOC);
            if (!$item) {
                return $this->view('admin/errors/404', ['adminTitle' => 'Not found', 'message' => 'Alert not found.']);
            }
        }

        $articles = $pdo->query("SELECT id, title, slug FROM articles WHERE status = 'published' AND deleted_at IS NULL ORDER BY COALESCE(published_at, created_at) DESC, id DESC LIMIT 60")->fetchAll(PDO::FETCH_ASSOC);

        return $this->view('admin/breaking/form', [
            'adminTitle' => $item ? 'Edit Alert' : 'New Alert',
            'item' => $item,
            'articles' => $articles,
        ]);
    }

    public function breakingSave(Request $request, ?string $id = null)
    {
        $this->guard('breaking.manage');

        if (!csrf_valid()) {
            $this->redirect('/managedm/breaking', 'Your session expired.', 'error');
        }

        $pdo = $this->pdo();
        $headline = trim((string)($_POST['headline'] ?? ''));
        if ($headline === '') {
            $this->redirect($id ? '/managedm/breaking/edit/' . $id : '/managedm/breaking/create', 'A ticker headline is required.', 'error');
        }

        $articleId = (int)($_POST['article_id'] ?? 0) ?: null;
        $targetUrl = trim((string)($_POST['target_url'] ?? '')) ?: null;

        if ($articleId) {
            $find = $pdo->prepare('SELECT a.slug, c.slug AS category_slug FROM articles a LEFT JOIN categories c ON c.id = a.primary_category_id WHERE a.id = ? LIMIT 1');
            $find->execute([$articleId]);
            $row = $find->fetch(PDO::FETCH_ASSOC);
            if ($row) {
                $targetUrl = '/' . ($row['category_slug'] ?: 'news') . '/' . $row['slug'];
            }
        }

        if (mb_strlen($headline, 'UTF-8') > 255) {
            $headline = mb_substr($headline, 0, 255, 'UTF-8');
        }

        $fields = [
            'headline' => $headline,
            'target_url' => $targetUrl,
            'article_id' => $articleId,
            'priority' => (int)($_POST['priority'] ?? 0),
            'is_active' => isset($_POST['is_active']) ? 1 : 0,
            'starts_at' => !empty($_POST['starts_at']) ? date('Y-m-d H:i:s', strtotime((string)$_POST['starts_at'])) : date('Y-m-d H:i:s'),
            'expires_at' => !empty($_POST['expires_at']) ? date('Y-m-d H:i:s', strtotime((string)$_POST['expires_at'])) : null,
        ];

        if ($id) {
            $set = implode(', ', array_map(static fn($k) => "$k = ?", array_keys($fields)));
            $vals = array_values($fields);
            $vals[] = (int)$id;
            $pdo->prepare("UPDATE breaking_news SET $set WHERE id = ?")->execute($vals);
            AuditService::log('breaking.updated', 'breaking_news', null, ['id' => (int)$id]);
        } else {
            $pdo->prepare('INSERT INTO breaking_news (uuid, headline, target_url, article_id, priority, is_active, starts_at, expires_at, created_by) VALUES (?,?,?,?,?,?,?,?,?)')
                ->execute([
                    bin2hex(random_bytes(16)), $fields['headline'], $fields['target_url'], $fields['article_id'],
                    $fields['priority'], $fields['is_active'], $fields['starts_at'], $fields['expires_at'],
                    (int)Auth::user()->id,
                ]);
            AuditService::log('breaking.created', 'breaking_news', null, ['headline' => $headline]);
        }

        $this->redirect('/managedm/breaking', 'Alert saved.');
    }

    public function breakingToggle(Request $request, int $id)
    {
        $this->guard('breaking.manage');

        if (!csrf_valid()) {
            $this->redirect('/managedm/breaking', 'Your session expired.', 'error');
        }

        $pdo = $this->pdo();
        $pdo->prepare('UPDATE breaking_news SET is_active = 1 - is_active WHERE id = ?')->execute([$id]);
        AuditService::log('breaking.toggled', 'breaking_news', null, ['id' => $id]);
        $this->redirect('/managedm/breaking', 'Alert status changed.');
    }

    public function breakingDelete(Request $request, int $id)
    {
        $this->guard('breaking.manage');

        if (!csrf_valid()) {
            $this->redirect('/managedm/breaking', 'Your session expired.', 'error');
        }

        $this->pdo()->prepare('DELETE FROM breaking_news WHERE id = ?')->execute([$id]);
        AuditService::log('breaking.deleted', 'breaking_news', null, ['id' => $id]);
        $this->redirect('/managedm/breaking', 'Alert removed. The article itself is untouched.');
    }

    // ---------------- Homepage slots ----------------

    public function homepage()
    {
        $this->guard('homepage.manage');
        $pdo = $this->pdo();

        $slots = $pdo->query("
            SELECT hs.*, a.title, a.status, a.published_at, c.name AS category_name
            FROM homepage_slots hs
            LEFT JOIN articles a ON a.id = hs.article_id
            LEFT JOIN categories c ON c.id = a.primary_category_id
            ORDER BY hs.slot_key, hs.display_order
        ")->fetchAll(PDO::FETCH_ASSOC);

        $articles = $pdo->query("SELECT id, title FROM articles WHERE status = 'published' AND deleted_at IS NULL ORDER BY COALESCE(published_at, created_at) DESC, id DESC LIMIT 80")->fetchAll(PDO::FETCH_ASSOC);

        return $this->view('admin/homepage/index', [
            'adminTitle' => 'Homepage',
            'slots' => $slots,
            'articles' => $articles,
        ]);
    }

    public function homepageSave(Request $request)
    {
        $this->guard('homepage.manage');

        if (!csrf_valid()) {
            $this->redirect('/managedm/homepage', 'Your session expired.', 'error');
        }

        $pdo = $this->pdo();
        $articleId = (int)($_POST['article_id'] ?? 0);
        $slotKey = trim((string)($_POST['slot_key'] ?? ''));

        if ($articleId <= 0 || $slotKey === '') {
            $this->redirect('/managedm/homepage', 'Pick a slot and an article.', 'error');
        }

        $exists = $pdo->prepare('SELECT id FROM homepage_slots WHERE slot_key = ? LIMIT 1');
        $exists->execute([$slotKey]);
        $existingId = $exists->fetchColumn();

        if ($existingId) {
            $pdo->prepare('UPDATE homepage_slots SET article_id = ?, is_active = 1 WHERE id = ?')->execute([$articleId, (int)$existingId]);
        } else {
            $pdo->prepare('INSERT INTO homepage_slots (uuid, slot_key, slot_name, article_id, display_order, is_active) VALUES (?, ?, ?, ?, 0, 1)')
                ->execute([bin2hex(random_bytes(16)), $slotKey, ucfirst(str_replace('_', ' ', $slotKey)), $articleId]);
        }

        AuditService::log('homepage.slot_set', 'homepage_slot', null, ['slot' => $slotKey, 'article_id' => $articleId]);
        $this->redirect('/managedm/homepage', 'Homepage slot updated.');
    }

    public function homepageClear(Request $request, int $id)
    {
        $this->guard('homepage.manage');

        if (!csrf_valid()) {
            $this->redirect('/managedm/homepage', 'Your session expired.', 'error');
        }

        $this->pdo()->prepare('DELETE FROM homepage_slots WHERE id = ?')->execute([$id]);
        AuditService::log('homepage.slot_cleared', 'homepage_slot', null, ['id' => $id]);
        $this->redirect('/managedm/homepage', 'Slot cleared. That position falls back to the newest eligible story.');
    }

    // ---------------- Newsletter ----------------

    public function newsletter()
    {
        $this->guard('newsletter.view');
        $pdo = $this->pdo();

        $total = (int)$pdo->query('SELECT COUNT(*) FROM newsletter_subscribers')->fetchColumn();
        $subscribed = (int)$pdo->query("SELECT COUNT(*) FROM newsletter_subscribers WHERE status = 'subscribed'")->fetchColumn();
        $unsubscribed = (int)$pdo->query("SELECT COUNT(*) FROM newsletter_subscribers WHERE status = 'unsubscribed'")->fetchColumn();

        $perPage = 20;
        $page = $this->paginate($total, $perPage);
        $stmt = $pdo->prepare("SELECT * FROM newsletter_subscribers ORDER BY created_at DESC LIMIT {$perPage} OFFSET {$page['offset']}");
        $stmt->execute();
        $subscribers = $stmt->fetchAll(PDO::FETCH_ASSOC);

        return $this->view('admin/newsletter/index', [
            'adminTitle' => 'Newsletter',
            'stats' => ['total' => $total, 'subscribed' => $subscribed, 'unsubscribed' => $unsubscribed],
            'subscribers' => $subscribers,
            'page' => $page['page'],
            'perPage' => $perPage,
            'totalPages' => $page['totalPages'],
            'total' => $total,
            'shown' => count($subscribers),
            'buildUrl' => fn(int $p): string => $this->pageUrl($p),
        ]);
    }

    public function newsletterExport()
    {
        $this->guard('newsletter.view');

        $rows = $this->pdo()->query("SELECT email, name, status, created_at FROM newsletter_subscribers ORDER BY created_at DESC")->fetchAll(PDO::FETCH_ASSOC);

        header('Content-Type: text/csv; charset=utf-8');
        header('Content-Disposition: attachment; filename="subscribers-' . date('Y-m-d') . '.csv"');

        $out = fopen('php://output', 'w');
        fputcsv($out, ['email', 'name', 'status', 'subscribed_at'], ',', '"', '');
        foreach ($rows as $row) {
            fputcsv($out, [$row['email'], (string)($row['name'] ?? ''), (string)($row['status'] ?? ''), (string)($row['created_at'] ?? '')], ',', '"', '');
        }
        fclose($out);
        exit;
    }

    // ---------------- Contact inbox ----------------

    public function contact()
    {
        $this->guard('contact.view');
        $pdo = $this->pdo();

        $status = trim((string)($_GET['status'] ?? ''));
        $where = $status !== '' ? 'WHERE status = ?' : '';
        $perPage = 20;

        $counter = $pdo->prepare("SELECT COUNT(*) FROM contact_submissions $where");
        $counter->execute($status !== '' ? [$status] : []);
        $total = (int)$counter->fetchColumn();
        $page = $this->paginate($total, $perPage);

        $stmt = $pdo->prepare("SELECT * FROM contact_submissions $where ORDER BY created_at DESC LIMIT {$perPage} OFFSET {$page['offset']}");
        $stmt->execute($status !== '' ? [$status] : []);
        $messages = $stmt->fetchAll(PDO::FETCH_ASSOC);

        return $this->view('admin/contact/index', [
            'adminTitle' => 'Contact Inbox',
            'messages' => $messages,
            'status' => $status,
            'page' => $page['page'],
            'perPage' => $perPage,
            'totalPages' => $page['totalPages'],
            'total' => $total,
            'shown' => count($messages),
            'buildUrl' => fn(int $p): string => $this->pageUrl($p),
        ]);
    }

    public function contactStatus(Request $request, int $id)
    {
        $this->guard('contact.manage');

        if (!csrf_valid()) {
            $this->redirect('/managedm/contact', 'Your session expired.', 'error');
        }

        $new = trim((string)($_POST['status'] ?? 'read'));
        if (!in_array($new, ['unread', 'read', 'archived'], true)) {
            $new = 'read';
        }

        $this->pdo()->prepare('UPDATE contact_submissions SET status = ? WHERE id = ?')->execute([$new, $id]);
        AuditService::log('contact.status_changed', 'contact', null, ['id' => $id, 'status' => $new]);
        $this->redirect('/managedm/contact', 'Message updated.');
    }

    // ---------------- Redirects ----------------

    public function redirects()
    {
        $this->guard('redirects.manage');
        $pdo = $this->pdo();

        $perPage = 20;
        $total = (int)$pdo->query('SELECT COUNT(*) FROM redirects')->fetchColumn();
        $page = $this->paginate($total, $perPage);

        $stmt = $pdo->prepare("SELECT * FROM redirects ORDER BY id DESC LIMIT {$perPage} OFFSET {$page['offset']}");
        $stmt->execute();
        $rows = $stmt->fetchAll(PDO::FETCH_ASSOC);

        return $this->view('admin/redirects/index', [
            'adminTitle' => 'Redirects',
            'redirects' => $rows,
            'page' => $page['page'],
            'perPage' => $perPage,
            'totalPages' => $page['totalPages'],
            'total' => $total,
            'shown' => count($rows),
            'buildUrl' => fn(int $p): string => $this->pageUrl($p),
        ]);
    }

    public function redirectSave(Request $request)
    {
        $this->guard('redirects.manage');

        if (!csrf_valid()) {
            $this->redirect('/managedm/redirects', 'Your session expired.', 'error');
        }

        $from = '/' . ltrim(trim((string)($_POST['source_path'] ?? '')), '/');
        $to = '/' . ltrim(trim((string)($_POST['target_path'] ?? '')), '/');

        if ($from === '/' || $to === '/' || $from === $to) {
            $this->redirect('/managedm/redirects', 'Enter two different paths.', 'error');
        }

        try {
            (new \app\services\RedirectService())->record($from, $to);
            AuditService::log('redirect.created', 'redirect', null, ['from' => $from, 'to' => $to]);
            $this->redirect('/managedm/redirects', 'Redirect saved.');
        } catch (\Throwable $e) {
            $this->redirect('/managedm/redirects', 'Could not save that redirect.', 'error');
        }
    }

    public function redirectDelete(Request $request, int $id)
    {
        $this->guard('redirects.manage');

        if (!csrf_valid()) {
            $this->redirect('/managedm/redirects', 'Your session expired.', 'error');
        }

        $this->pdo()->prepare('DELETE FROM redirects WHERE id = ?')->execute([$id]);
        AuditService::log('redirect.deleted', 'redirect', null, ['id' => $id]);
        $this->redirect('/managedm/redirects', 'Redirect removed.');
    }

    // ---------------- Audit log ----------------

    public function audit()
    {
        $this->guard('audit.view');

        $filters = [
            'action' => trim((string)($_GET['action'] ?? '')),
            'target_type' => trim((string)($_GET['target_type'] ?? '')),
        ];
        $logs = \app\services\AuditService::search($filters, 200);

        return $this->view('admin/audit/index', [
            'adminTitle' => 'Audit Log',
            'logs' => $logs,
            'filters' => $filters,
        ]);
    }
}
