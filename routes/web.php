<?php

/** @var \core\Router $router */

use app\controllers\AdminContentController;
use app\controllers\AdminController;
use app\controllers\AdminSettingsController;
use app\controllers\AdminUserController;
use app\controllers\AnalyticsCollectController;
use app\controllers\AnalyticsController;
use app\controllers\HomeController;
use app\controllers\SystemController;
use core\middlewares\AdminAuthMiddleware;

$router->post('/analytics/collect', [AnalyticsCollectController::class, 'collect']);

// Temporary: production migrations. Runs outside /managedm, remove when no longer needed.
$router->get('/system/migrate', [SystemController::class, 'migrate']);
$router->post('/system/migrate', [SystemController::class, 'migrateRun']);

$router->get('/managedm/login', [AdminController::class, 'login']);
$router->post('/managedm/login', [AdminController::class, 'login']);
$router->post('/managedm/logout', [AdminController::class, 'logout']);

$router->get('/managedm', function () {
    header('Location: /managedm/dashboard', true, 302);
    exit;
});

$router->group(['prefix' => '/managedm', 'middleware' => [new AdminAuthMiddleware(['/managedm/login', '/managedm/logout'])]], function (\core\Router $router) {

$router->get('/dashboard', [AdminController::class, 'index']);
$router->get('/articles', [AdminController::class, 'articles']);
$router->get('/articles/create', [AdminController::class, 'articleForm']);
$router->post('/articles/create', [AdminController::class, 'articleSave']);
$router->get('/articles/edit/{uuid}', [AdminController::class, 'articleForm']);
$router->post('/articles/edit/{uuid}', [AdminController::class, 'articleSave']);
$router->post('/articles/{uuid}/status', [AdminController::class, 'articleStatus']);
$router->post('/articles/{uuid}/archive', [AdminController::class, 'articleArchive']);
$router->post('/articles/{uuid}/restore', [AdminController::class, 'articleRestore']);
$router->post('/articles/{uuid}/revision/{revisionId}/restore', [AdminController::class, 'revisionRestore']);

// Admin: taxonomy
$router->get('/categories', [AdminContentController::class, 'categories']);
$router->post('/categories/create', [AdminContentController::class, 'categorySave']);
$router->post('/categories/edit/{id}', [AdminContentController::class, 'categorySave']);
$router->post('/categories/{id}/delete', [AdminContentController::class, 'categoryDelete']);

$router->get('/tags', [AdminContentController::class, 'tags']);
$router->post('/tags/create', [AdminContentController::class, 'tagSave']);
$router->post('/tags/{id}/rename', [AdminContentController::class, 'tagRename']);
$router->post('/tags/{id}/delete', [AdminContentController::class, 'tagDelete']);

// Admin: media
$router->get('/media', [AdminContentController::class, 'media']);
$router->get('/media/list', [AdminContentController::class, 'mediaList']);
$router->post('/media/upload', [AdminContentController::class, 'mediaUpload']);
$router->get('/media/edit/{id}', [AdminContentController::class, 'mediaEdit']);
$router->post('/media/edit/{id}', [AdminContentController::class, 'mediaSave']);

// Admin: breaking news
$router->get('/breaking', [AdminContentController::class, 'breaking']);
$router->get('/breaking/create', [AdminContentController::class, 'breakingForm']);
$router->post('/breaking/create', [AdminContentController::class, 'breakingSave']);
$router->get('/breaking/edit/{id}', [AdminContentController::class, 'breakingForm']);
$router->post('/breaking/edit/{id}', [AdminContentController::class, 'breakingSave']);
$router->post('/breaking/{id}/toggle', [AdminContentController::class, 'breakingToggle']);
$router->post('/breaking/{id}/delete', [AdminContentController::class, 'breakingDelete']);

// Admin: homepage curation
$router->get('/homepage', [AdminContentController::class, 'homepage']);
$router->post('/homepage', [AdminContentController::class, 'homepageSave']);
$router->post('/homepage/{id}/clear', [AdminContentController::class, 'homepageClear']);

// Admin: newsletter
$router->get('/newsletter', [AdminContentController::class, 'newsletter']);
$router->get('/newsletter/export', [AdminContentController::class, 'newsletterExport']);

// Admin: contact inbox
$router->get('/contact', [AdminContentController::class, 'contact']);
$router->post('/contact/{id}/status', [AdminContentController::class, 'contactStatus']);

// Admin: redirects
$router->get('/redirects', [AdminContentController::class, 'redirects']);
$router->post('/redirects', [AdminContentController::class, 'redirectSave']);
$router->post('/redirects/{id}/delete', [AdminContentController::class, 'redirectDelete']);

// Admin: audit log
$router->get('/audit', [AdminContentController::class, 'audit']);

// Admin: site settings
$router->get('/settings', [AdminSettingsController::class, 'index']);
$router->post('/settings', [AdminSettingsController::class, 'save']);

// Admin: analytics
$router->get('/analytics', [AnalyticsController::class, 'index']);
$router->get('/analytics/realtime', [AnalyticsController::class, 'realtime']);
$router->get('/analytics/realtime/data', [AnalyticsController::class, 'realtimeData']);
$router->get('/analytics/acquisition', [AnalyticsController::class, 'acquisition']);
$router->get('/analytics/pages', [AnalyticsController::class, 'pages']);
$router->get('/analytics/events', [AnalyticsController::class, 'events']);
$router->get('/analytics/conversions', [AnalyticsController::class, 'conversions']);
$router->get('/analytics/devices', [AnalyticsController::class, 'devices']);
$router->get('/analytics/geo', [AnalyticsController::class, 'geo']);
$router->get('/analytics/export', [AnalyticsController::class, 'export']);
$router->get('/analytics/settings', [AnalyticsController::class, 'settings']);
$router->post('/analytics/settings', [AnalyticsController::class, 'settingsSave']);
$router->post('/analytics/settings/conversion', [AnalyticsController::class, 'conversionSave']);
$router->post('/analytics/settings/conversion/{id}/toggle', [AnalyticsController::class, 'conversionToggle']);
$router->post('/analytics/settings/purge', [AnalyticsController::class, 'purge']);

// Admin: users
$router->get('/users', [AdminUserController::class, 'index']);
$router->get('/users/create', [AdminUserController::class, 'form']);
$router->post('/users/create', [AdminUserController::class, 'save']);
$router->get('/users/edit/{uuid}', [AdminUserController::class, 'form']);
$router->post('/users/edit/{uuid}', [AdminUserController::class, 'save']);
$router->post('/users/{uuid}/toggle', [AdminUserController::class, 'toggle']);

});

$router->get('/admin', function () {
    header('Location: /managedm/dashboard', true, 301);
    exit;
});
$router->get('/admin/login', function () {
    header('Location: /managedm/login', true, 301);
    exit;
});

// Core pages
$router->get('/', [HomeController::class, 'index']);
$router->get('/search', [HomeController::class, 'search']);
$router->get('/tag/{slug}', [HomeController::class, 'tag']);

// Corporate and editorial
$router->get('/about', [HomeController::class, 'about']);
$router->get('/newsletter', [HomeController::class, 'newsletter']);
$router->get('/contact', [HomeController::class, 'contact']);
$router->post('/contact/submit', [HomeController::class, 'submitContact']);
$router->post('/newsletter/subscribe', [HomeController::class, 'subscribeNewsletter']);
$router->get('/editorial-policy', [HomeController::class, 'editorialPolicy']);
$router->get('/corrections-policy', [HomeController::class, 'correctionsPolicy']);
$router->get('/privacy-policy', [HomeController::class, 'privacyPolicy']);
$router->get('/advertising-policy', [HomeController::class, 'advertisingPolicy']);
$router->get('/terms', [HomeController::class, 'terms']);
$router->get('/advertise', [HomeController::class, 'advertise']);
$router->get('/write-for-us', [HomeController::class, 'writeForUs']);

// SEO endpoints
$router->get('/robots', [\app\controllers\SeoController::class, 'robots']);
$router->get('/llms', [\app\controllers\SeoController::class, 'llms']);
$router->get('/sitemap', [\app\controllers\SeoController::class, 'sitemap']);
$router->get('/news-sitemap', [\app\controllers\SeoController::class, 'newsSitemap']);
$router->get('/robots.txt', [\app\controllers\SeoController::class, 'robots']);
$router->get('/llms.txt', [\app\controllers\SeoController::class, 'llms']);
$router->get('/sitemap.xml', [\app\controllers\SeoController::class, 'sitemap']);
$router->get('/news-sitemap.xml', [\app\controllers\SeoController::class, 'newsSitemap']);

// Brand assets
$router->get('/favicon.ico', function () {
    $svg = __DIR__ . '/../assets/brand/favicon.svg';
    if (is_file($svg)) {
        header('Content-Type: image/svg+xml');
        header('Cache-Control: public, max-age=86400');
        readfile($svg);
        exit;
    }
    http_response_code(204);
    exit;
});

// Article by permanent UUID (301 to canonical path)
$router->get('/article/{uuid}', [HomeController::class, 'articleByUuid']);

// Contributor profile pages
$router->get('/author/{username}', [HomeController::class, 'author']);

// Editorial categories
$categories = [
    'nigeria', 'politics', 'world', 'africa', 'business',
    'technology', 'education', 'entertainment', 'sports',
    'lifestyle', 'health-science', 'opinion',
];

foreach ($categories as $cat) {
    $router->get('/' . $cat, function (\core\Request $request) use ($cat) {
        $controller = new HomeController();
        return $controller->category($request, $cat);
    });
}

// Canonical article path: /{category}/{slug}
$router->get('/{category}/{slug}', [HomeController::class, 'article']);
