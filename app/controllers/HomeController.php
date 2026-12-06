<?php

namespace app\controllers;

use core\Application;
use core\Controller;
use core\Request;
use PDO;

class HomeController extends Controller
{
    private const SITE_URL = 'https://thedailymonitor.com.ng';
    private const PER_PAGE = 12;

    private function articleSelect(): string
    {
        return "
            SELECT a.*, c.name AS category_name, c.slug AS category_slug,
                   u.username, u.first_name, u.last_name, u.bio AS author_bio
            FROM articles a
            JOIN categories c ON a.primary_category_id = c.id
            JOIN users u ON a.author_id = u.id
        ";
    }

    private function publishedWhere(): string
    {
        return " a.status = 'published' AND a.deleted_at IS NULL AND (a.published_at IS NULL OR a.published_at <= NOW()) ";
    }

    private function newestFirst(): string
    {
        return " ORDER BY COALESCE(a.published_at, a.created_at) DESC, a.id DESC ";
    }

    private function pageNumber(): int
    {
        $page = (int)($_GET['page'] ?? 1);
        return $page < 1 ? 1 : $page;
    }

    private function notFound(string $message)
    {
        http_response_code(404);
        $this->setLayout('error');
        return $this->render('errors/404', [
            'message' => $message,
            'page' => [
                'title' => 'Page Not Found — The Daily Monitor',
                'description' => $message,
                'robots' => 'noindex, nofollow',
            ],
        ]);
    }

    private function authorName(array $row): string
    {
        $name = trim(($row['first_name'] ?? '') . ' ' . ($row['last_name'] ?? ''));
        return $name !== '' ? $name : ($row['username'] ?? 'The Daily Monitor Newsroom');
    }

    private function articlePage(array $article, string $canonicalUrl, array $related = []): array
    {
        $author = $this->authorName($article);
        $published = date('c', strtotime($article['published_at'] ?? 'now'));
        $modified = date('c', strtotime($article['updated_at'] ?? $article['published_at'] ?? 'now'));
        $image = $article['featured_image_url'] ?: (self::SITE_URL . '/assets/brand/tdm-og-default.png');
        $section = $article['category_name'];
        $desc = trim(strip_tags($article['seo_description'] ?: ($article['excerpt'] ?? '')));
        if ($desc === '') {
            $desc = mb_substr(trim(strip_tags($article['body'] ?? '')), 0, 155);
        }

        $newsArticle = [
            '@type' => 'NewsArticle',
            '@id' => $canonicalUrl . '#article',
            'isPartOf' => ['@type' => 'WebPage', '@id' => $canonicalUrl],
            'headline' => mb_substr($article['title'], 0, 110),
            'alternativeHeadline' => $article['excerpt'] ?? null,
            'description' => $desc,
            'url' => $canonicalUrl,
            'mainEntityOfPage' => ['@type' => 'WebPage', '@id' => $canonicalUrl],
            'datePublished' => $published,
            'dateModified' => $modified,
            'inLanguage' => 'en-NG',
            'articleSection' => $section,
            'genre' => $article['content_type'] ?? 'News',
            'wordCount' => str_word_count(strip_tags($article['body'] ?? '')),
            'timeRequired' => 'PT' . (int)($article['reading_time_minutes'] ?? 3) . 'M',
            'author' => [
                '@type' => 'Person',
                'name' => $author,
                'url' => self::SITE_URL . '/about',
            ],
            'publisher' => ['@type' => 'NewsMediaOrganization', '@id' => self::SITE_URL . '/#organization'],
            'image' => [
                '@type' => 'ImageObject',
                'url' => $image,
                'contentUrl' => $image,
                'caption' => $article['title'],
            ],
            'thumbnailUrl' => $image,
            'isAccessibleForFree' => true,
        ];

        if (!empty($related)) {
            $newsArticle['isRelatedTo'] = array_map(static fn($rel) => [
                '@type' => 'NewsArticle',
                'headline' => $rel['title'],
                'url' => self::SITE_URL . '/' . $rel['category_slug'] . '/' . $rel['slug'],
            ], array_slice($related, 0, 3));
        }

        if (!empty($article['is_sponsored'])) {
            $newsArticle['disambiguatingDescription'] = 'Sponsored content published by The Daily Monitor.';
        }

        return [
            'title' => !empty($article['seo_title']) ? $article['seo_title'] : ($article['title'] . ' | The Daily Monitor'),
            'description' => $desc,
            'canonical' => $canonicalUrl,
            'image' => $image,
            'ogType' => 'article',
            'keywords' => array_values(array_filter(array_merge(
                [$section, $article['title'], 'Nigeria news', 'Africa news', 'The Daily Monitor'],
                $article['tags'] ?? []
            ))),
            'article' => [
                'published' => $published,
                'modified' => $modified,
                'section' => $section,
                'author' => $author,
                'tags' => $article['tags'] ?? [],
                'newsArticle' => $newsArticle,
            ],
            'breadcrumbs' => [
                '/' . $article['category_slug'] => $section,
            ],
            'structuredData' => [
                '@type' => 'WebPage',
                '@id' => $canonicalUrl,
                'url' => $canonicalUrl,
                'name' => $article['title'],
                'isPartOf' => ['@id' => self::SITE_URL . '/#organization'],
                'primaryImageOfPage' => ['@type' => 'ImageObject', 'url' => $image],
                'speakable' => [
                    '@type' => 'SpeakableSpecification',
                    'cssSelector' => ['h1', '.article-body-content'],
                ],
            ],
        ];
    }

    private function articleTags(int $articleId): array
    {
        try {
            $stmt = Application::$app->db->pdo->prepare(
                "SELECT t.name FROM tags t JOIN article_tags at ON at.tag_id = t.id WHERE at.article_id = ?"
            );
            $stmt->execute([$articleId]);
            return $stmt->fetchAll(PDO::FETCH_COLUMN) ?: [];
        } catch (\Throwable $e) {
            return [];
        }
    }

    private function curatedStory(string $slotKey): ?array
    {
        $rows = $this->curatedStories($slotKey, 1);
        return $rows[0] ?? null;
    }

    private function curatedStories(string $slotKey, int $limit): array
    {
        try {
            $stmt = Application::$app->db->pdo->prepare(
                $this->articleSelect() . "
                JOIN homepage_slots hs ON hs.article_id = a.id
                WHERE (hs.slot_key = ? OR hs.slot_key LIKE ?)
                  AND hs.is_active = 1
                  AND " . $this->publishedWhere() . "
                ORDER BY hs.display_order ASC, hs.id ASC
                LIMIT " . max(1, $limit)
            );
            $stmt->execute([$slotKey, $slotKey . '\_%']);
            return $stmt->fetchAll(PDO::FETCH_ASSOC);
        } catch (\Throwable $e) {
            return [];
        }
    }

    public function index()
    {
        $db = Application::$app->db;

        $breakingNews = $db->pdo->query("
            SELECT bn.*, a.title AS article_title, a.slug AS article_slug,
                   c.slug AS article_category
            FROM breaking_news bn
            LEFT JOIN articles a ON a.id = bn.article_id
            LEFT JOIN categories c ON c.id = a.primary_category_id
            WHERE bn.is_active = 1
              AND (bn.starts_at IS NULL OR bn.starts_at <= NOW())
              AND (bn.expires_at IS NULL OR bn.expires_at >= NOW())
              AND (
                    bn.article_id IS NULL
                    OR (a.status = 'published' AND a.deleted_at IS NULL AND (a.published_at IS NULL OR a.published_at <= NOW()))
                  )
            ORDER BY bn.priority DESC, bn.id DESC
            LIMIT 1
        ")->fetch(PDO::FETCH_ASSOC);

        if ($breakingNews && !empty($breakingNews['article_slug'])) {
            $breakingNews['target_url'] = '/' . $breakingNews['article_category'] . '/' . $breakingNews['article_slug'];
        }

        $leadStory = $db->pdo->query(
            $this->articleSelect() . " WHERE " . $this->publishedWhere() . $this->newestFirst() . " LIMIT 1"
        )->fetch(PDO::FETCH_ASSOC) ?: null;

        $excludeId = $leadStory ? (int)$leadStory['id'] : 0;

        $supportingStories = [];
        $stmtSupporting = $db->pdo->prepare(
            $this->articleSelect() . " WHERE " . $this->publishedWhere() . "
            AND a.id != ? " . $this->newestFirst() . " LIMIT 4"
        );
        $stmtSupporting->execute([$excludeId]);
        $have = [];
        foreach ($stmtSupporting->fetchAll(PDO::FETCH_ASSOC) as $candidate) {
            if (count($supportingStories) >= 2) {
                break;
            }
            if ((int)$candidate['id'] === $excludeId || in_array((int)$candidate['id'], $have, true)) {
                continue;
            }
            $supportingStories[] = $candidate;
            $have[] = (int)$candidate['id'];
        }

        $latestArticles = $db->pdo->query(
            $this->articleSelect() . " WHERE " . $this->publishedWhere() . $this->newestFirst() . " LIMIT 8"
        )->fetchAll(PDO::FETCH_ASSOC);

        $categories = $db->pdo->query("
            SELECT * FROM categories WHERE status = 'active' ORDER BY display_order ASC
        ")->fetchAll(PDO::FETCH_ASSOC);

        $trendingStories = [];
        try {
            $trendingStories = $db->pdo->query(
                $this->articleSelect() . " WHERE " . $this->publishedWhere() . "
                AND a.view_count > 0 ORDER BY a.view_count DESC, COALESCE(a.published_at, a.created_at) DESC LIMIT 5"
            )->fetchAll(PDO::FETCH_ASSOC);
            foreach ($trendingStories as &$trendingRow) {
                $trendingRow['view_count'] = (int)$trendingRow['view_count'];
            }
            unset($trendingRow);
        } catch (\Throwable $e) {
            $trendingStories = [];
        }

        $categorySections = [];
        foreach ($categories as $category) {
            if (count($categorySections) >= 3) {
                break;
            }
            $stmt = $db->pdo->prepare(
                $this->articleSelect() . " WHERE " . $this->publishedWhere() . "
                AND a.primary_category_id = ? " . $this->newestFirst() . " LIMIT 6"
            );
            $stmt->execute([(int)$category['id']]);
            $items = $stmt->fetchAll(PDO::FETCH_ASSOC);
            if ($items) {
                $categorySections[] = [
                    'name' => $category['name'],
                    'slug' => $category['slug'],
                    'articles' => $items,
                ];
            }
        }

        $entertainmentSports = [];
        try {
            $entertainmentSports = $db->pdo->query(
                $this->articleSelect() . " WHERE " . $this->publishedWhere() . "
                AND c.slug IN ('entertainment', 'sports') " . $this->newestFirst() . " LIMIT 4"
            )->fetchAll(PDO::FETCH_ASSOC);
        } catch (\Throwable $e) {
            $entertainmentSports = [];
        }

        $moreTiles = [];
        $moreTilesTitle = 'Nigeria & Business';
        try {
            $nigeriaTiles = $db->pdo->query(
                $this->articleSelect() . " WHERE " . $this->publishedWhere() . "
                AND c.slug = 'nigeria' " . $this->newestFirst() . " LIMIT 2"
            )->fetchAll(PDO::FETCH_ASSOC);

            $businessTiles = $db->pdo->query(
                $this->articleSelect() . " WHERE " . $this->publishedWhere() . "
                AND c.slug = 'business' " . $this->newestFirst() . " LIMIT 2"
            )->fetchAll(PDO::FETCH_ASSOC);

            $moreTiles = array_merge($nigeriaTiles, $businessTiles);
        } catch (\Throwable $e) {
            $moreTiles = [];
        }

        $canonicalUrl = self::SITE_URL . '/';
        $structuredData = [
            '@type' => 'WebSite',
            '@id' => self::SITE_URL . '/#website',
            'url' => self::SITE_URL . '/',
            'name' => 'The Daily Monitor',
            'alternateName' => ['The Daily Monitor Nigeria', 'Daily Monitor NG'],
            'description' => 'Breaking news, politics, business, technology and analysis from Nigeria, Africa and the world.',
            'inLanguage' => 'en-NG',
            'publisher' => ['@id' => self::SITE_URL . '/#organization'],
            'potentialAction' => [
                '@type' => 'SearchAction',
                'target' => ['@type' => 'EntryPoint', 'urlTemplate' => self::SITE_URL . '/search?q={search_term_string}'],
                'query-input' => 'required name=search_term_string',
            ],
        ];

        if (!empty($latestArticles)) {
            $structuredData['hasPart'] = array_map(static fn($a) => [
                '@type' => 'NewsArticle',
                'headline' => $a['title'],
                'url' => self::SITE_URL . '/' . $a['category_slug'] . '/' . $a['slug'],
                'datePublished' => date('c', strtotime($a['published_at'] ?? 'now')),
            ], array_slice($latestArticles, 0, 10));
        }

        return $this->render('home', [
            'leadStory' => $leadStory,
            'supportingStories' => $supportingStories,
            'latestArticles' => $latestArticles,
            'categories' => $categories,
            'trendingStories' => $trendingStories,
            'categorySections' => $categorySections,
            'entertainmentSports' => $entertainmentSports,
            'moreTiles' => $moreTiles,
            'moreTilesTitle' => $moreTilesTitle,
            'breakingNewsItem' => $breakingNews ?: null,
            'page' => [
                'title' => 'The Daily Monitor — Nigerian & World News, Clearly Reported',
                'description' => 'Breaking news, politics, business, technology, sports and analysis from Nigeria, Africa and the world. Independent, verified reporting from The Daily Monitor newsroom.',
                'canonical' => $canonicalUrl,
                'image' => $leadStory['featured_image_url'] ?? (self::SITE_URL . '/assets/brand/tdm-og-default.png'),
                'keywords' => ['Nigeria news', 'Nigerian newspapers', 'Africa news', 'breaking news Nigeria', 'politics Nigeria', 'business Nigeria', 'The Daily Monitor'],
                'structuredData' => $structuredData,
            ],
        ]);
    }

    public function article(Request $request, string $category, string $slug)
    {
        $db = Application::$app->db;

        $stmt = $db->pdo->prepare(
            $this->articleSelect() . " WHERE a.slug = ? AND " . $this->publishedWhere() . " LIMIT 1"
        );
        $stmt->execute([$slug]);
        $article = $stmt->fetch(PDO::FETCH_ASSOC);

        if (!$article) {
            $currentPath = '/' . $category . '/' . $slug;
            try {
                $redirect = (new \app\services\RedirectService())->resolve($currentPath);
            } catch (\Throwable $e) {
                $redirect = null;
            }
            if ($redirect) {
                header("Location: " . $redirect['target_path'], true, (int)$redirect['status_code']);
                exit;
            }
            return $this->notFound('The article you are looking for may have been moved, updated, or does not exist.');
        }

        if ($article['category_slug'] !== $category) {
            header("Location: /" . $article['category_slug'] . "/" . $article['slug'], true, 301);
            exit;
        }

        $relStmt = $db->pdo->prepare(
            $this->articleSelect() . " WHERE a.primary_category_id = ? AND a.id != ? AND " . $this->publishedWhere() . "
            ORDER BY a.published_at DESC LIMIT 3"
        );
        $relStmt->execute([(int)$article['primary_category_id'], (int)$article['id']]);
        $relatedArticles = $relStmt->fetchAll(PDO::FETCH_ASSOC);

        $article['tags'] = $this->articleTags((int)$article['id']);

        try {
            $mediaStmt = $db->pdo->prepare(
                "SELECT m.alt_text, m.caption, m.credit FROM media m
                 JOIN article_media am ON am.media_id = m.id
                 WHERE am.article_id = ? ORDER BY am.position ASC, m.id ASC LIMIT 1"
            );
            $mediaStmt->execute([(int)$article['id']]);
            $media = $mediaStmt->fetch(PDO::FETCH_ASSOC);
            if ($media) {
                $article['featured_image_alt'] = $media['alt_text'] ?: $article['title'];
                $article['featured_image_caption'] = $media['caption'] ?: null;
                $article['featured_image_credit'] = $media['credit'] ?: 'The Daily Monitor';
            }
        } catch (\Throwable $e) {
        }

        try {
            $db->pdo->prepare("INSERT INTO article_view_events (uuid, article_id, ip_hash, user_agent, referrer, viewed_at) VALUES (?, ?, ?, ?, ?, NOW())")
               ->execute([
                   sprintf('%s-%s-%s-%s-%s', bin2hex(random_bytes(4)), bin2hex(random_bytes(2)), bin2hex(random_bytes(2)), bin2hex(random_bytes(2)), bin2hex(random_bytes(6))),
                   (int)$article['id'],
                   hash('sha256', ($_SERVER['REMOTE_ADDR'] ?? '') . '|' . gmdate('Y-m-d')),
                   substr($_SERVER['HTTP_USER_AGENT'] ?? '', 0, 255),
                   substr($_SERVER['HTTP_REFERER'] ?? '', 0, 255),
               ]);
            $db->pdo->prepare("UPDATE articles SET view_count = view_count + 1, updated_at = updated_at WHERE id = ?")->execute([(int)$article['id']]);
        } catch (\Throwable $e) {
        }

        $canonicalUrl = self::SITE_URL . '/' . $article['category_slug'] . '/' . $article['slug'];

        $mostRead = [];
        $moreFromSection = [];
        $authorStories = [];
        $prevArticle = null;
        $nextArticle = null;

        try {
            $mostRead = $db->pdo->query(
                $this->articleSelect() . " WHERE " . $this->publishedWhere() . "
                AND a.id != " . (int)$article['id'] . "
                ORDER BY a.view_count DESC, a.published_at DESC LIMIT 5"
            )->fetchAll(PDO::FETCH_ASSOC);

            $moreStmt = $db->pdo->prepare(
                $this->articleSelect() . " WHERE a.primary_category_id = ? AND a.id != ? AND " . $this->publishedWhere() . "
                ORDER BY a.published_at DESC LIMIT 5"
            );
            $moreStmt->execute([(int)$article['primary_category_id'], (int)$article['id']]);
            $moreFromSection = $moreStmt->fetchAll(PDO::FETCH_ASSOC);

            $authorStmt = $db->pdo->prepare(
                $this->articleSelect() . " WHERE a.author_id = ? AND a.id != ? AND " . $this->publishedWhere() . "
                ORDER BY a.published_at DESC LIMIT 3"
            );
            $authorStmt->execute([(int)$article['author_id'], (int)$article['id']]);
            $authorStories = $authorStmt->fetchAll(PDO::FETCH_ASSOC);

            $prevStmt = $db->pdo->prepare(
                $this->articleSelect() . " WHERE a.published_at < ? AND " . $this->publishedWhere() . "
                ORDER BY a.published_at DESC LIMIT 1"
            );
            $prevStmt->execute([$article['published_at']]);
            $prevArticle = $prevStmt->fetch(PDO::FETCH_ASSOC) ?: null;

            $nextStmt = $db->pdo->prepare(
                $this->articleSelect() . " WHERE a.published_at > ? AND " . $this->publishedWhere() . "
                ORDER BY a.published_at ASC LIMIT 1"
            );
            $nextStmt->execute([$article['published_at']]);
            $nextArticle = $nextStmt->fetch(PDO::FETCH_ASSOC) ?: null;
        } catch (\Throwable $e) {
        }

        return $this->render('article', [
            'article' => $article,
            'relatedArticles' => $relatedArticles,
            'mostRead' => $mostRead,
            'moreFromSection' => $moreFromSection,
            'authorStories' => $authorStories,
            'prevArticle' => $prevArticle,
            'nextArticle' => $nextArticle,
            'page' => $this->articlePage($article, $canonicalUrl, $relatedArticles),
        ]);
    }

    public function articleByUuid(Request $request, string $uuid)
    {
        $db = Application::$app->db;
        $stmt = $db->pdo->prepare("
            SELECT a.slug, a.status, a.published_at, c.slug AS category_slug
            FROM articles a
            LEFT JOIN categories c ON c.id = a.primary_category_id
            WHERE a.uuid = ? LIMIT 1
        ");
        $stmt->execute([$uuid]);
        $row = $stmt->fetch(PDO::FETCH_ASSOC);

        if (!$row) {
            return $this->notFound('The article you are looking for may have been moved, updated, or does not exist.');
        }

        if (($row['status'] ?? '') !== 'published' || empty($row['published_at'])) {
            return $this->notFound('That article is not published yet.');
        }

        header('Location: /' . ($row['category_slug'] ?: 'news') . '/' . $row['slug'], true, 301);
        exit;
    }

    public function category(Request $request, string $slug)
    {
        $db = Application::$app->db;

        $catStmt = $db->pdo->prepare("SELECT * FROM categories WHERE slug = ? AND status = 'active' LIMIT 1");
        $catStmt->execute([$slug]);
        $category = $catStmt->fetch(PDO::FETCH_ASSOC);

        if (!$category) {
            return $this->notFound('The news desk you requested does not exist.');
        }

        $countStmt = $db->pdo->prepare("SELECT COUNT(*) FROM articles a WHERE a.primary_category_id = ? AND " . $this->publishedWhere());
        $countStmt->execute([(int)$category['id']]);
        $total = (int)$countStmt->fetchColumn();

        $page = $this->pageNumber();
        $totalPages = max(1, (int)ceil($total / self::PER_PAGE));
        $page = min($page, $totalPages);
        $offset = ($page - 1) * self::PER_PAGE;

        $artStmt = $db->pdo->prepare(
            $this->articleSelect() . " WHERE a.primary_category_id = ? AND " . $this->publishedWhere() . "
            ORDER BY a.published_at DESC LIMIT " . self::PER_PAGE . " OFFSET " . (int)$offset
        );
        $artStmt->execute([(int)$category['id']]);
        $articles = $artStmt->fetchAll(PDO::FETCH_ASSOC);

        if ($page === 1 && !empty($articles)) {
            $featuredStmt = $db->pdo->prepare(
                $this->articleSelect() . " WHERE a.primary_category_id = ? AND a.is_featured = 1 AND " . $this->publishedWhere() . "
                ORDER BY a.published_at DESC LIMIT 1"
            );
            $featuredStmt->execute([(int)$category['id']]);
            $featured = $featuredStmt->fetch(PDO::FETCH_ASSOC);

            if ($featured) {
                $articles = array_values(array_filter($articles, static fn($a) => (int)$a['id'] !== (int)$featured['id']));
                array_unshift($articles, $featured);
            }
        }

        $subcategories = [];
        try {
            $subStmt = $db->pdo->prepare("SELECT name, slug FROM categories WHERE parent_id = ? AND status = 'active' ORDER BY display_order, name");
            $subStmt->execute([(int)$category['id']]);
            $subcategories = $subStmt->fetchAll(PDO::FETCH_ASSOC);
        } catch (\Throwable $e) {
        }

        $canonicalUrl = self::SITE_URL . '/' . $category['slug'] . ($page > 1 ? '?page=' . $page : '');
        $desc = trim($category['seo_description'] ?: ($category['description'] ?? ''));
        if ($desc === '') {
            $desc = $category['name'] . ' news, analysis and reporting from The Daily Monitor Nigeria.';
        }

        $structuredData = [
            '@type' => 'CollectionPage',
            '@id' => $canonicalUrl,
            'url' => $canonicalUrl,
            'name' => $category['name'] . ' News — The Daily Monitor',
            'description' => $desc,
            'inLanguage' => 'en-NG',
            'isPartOf' => ['@id' => self::SITE_URL . '/#website'],
            'about' => ['@type' => 'Thing', 'name' => $category['name'] . ' news'],
        ];

        if (!empty($articles)) {
            $structuredData['mainEntity'] = [
                '@type' => 'ItemList',
                'itemListOrder' => 'https://schema.org/ItemListOrderDescending',
                'numberOfItems' => count($articles),
                'itemListElement' => array_map(static fn($a, $i) => [
                    '@type' => 'ListItem',
                    'position' => $i + 1,
                    'url' => self::SITE_URL . '/' . $a['category_slug'] . '/' . $a['slug'],
                    'name' => $a['title'],
                ], $articles, array_keys($articles)),
            ];
        }

        return $this->render('category', [
            'category' => $category,
            'articles' => $articles,
            'subcategories' => $subcategories,
            'currentPage' => $page,
            'totalPages' => $totalPages,
            'total' => $total,
            'page' => [
                'title' => ($category['seo_title'] ?: $category['name'] . ' News — Latest Reports') . ' | The Daily Monitor',
                'description' => $desc,
                'canonical' => $canonicalUrl,
                'image' => $articles[0]['featured_image_url'] ?? (self::SITE_URL . '/assets/brand/tdm-og-default.png'),
                'keywords' => [$category['name'] . ' news', $category['name'] . ' Nigeria', 'The Daily Monitor ' . $category['name'], 'latest ' . strtolower($category['name']) . ' news'],
                'robots' => $total === 0 ? 'noindex, follow' : 'index, follow, max-image-preview:large, max-snippet:-1, max-video-preview:-1',
                'breadcrumbs' => ['/' . $category['slug'] => $category['name']],
                'structuredData' => $structuredData,
            ],
        ]);
    }

    public function search(Request $request)
    {
        $db = Application::$app->db;

        $term = trim((string)($_GET['q'] ?? ''));
        $categorySlug = trim((string)($_GET['category'] ?? ''));
        $sort = ($_GET['sort'] ?? 'relevance') === 'newest' ? 'newest' : 'relevance';

        $categories = $db->pdo->query("SELECT name, slug FROM categories WHERE status = 'active' ORDER BY display_order ASC")->fetchAll(PDO::FETCH_ASSOC);

        $results = [];
        $total = 0;
        $page = $this->pageNumber();
        $totalPages = 1;

        if ($term !== '') {
            $where = [$this->publishedWhere()];
            $params = [];

            $like = '%' . $term . '%';
            $where[] = "(a.title LIKE ? OR a.excerpt LIKE ? OR a.body LIKE ? OR c.name LIKE ? OR EXISTS (
                SELECT 1 FROM article_tags at
                JOIN tags t ON t.id = at.tag_id
                WHERE at.article_id = a.id AND (t.name LIKE ? OR t.slug LIKE ?)
            ))";
            array_push($params, $like, $like, $like, $like, $like, $like);

            if ($categorySlug !== '') {
                $where[] = "c.slug = ?";
                $params[] = $categorySlug;
            }

            $whereSql = implode(' AND ', $where);

            $countStmt = $db->pdo->prepare("
                SELECT COUNT(DISTINCT a.id) FROM articles a
                JOIN categories c ON a.primary_category_id = c.id
                WHERE $whereSql
            ");
            $countStmt->execute($params);
            $total = (int)$countStmt->fetchColumn();

            $totalPages = max(1, (int)ceil($total / self::PER_PAGE));
            $page = min($page, $totalPages);
            $offset = ($page - 1) * self::PER_PAGE;

            $order = $sort === 'newest'
                ? 'a.published_at DESC'
                : "CASE WHEN a.title LIKE ? THEN 0 WHEN a.excerpt LIKE ? THEN 1 ELSE 2 END, a.published_at DESC";

            $sql = $this->articleSelect() . " WHERE $whereSql ORDER BY $order LIMIT " . self::PER_PAGE . " OFFSET " . (int)$offset;
            $queryParams = $sort === 'newest' ? $params : array_merge([$like, $like], $params);

            $stmt = $db->pdo->prepare($sql);
            $stmt->execute($queryParams);
            $results = $stmt->fetchAll(PDO::FETCH_ASSOC);
        }

        return $this->render('search', [
            'term' => $term,
            'results' => $results,
            'total' => $total,
            'categories' => $categories,
            'activeCategory' => $categorySlug,
            'sort' => $sort,
            'currentPage' => $page,
            'totalPages' => $totalPages,
            'page' => [
                'title' => ($term !== '' ? 'Search: ' . $term : 'Search the Newsroom') . ' | The Daily Monitor',
                'description' => 'Search verified reporting across every desk at The Daily Monitor — Nigeria, politics, world, business, technology, sports and opinion.',
                'canonical' => self::SITE_URL . '/search' . ($term !== '' ? '?q=' . urlencode($term) : ''),
                'robots' => 'noindex, follow',
            ],
        ]);
    }

    public function tag(Request $request, string $slug)
    {
        $db = Application::$app->db;

        $tagStmt = $db->pdo->prepare("SELECT * FROM tags WHERE slug = ? LIMIT 1");
        $tagStmt->execute([$slug]);
        $tag = $tagStmt->fetch(PDO::FETCH_ASSOC);

        if (!$tag) {
            return $this->notFound('The topic you requested does not exist.');
        }

        $countStmt = $db->pdo->prepare("
            SELECT COUNT(DISTINCT a.id) FROM articles a
            JOIN article_tags at ON at.article_id = a.id
            WHERE at.tag_id = ? AND " . $this->publishedWhere()
        );
        $countStmt->execute([(int)$tag['id']]);
        $total = (int)$countStmt->fetchColumn();

        $page = $this->pageNumber();
        $totalPages = max(1, (int)ceil($total / self::PER_PAGE));
        $page = min($page, $totalPages);
        $offset = ($page - 1) * self::PER_PAGE;

        $stmt = $db->pdo->prepare(
            $this->articleSelect() . "
            JOIN article_tags at ON at.article_id = a.id
            WHERE at.tag_id = ? AND " . $this->publishedWhere() . "
            ORDER BY a.published_at DESC LIMIT " . self::PER_PAGE . " OFFSET " . (int)$offset
        );
        $stmt->execute([(int)$tag['id']]);
        $articles = $stmt->fetchAll(PDO::FETCH_ASSOC);

        $canonicalUrl = self::SITE_URL . '/tag/' . $tag['slug'] . ($page > 1 ? '?page=' . $page : '');

        return $this->render('tag', [
            'tag' => $tag,
            'articles' => $articles,
            'total' => $total,
            'currentPage' => $page,
            'totalPages' => $totalPages,
            'page' => [
                'title' => $tag['name'] . ' News & Analysis | The Daily Monitor',
                'description' => 'Published reporting tagged "' . $tag['name'] . '" from The Daily Monitor newsroom.',
                'canonical' => $canonicalUrl,
                'image' => $articles[0]['featured_image_url'] ?? (self::SITE_URL . '/assets/brand/tdm-og-default.png'),
                'keywords' => [$tag['name'], $tag['name'] . ' news', 'The Daily Monitor'],
                'robots' => $total === 0 ? 'noindex, follow' : 'index, follow, max-image-preview:large, max-snippet:-1',
                'structuredData' => [
                    '@type' => 'CollectionPage',
                    '@id' => $canonicalUrl,
                    'url' => $canonicalUrl,
                    'name' => $tag['name'],
                    'inLanguage' => 'en-NG',
                ],
            ],
        ]);
    }

    private function staticPage(string $view, string $pageTitle, string $pageDescription, array $extra = [])
    {
        $path = parse_url($_SERVER['REQUEST_URI'] ?? '/', PHP_URL_PATH) ?: '/';
        $slugWord = ucwords(str_replace('-', ' ', trim($path, '/')));
        return $this->render($view, array_merge([
            'page' => [
                'title' => $pageTitle,
                'description' => $pageDescription,
                'canonical' => self::SITE_URL . $path,
                'keywords' => array_values(array_filter([$slugWord, 'The Daily Monitor', 'Nigeria news', 'Nigerian newspaper', 'editorial standards'])),
                'structuredData' => [
                    '@type' => 'AboutPage',
                    '@id' => self::SITE_URL . $path,
                    'url' => self::SITE_URL . $path,
                    'name' => $pageTitle,
                    'description' => $pageDescription,
                    'inLanguage' => 'en-NG',
                    'isPartOf' => ['@id' => self::SITE_URL . '/#organization'],
                ],
            ],
        ], $extra));
    }

    public function about()
    {
        return $this->staticPage('pages/about', 'About The Daily Monitor — Independent Nigerian Journalism', 'The Daily Monitor is an independent digital-first news organisation in Lagos reporting on Nigeria, Africa and the world with verified, fearless journalism.');
    }

    public function newsletter()
    {
        $status = trim((string)($_GET['newsletter'] ?? ''));
        $messages = [
            'ok' => ['Your subscription is confirmed. The next briefing lands in your inbox.', 'success'],
            'invalid' => ['Please enter a valid email address.', 'error'],
            'error' => ['Something went wrong. Please try again shortly.', 'error'],
        ];
        $notice = $messages[$status] ?? null;

        return $this->staticPage(
            'pages/newsletter',
            'The Daily Briefing — Subscribe | The Daily Monitor',
            'Get Nigeria\'s essential headlines and deep-dive analysis delivered to your inbox every morning. Free, and you can unsubscribe at any time.',
            [
                'notice' => $notice,
                'page' => [
                    'title' => 'The Daily Briefing — Subscribe | The Daily Monitor',
                    'description' => 'Get Nigeria\'s essential headlines and deep-dive analysis delivered to your inbox every morning. Free, and you can unsubscribe at any time.',
                    'canonical' => self::SITE_URL . '/newsletter',
                    'keywords' => ['newsletter', 'daily briefing', 'Nigeria news', 'The Daily Monitor'],
                    'structuredData' => [
                        '@type' => 'WebPage',
                        '@id' => self::SITE_URL . '/newsletter',
                        'url' => self::SITE_URL . '/newsletter',
                        'name' => 'The Daily Briefing',
                        'inLanguage' => 'en-NG',
                        'isPartOf' => ['@id' => self::SITE_URL . '/#organization'],
                    ],
                ],
            ]
        );
    }

    public function contact()
    {
        return $this->staticPage('pages/contact', 'Contact The Daily Monitor — News Tips & Enquiries', 'Contact The Daily Monitor newsroom for confidential news tips, correction requests, editorial enquiries or advertising partnerships.', [
            'page' => [
                'title' => 'Contact The Daily Monitor — News Tips & Enquiries',
                'description' => 'Contact The Daily Monitor newsroom for confidential news tips, correction requests, editorial enquiries or advertising partnerships.',
                'canonical' => self::SITE_URL . '/contact',
                'structuredData' => [
                    '@type' => 'ContactPage',
                    '@id' => self::SITE_URL . '/contact',
                    'url' => self::SITE_URL . '/contact',
                    'name' => 'Contact The Daily Monitor',
                    'inLanguage' => 'en-NG',
                ],
            ],
        ]);
    }

    public function submitContact()
    {
        if (!csrf_valid()) {
            return $this->contactPageWithFlash('Your session expired. Please submit the form again.', 'error');
        }

        if (honeypot_triggered()) {
            header('Location: /contact?sent=1', true, 303);
            exit;
        }

        $ipKey = 'contact_' . hash('sha256', $_SERVER['REMOTE_ADDR'] ?? '');
        if (!$this->rateLimit($ipKey, 5, 600)) {
            return $this->contactPageWithFlash('Too many messages sent. Please wait a few minutes and try again.', 'error');
        }

        $type = trim((string)($_POST['type'] ?? 'general'));
        $allowedTypes = ['news_tip', 'correction', 'advertising', 'general'];
        if (!in_array($type, $allowedTypes, true)) {
            $type = 'general';
        }

        $name = trim((string)($_POST['name'] ?? ''));
        $email = trim((string)($_POST['email'] ?? ''));
        $subject = trim((string)($_POST['subject'] ?? ''));
        $message = trim((string)($_POST['message'] ?? ''));

        if ($name === '' || $subject === '' || $message === '' || !filter_var($email, FILTER_VALIDATE_EMAIL)) {
            return $this->contactPageWithFlash('Please complete every required field with a valid email address.', 'error');
        }

        if (mb_strlen($message) > 5000 || preg_match('/(https?:\/\/\S+){4,}/i', $message)) {
            return $this->contactPageWithFlash('Your message looks like spam. Please remove the excessive links and try again.', 'error');
        }

        try {
            Application::$app->db->pdo->prepare(
                "INSERT INTO contact_submissions (uuid, type, name, email, phone, subject, message, status, ip_address) VALUES (?, ?, ?, ?, ?, ?, ?, 'unread', ?)"
            )->execute([
                bin2hex(random_bytes(16)),
                $type,
                mb_substr($name, 0, 150),
                mb_substr($email, 0, 255),
                mb_substr(trim((string)($_POST['phone'] ?? '')), 0, 50) ?: null,
                mb_substr($subject, 0, 255),
                $message,
                substr($_SERVER['REMOTE_ADDR'] ?? '', 0, 45),
            ]);
        } catch (\Throwable $e) {
            return $this->contactPageWithFlash('We could not send your message right now. Please email contact@thedailymonitor.com.ng directly.', 'error');
        }

        header('Location: /contact?sent=1', true, 303);
        exit;
    }

    public function subscribeNewsletter()
    {
        $returnTo = trim((string)($_POST['return_to'] ?? ''));
        $allowedReturn = ['/newsletter', '/contact'];
        if (!in_array($returnTo, $allowedReturn, true)) {
            $returnTo = '/newsletter';
        }
        $anchor = $returnTo === '/newsletter' ? '' : '#newsletter';

        if (!csrf_valid()) {
            header('Location: ' . $returnTo . '?newsletter=invalid' . $anchor, true, 303);
            exit;
        }

        if (honeypot_triggered()) {
            header('Location: ' . $returnTo . '?newsletter=ok' . $anchor, true, 303);
            exit;
        }

        $ipKey = 'newsletter_' . hash('sha256', $_SERVER['REMOTE_ADDR'] ?? '');
        if (!$this->rateLimit($ipKey, 10, 600)) {
            header('Location: ' . $returnTo . '?newsletter=error' . $anchor, true, 303);
            exit;
        }

        $email = trim((string)($_POST['email'] ?? ''));
        $name = trim((string)($_POST['name'] ?? ''));

        if (!filter_var($email, FILTER_VALIDATE_EMAIL)) {
            header('Location: ' . $returnTo . '?newsletter=invalid' . $anchor, true, 303);
            exit;
        }

        try {
            $pdo = Application::$app->db->pdo;
            $existing = $pdo->prepare("SELECT id, status FROM newsletter_subscribers WHERE email = ? LIMIT 1");
            $existing->execute([$email]);
            $row = $existing->fetch(PDO::FETCH_ASSOC);

            if ($row) {
                $pdo->prepare("UPDATE newsletter_subscribers SET status = 'subscribed', unsubscribed_at = NULL, name = COALESCE(NULLIF(?, ''), name) WHERE id = ?")
                    ->execute([mb_substr($name, 0, 150), (int)$row['id']]);
            } else {
                $pdo->prepare("INSERT INTO newsletter_subscribers (uuid, email, name, status, token) VALUES (?, ?, ?, 'subscribed', ?)")
                    ->execute([bin2hex(random_bytes(16)), mb_substr($email, 0, 255), mb_substr($name, 0, 150) ?: null, bin2hex(random_bytes(16))]);
            }
        } catch (\Throwable $e) {
            header('Location: ' . $returnTo . '?newsletter=error' . $anchor, true, 303);
            exit;
        }

        header('Location: ' . $returnTo . '?newsletter=ok' . $anchor, true, 303);
        exit;
    }

    private function rateLimit(string $key, int $max, int $windowSeconds): bool
    {
        $dir = __DIR__ . '/../../storage/cache';
        if (!is_dir($dir)) {
            @mkdir($dir, 0775, true);
        }

        $file = $dir . '/rl_' . preg_replace('/[^a-z0-9_]/i', '', $key) . '.json';
        $now = time();
        $hits = [];

        if (is_file($file)) {
            $decoded = json_decode((string)@file_get_contents($file), true);
            if (is_array($decoded)) {
                $hits = array_values(array_filter($decoded, static fn($t) => is_int($t) && $t > $now - $windowSeconds));
            }
        }

        if (count($hits) >= $max) {
            return false;
        }

        $hits[] = $now;
        @file_put_contents($file, json_encode($hits), LOCK_EX);
        return true;
    }

    private function contactPageWithFlash(string $message, string $kind)
    {
        return $this->staticPage('pages/contact', 'Contact The Daily Monitor — News Tips & Enquiries', 'Contact The Daily Monitor newsroom for confidential news tips, correction requests, editorial enquiries or advertising partnerships.', [
            'flash' => ['message' => $message, 'kind' => $kind],
            'page' => [
                'title' => 'Contact The Daily Monitor — News Tips & Enquiries',
                'description' => 'Contact The Daily Monitor newsroom for confidential news tips, correction requests, editorial enquiries or advertising partnerships.',
                'canonical' => self::SITE_URL . '/contact',
                'robots' => 'noindex, follow',
            ],
        ]);
    }

    private function policyPage(string $slug, string $fallbackTitle, string $fallbackDescription, string $canonical)
    {
        $title = $fallbackTitle;
        $description = $fallbackDescription;
        $body = '';

        try {
            $raw = \app\models\SystemSetting::get('policy_' . $slug, '');
            if ($raw !== '') {
                $decoded = json_decode($raw, true);
                if (is_array($decoded)) {
                    $title = trim((string)($decoded['title'] ?? $fallbackTitle)) ?: $fallbackTitle;
                    $description = trim((string)($decoded['description'] ?? $fallbackDescription)) ?: $fallbackDescription;
                    $body = (string)($decoded['body'] ?? '');
                }
            }
        } catch (\Throwable $e) {
        }

        return $this->render('pages/policy', [
            'title' => $title,
            'policyBody' => $body,
            'policyDescription' => $description,
            'page' => [
                'title' => $title . ' | The Daily Monitor',
                'description' => $description,
                'canonical' => $canonical,
                'structuredData' => [
                    '@type' => 'WebPage',
                    '@id' => $canonical,
                    'url' => $canonical,
                    'name' => $title,
                    'inLanguage' => 'en-NG',
                    'isPartOf' => ['@id' => self::SITE_URL . '/#website'],
                ],
            ],
        ]);
    }

    public function editorialPolicy()
    {
        return $this->policyPage('editorial-policy', 'Editorial Policy & Standards', 'The editorial independence, sourcing, verification and commercial separation standards followed by The Daily Monitor newsroom.', self::SITE_URL . '/editorial-policy');
    }

    public function correctionsPolicy()
    {
        return $this->policyPage('corrections-policy', 'Corrections & Transparency Policy', 'How The Daily Monitor corrects factual errors promptly, transparently and without quietly rewriting published reporting.', self::SITE_URL . '/corrections-policy');
    }

    public function privacyPolicy()
    {
        return $this->policyPage('privacy-policy', 'Privacy Policy', 'How The Daily Monitor collects, uses, stores and protects reader data under the Nigeria Data Protection Act.', self::SITE_URL . '/privacy-policy');
    }

    public function advertisingPolicy()
    {
        return $this->policyPage('advertising-policy', 'Advertising Policy', 'The rules governing advertising, sponsored content and branded partnerships at The Daily Monitor.', self::SITE_URL . '/advertising-policy');
    }

    public function terms()
    {
        return $this->policyPage('terms', 'Terms of Use', 'The terms that govern access to and use of The Daily Monitor website and journalism.', self::SITE_URL . '/terms');
    }

    public function advertise()
    {
        return $this->staticPage('pages/advertise', 'Advertise With The Daily Monitor — Media Kit & Rates', 'Reach decision-makers across Nigeria and the global diaspora with display, sponsored content and branded partnerships.', ['title' => 'Advertise With Us']);
    }

    public function writeForUs()
    {
        return $this->staticPage('pages/write-for-us', 'Write For Us — Pitch The Daily Monitor Newsroom', 'Pitch original reporting, analysis and commentary to The Daily Monitor. Read our contributor guidelines and editorial standards.', ['title' => 'Write For Us']);
    }

    public function author(Request $request, string $username)
    {
        $db = Application::$app->db;

        $userStmt = $db->pdo->prepare(
            "SELECT id, uuid, username, first_name, last_name, bio, avatar FROM users WHERE username = ? AND deleted_at IS NULL LIMIT 1"
        );
        $userStmt->execute([$username]);
        $user = $userStmt->fetch(PDO::FETCH_ASSOC);

        if (!$user) {
            return $this->notFound('The contributor profile you requested does not exist.');
        }

        $countStmt = $db->pdo->prepare("SELECT COUNT(*) FROM articles a WHERE a.author_id = ? AND " . $this->publishedWhere());
        $countStmt->execute([(int)$user['id']]);
        $total = (int)$countStmt->fetchColumn();

        $page = $this->pageNumber();
        $totalPages = max(1, (int)ceil($total / self::PER_PAGE));
        $page = min($page, $totalPages);
        $offset = ($page - 1) * self::PER_PAGE;

        $artStmt = $db->pdo->prepare(
            $this->articleSelect() . " WHERE a.author_id = ? AND " . $this->publishedWhere() . "
            ORDER BY a.published_at DESC LIMIT " . self::PER_PAGE . " OFFSET " . (int)$offset
        );
        $artStmt->execute([(int)$user['id']]);
        $articles = $artStmt->fetchAll(PDO::FETCH_ASSOC);

        $authorName = $this->authorName($user);
        $canonicalUrl = self::SITE_URL . '/author/' . $user['username'];
        $bio = trim(strip_tags($user['bio'] ?? '')) ?: ($authorName . ' reports for The Daily Monitor.');

        return $this->render('author', [
            'author' => $user,
            'authorName' => $authorName,
            'articles' => $articles,
            'total' => $total,
            'currentPage' => $page,
            'totalPages' => $totalPages,
            'page' => [
                'title' => $authorName . ' — Reporter, The Daily Monitor',
                'description' => mb_substr($bio, 0, 155),
                'canonical' => $canonicalUrl,
                'image' => $articles[0]['featured_image_url'] ?? (self::SITE_URL . '/assets/brand/tdm-og-default.png'),
                'keywords' => [$authorName, 'The Daily Monitor reporter', 'Nigerian journalist'],
                'breadcrumbs' => ['/author' => 'Contributors', '/author/' . $user['username'] => $authorName],
                'structuredData' => [
                    '@type' => 'ProfilePage',
                    '@id' => $canonicalUrl,
                    'url' => $canonicalUrl,
                    'name' => $authorName,
                    'inLanguage' => 'en-NG',
                    'mainEntity' => [
                        '@type' => 'Person',
                        'name' => $authorName,
                        'description' => $bio,
                        'jobTitle' => 'Reporter',
                        'worksFor' => ['@id' => self::SITE_URL . '/#organization'],
                        'url' => $canonicalUrl,
                    ],
                ],
            ],
        ]);
    }
}
