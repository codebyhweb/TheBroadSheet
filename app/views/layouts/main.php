<?php
$currentPath = parse_url($_SERVER['REQUEST_URI'] ?? '/', PHP_URL_PATH) ?: '/';
$navItems = [['label' => 'Home', 'href' => '/', 'children' => []]];
$mobileMenu = [];
$menuCategories = [];
try {
    $menuCategories = \core\Application::$app->db->pdo->query(
        "SELECT id, name, slug, parent_id FROM categories WHERE status = 'active' AND deleted_at IS NULL ORDER BY display_order, name"
    )->fetchAll(\PDO::FETCH_ASSOC);
} catch (\Throwable $e) {
    $menuCategories = [];
}
$menuByParent = [];
foreach ($menuCategories as $menuCategory) {
    $menuByParent[(int) ($menuCategory['parent_id'] ?? 0)][] = $menuCategory;
}

$maxPrimary = 8;
$primaryCount = 0;
$overflowItems = [];

foreach ($menuByParent[0] ?? [] as $top) {
    $children = [];
    foreach ($menuByParent[(int) $top['id']] ?? [] as $child) {
        $children[] = ['label' => $child['name'], 'href' => '/' . $child['slug']];
    }
    $entry = ['label' => $top['name'], 'href' => '/' . $top['slug'], 'children' => $children];

    $mobileMenu[] = $entry;

    if ($primaryCount < $maxPrimary) {
        $navItems[] = $entry;
        $primaryCount++;
    } else {
        $overflowItems[] = ['label' => $entry['label'], 'href' => $entry['href']];
    }
}

$navItems[] = ['label' => 'More', 'href' => '/about', 'children' => $overflowItems];

$navItems[] = ['label' => 'The Monitor', 'href' => '/about', 'children' => [
    ['label' => 'About Us', 'href' => '/about'],
    ['label' => 'Contact & News Tips', 'href' => '/contact'],
    ['label' => 'Write For Us', 'href' => '/write-for-us'],
    ['label' => 'Advertise With Us', 'href' => '/advertise'],
    ['label' => 'Editorial Policy', 'href' => '/editorial-policy'],
    ['label' => 'Corrections Policy', 'href' => '/corrections-policy'],
]];
$socialLinks = [];
foreach (['facebook' => 'Facebook', 'x' => 'X', 'instagram' => 'Instagram'] as $socialKey => $socialLabel) {
    $socialUrl = '';
    try {
        $socialUrl = (string) \app\models\SystemSetting::get('social_' . $socialKey, '');
    } catch (\Throwable $e) {
        $socialUrl = '';
    }
    if ($socialUrl !== '') {
        $socialLinks[] = ['key' => $socialKey, 'label' => $socialLabel, 'url' => $socialUrl];
    }
}

$isActive = static function (string $path) use ($currentPath): bool {
    return $path === '/' ? $currentPath === '/' : str_starts_with($currentPath, $path);
};
$navActive = static function (array $item) use ($isActive): bool {
    if ($isActive($item['href'])) {
        return true;
    }
    foreach ($item['children'] as $child) {
        if ($isActive($child['href'])) {
            return true;
        }
    }
    return false;
};

$siteUrl = 'https://thedailymonitor.com.ng';
$page = array_merge([
    'title' => 'The Daily Monitor — The World, Clearly Reported.',
    'description' => 'Breaking news, politics, business, technology and analysis from Nigeria, Africa and the world.',
    'canonical' => $siteUrl . $currentPath,
    'image' => $siteUrl . '/assets/brand/tdm-og-default.png',
    'imageWidth' => 1200,
    'imageHeight' => 630,
    'ogType' => 'website',
    'robots' => 'index, follow, max-image-preview:large, max-snippet:-1, max-video-preview:-1',
    'keywords' => [],
    'article' => null,
    'structuredData' => null,
], $page ?? []);
$pageTitle = $page['title'];
$pageDescription = $page['description'];
$canonicalUrl = $page['canonical'];
$shareImage = $page['image'];
$ogTitle = $page['title'];
$ogType = $page['ogType'];
$robots = $page['robots'];
$structuredData = $page['structuredData'] ?? [
    '@context' => 'https://schema.org',
    '@type' => 'WebSite',
    'name' => 'The Daily Monitor',
    'alternateName' => ['The Daily Monitor Nigeria', 'Daily Monitor NG'],
    'url' => $siteUrl . '/',
    'inLanguage' => 'en-NG',
    'potentialAction' => [
        '@type' => 'SearchAction',
        'target' => $siteUrl . '/search?q={search_term_string}',
        'query-input' => 'required name=search_term_string',
    ],
];
$organization = [
    '@context' => 'https://schema.org',
    '@type' => 'NewsMediaOrganization',
    '@id' => $siteUrl . '/#organization',
    'name' => 'The Daily Monitor',
    'alternateName' => 'The Daily Monitor Nigeria',
    'url' => $siteUrl . '/',
    'logo' => [
        '@type' => 'ImageObject',
        '@id' => $siteUrl . '/#logo',
        'url' => $siteUrl . '/assets/brand/tdm-logo-horizontal-navy.svg',
        'width' => 560,
        'height' => 64,
        'caption' => 'The Daily Monitor',
    ],
    'image' => ['@id' => $siteUrl . '/#logo'],
    'description' => 'Independent digital-first Nigerian news and media platform reporting on Nigeria, Africa and the world.',
    'email' => 'contact@thedailymonitor.com.ng',
    'foundingDate' => '2026',
    'publishingPrinciples' => $siteUrl . '/editorial-policy',
    'masthead' => $siteUrl . '/about',
    'ethicsPolicy' => $siteUrl . '/editorial-policy',
    'correctionsPolicy' => $siteUrl . '/corrections-policy',
    'diversityPolicy' => $siteUrl . '/editorial-policy',
    'address' => [
        '@type' => 'PostalAddress',
        'addressLocality' => 'Lagos',
        'addressRegion' => 'Lagos State',
        'addressCountry' => 'NG',
    ],
    'contactPoint' => [
        '@type' => 'ContactPoint',
        'contactType' => 'newsroom',
        'email' => 'contact@thedailymonitor.com.ng',
        'availableLanguage' => ['en'],
    ],
];
if ($socialLinks) {
    $organization['sameAs'] = array_column($socialLinks, 'url');
}

$groupActive = static function (array $group) use ($isActive): bool {
    if ($isActive($group['href'])) {
        return true;
    }
    foreach ($group['children'] as $child) {
        if ($isActive($child['href'])) {
            return true;
        }
    }
    return false;
};

$breadcrumb = [
    '@context' => 'https://schema.org',
    '@type' => 'BreadcrumbList',
    'itemListElement' => [[
        '@type' => 'ListItem',
        'position' => 1,
        'name' => 'Home',
        'item' => $siteUrl . '/',
    ]],
];
$crumbPosition = 2;
$segments = array_values(array_filter(explode('/', $currentPath)));
$crumbPath = '';
foreach ($segments as $index => $segment) {
    $crumbPath .= '/' . $segment;
    $breadcrumb['itemListElement'][] = [
        '@type' => 'ListItem',
        'position' => $crumbPosition++,
        'name' => $page['breadcrumbs'][$crumbPath] ?? ucwords(str_replace('-', ' ', $segment)),
        'item' => $siteUrl . $crumbPath,
    ];
}
$graph = [
    '@context' => 'https://schema.org',
    '@graph' => [$organization, $structuredData],
];
if (count($breadcrumb['itemListElement']) > 1) {
    $graph['@graph'][] = $breadcrumb;
}
if (!empty($page['article'])) {
    $graph['@graph'][] = $page['article']['newsArticle'];
}
?>
<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title><?= htmlspecialchars($pageTitle ?? 'The Daily Monitor — The World, Clearly Reported.') ?></title>
    <meta name="description" content="<?= htmlspecialchars($pageDescription ?? 'A digital-first Nigerian news and media platform for local, national, African and international journalism.') ?>">
    <?php if (!empty($page['keywords'])): ?>
    <meta name="keywords" content="<?= htmlspecialchars(implode(', ', $page['keywords'])) ?>">
    <?php endif; ?>
    <meta name="author" content="The Daily Monitor Newsroom">
    <meta name="publisher" content="The Daily Monitor">
    <link rel="canonical" href="<?= htmlspecialchars($canonicalUrl) ?>">
    <link rel="alternate" hreflang="en-NG" href="<?= htmlspecialchars($canonicalUrl) ?>">
    <link rel="alternate" hreflang="x-default" href="<?= htmlspecialchars($canonicalUrl) ?>">
    <meta name="robots" content="<?= htmlspecialchars($robots) ?>">
    <meta name="googlebot" content="<?= htmlspecialchars($robots) ?>">
    <meta name="googlebot-news" content="<?= htmlspecialchars($robots) ?>">
    <meta name="bingbot" content="<?= htmlspecialchars($robots) ?>">
    <meta name="max-image-preview" content="large">
    <meta name="max-snippet" content="-1">
    <meta name="max-video-preview" content="-1">

    <meta property="og:site_name" content="The Daily Monitor">
    <meta property="og:locale" content="en_NG">
    <meta property="og:type" content="<?= htmlspecialchars($ogType) ?>">
    <meta property="og:title" content="<?= htmlspecialchars($ogTitle) ?>">
    <meta property="og:description" content="<?= htmlspecialchars($pageDescription) ?>">
    <meta property="og:url" content="<?= htmlspecialchars($canonicalUrl) ?>">
    <meta property="og:image" content="<?= htmlspecialchars($shareImage) ?>">
    <meta property="og:image:secure_url" content="<?= htmlspecialchars($shareImage) ?>">
    <meta property="og:image:alt" content="<?= htmlspecialchars($ogTitle) ?>">
    <?php if (!empty($page['imageWidth'])): ?>
    <meta property="og:image:width" content="<?= (int)$page['imageWidth'] ?>">
    <meta property="og:image:height" content="<?= (int)$page['imageHeight'] ?>">
    <?php endif; ?>
    <?php if (!empty($page['article'])): ?>
    <meta property="article:published_time" content="<?= htmlspecialchars($page['article']['published']) ?>">
    <meta property="article:modified_time" content="<?= htmlspecialchars($page['article']['modified']) ?>">
    <meta property="article:section" content="<?= htmlspecialchars($page['article']['section']) ?>">
    <meta property="article:author" content="<?= htmlspecialchars($page['article']['author']) ?>">
    <?php foreach (($page['article']['tags'] ?? []) as $tagName): ?>
    <meta property="article:tag" content="<?= htmlspecialchars($tagName) ?>">
    <?php endforeach; ?>
    <?php endif; ?>
    <meta name="twitter:card" content="summary_large_image">
    <meta name="twitter:site" content="@dailymonitorng">
    <meta name="twitter:title" content="<?= htmlspecialchars($ogTitle) ?>">
    <meta name="twitter:description" content="<?= htmlspecialchars($pageDescription) ?>">
    <meta name="twitter:image" content="<?= htmlspecialchars($shareImage) ?>">
    <meta name="twitter:image:alt" content="<?= htmlspecialchars($ogTitle) ?>">

    <link rel="preconnect" href="https://fonts.googleapis.com">
    <link rel="preconnect" href="https://fonts.gstatic.com" crossorigin>
    <link rel="preconnect" href="https://res.cloudinary.com" crossorigin>
    <link rel="dns-prefetch" href="https://res.cloudinary.com">
    <link rel="stylesheet" href="https://fonts.googleapis.com/css2?family=Source+Serif+4:ital,opsz,wght@0,8..60,400..700;1,8..60,400..700&family=Source+Sans+3:wght@400..700&display=swap">
    <link rel="icon" type="image/svg+xml" href="/assets/brand/favicon.svg">
    <link rel="icon" type="image/x-icon" href="/favicon.ico" sizes="any">
    <link rel="apple-touch-icon" href="/assets/brand/favicon-180.png">
    <link rel="apple-touch-icon" href="/assets/brand/tdm-symbol-reverse.svg">
    <link rel="mask-icon" href="/assets/brand/tdm-symbol-navy.svg" color="#101D36">
    <meta name="theme-color" content="#101D36">
    <meta name="msapplication-TileColor" content="#101D36">
    <script src="https://cdn.tailwindcss.com"></script>
    <script>
        tailwind.config = {
            theme: {
                extend: {
                    colors: {
                        navy: '#101D36',
                        'navy-deep': '#0A1324',
                        gold: '#D7B56D',
                        'gold-deep': '#A8822F',
                        paper: '#F5F6F8',
                        ink: '#202631',
                        muted: '#687180',
                        divider: '#E1E5EB',
                        slate: '#3C4A6B',
                        mist: '#C9D1DD',
                        link: '#1B4F9C',
                        breaking: '#C62828',
                        success: '#2E7D32',
                    },
                    fontFamily: {
                        serif: ["'Source Serif 4'", 'Georgia', 'Times New Roman', 'serif'],
                        sans: ["'Source Sans 3'", 'system-ui', 'Segoe UI', 'sans-serif'],
                    },
                },
            },
        };
    </script>
    <script type="application/ld+json"><?= json_encode($graph, JSON_UNESCAPED_SLASHES | JSON_UNESCAPED_UNICODE) ?></script>
</head>
<body class="bg-white font-sans text-ink antialiased">

    <header class="bg-white">
        <div class="border-b border-divider">
            <div class="mx-auto flex max-w-[1240px] flex-col items-center justify-between gap-1.5 px-4 py-2 sm:flex-row sm:gap-3 sm:px-6 lg:px-8">
                <span class="truncate text-center text-[11px] font-medium text-muted"><?= date('l, j F Y') ?> &middot; Nigeria Edition</span>
                <div class="flex shrink-0 items-center gap-2">
                    <a href="/newsletter" class="hidden text-[11px] font-bold uppercase tracking-[0.08em] text-navy sm:inline">Newsletter</a>
                </div>
            </div>
        </div>

        <div class="mx-auto max-w-[1240px] px-4 sm:px-6 lg:px-8">
            <div class="grid grid-cols-[1fr_auto_1fr] items-center gap-2 py-3 lg:py-4">
                <div class="flex items-center justify-self-start">
                    <button type="button" id="mobile-menu-button" class="flex h-11 items-center gap-2 text-sm font-semibold text-navy transition hover:text-gold-deep lg:hidden" aria-label="Open sections menu" aria-controls="mobile-sidebar" aria-expanded="false">
                        <svg viewBox="0 0 24 24" class="h-[24px] w-[24px]" fill="none" stroke="currentColor" stroke-width="1.75" stroke-linecap="round"><path d="M4 7h16M4 12h16M4 17h16"></path></svg>
                    </button>
                    <?php if ($socialLinks): ?>
                    <div class="hidden items-center gap-1 lg:flex">
                        <?php foreach ($socialLinks as $social): ?>
                        <a href="<?= htmlspecialchars($social['url']) ?>" target="_blank" rel="noopener noreferrer me" aria-label="The Daily Monitor on <?= htmlspecialchars($social['label']) ?>" class="flex h-9 w-9 items-center justify-center border border-divider text-navy transition hover:border-navy hover:bg-navy hover:text-white">
                            <?php if ($social['key'] === 'facebook'): ?>
                            <svg viewBox="0 0 24 24" class="h-[15px] w-[15px]" fill="currentColor"><path d="M13.5 21v-7.5h2.6l.4-3h-3V8.6c0-.9.3-1.5 1.5-1.5h1.6V4.4c-.3 0-1.3-.1-2.4-.1-2.4 0-4 1.4-4 4.1v2.1H7.5v3h2.7V21h3.3z"></path></svg>
                            <?php elseif ($social['key'] === 'x'): ?>
                            <svg viewBox="0 0 24 24" class="h-[14px] w-[14px]" fill="currentColor"><path d="M17.5 3h3.1l-6.8 7.8L21.8 21h-6.2l-4.9-6.3L5.1 21H2l7.3-8.3L2.4 3h6.4l4.4 5.8L17.5 3zm-1.1 16.1h1.7L7.7 4.8H5.9l10.5 14.3z"></path></svg>
                            <?php else: ?>
                            <svg viewBox="0 0 24 24" class="h-[15px] w-[15px]" fill="none" stroke="currentColor" stroke-width="1.75"><rect x="3.5" y="3.5" width="17" height="17" rx="5"></rect><circle cx="12" cy="12" r="3.9"></circle><circle cx="17.2" cy="6.8" r="1" fill="currentColor" stroke="none"></circle></svg>
                            <?php endif; ?>
                        </a>
                        <?php endforeach; ?>
                    </div>
                    <?php endif; ?>
                </div>
                <a href="/" class="flex items-center justify-self-center" aria-label="The Daily Monitor home">
                    <img src="/assets/brand/tdm-logo-horizontal-navy.svg" alt="The Daily Monitor — Nigerian news, Africa and world reporting" width="560" height="64" class="h-7 w-auto sm:h-9 lg:h-10 xl:h-11" fetchpriority="high">
                </a>
                <button type="button" id="search-open" class="flex h-11 items-center gap-2 justify-self-end text-sm font-semibold text-navy transition hover:text-gold-deep" aria-label="Open search" aria-controls="search-modal" aria-expanded="false">
                    <span class="hidden sm:inline">Search</span>
                    <svg viewBox="0 0 24 24" class="h-[22px] w-[22px]" fill="none" stroke="currentColor" stroke-width="1.75" stroke-linecap="round"><circle cx="11" cy="11" r="6.5"></circle><path d="M16 16l4.5 4.5"></path></svg>
                </button>
            </div>
        </div>

        <div class="border-t-2 border-navy">
            <div class="mx-auto max-w-[1240px] px-4 sm:px-6 lg:px-8">
            <nav class="hidden lg:block" aria-label="Main Navigation">
                <div class="flex items-center justify-center gap-0.5">
                    <?php foreach ($navItems as $item): ?>
                        <?php if (empty($item['children'])): ?>
                        <a href="<?= $item['href'] ?>" class="shrink-0 whitespace-nowrap border-b-[3px] px-2 pb-[11px] pt-[13px] text-[14px] font-semibold transition <?= $navActive($item) ? 'border-navy text-navy' : 'border-transparent text-ink hover:border-divider hover:text-navy' ?>"><?= htmlspecialchars($item['label']) ?></a>
                        <?php else: ?>
                        <div class="group relative">
                            <a href="<?= $item['href'] ?>" aria-haspopup="true" class="flex items-center gap-1 whitespace-nowrap border-b-[3px] px-2 pb-[11px] pt-[13px] text-[14px] font-semibold transition <?= $navActive($item) ? 'border-navy text-navy' : 'border-transparent text-ink hover:border-divider hover:text-navy' ?>">
                                <?= htmlspecialchars($item['label']) ?>
                                <svg viewBox="0 0 24 24" class="h-3 w-3 opacity-50 transition-transform group-hover:rotate-180" fill="none" stroke="currentColor" stroke-width="2.2" stroke-linecap="round"><path d="M6 9l6 6 6-6"></path></svg>
                            </a>
                            <div class="invisible absolute right-0 top-full z-50 min-w-[220px] translate-y-1 border border-divider border-t-2 border-t-navy bg-white opacity-0 shadow-lg transition duration-150 group-hover:visible group-hover:translate-y-0 group-hover:opacity-100 group-focus-within:visible group-focus-within:translate-y-0 group-focus-within:opacity-100">
                                <?php foreach ($item['children'] as $child): ?>
                                <a href="<?= $child['href'] ?>" class="block border-b border-divider px-4 py-2.5 text-sm transition last:border-b-0 <?= $isActive($child['href']) ? 'bg-paper font-bold text-navy' : 'font-semibold text-ink hover:bg-paper hover:text-navy' ?>"><?= htmlspecialchars($child['label']) ?></a>
                                <?php endforeach; ?>
                            </div>
                        </div>
                        <?php endif; ?>
                    <?php endforeach; ?>
                </div>
            </nav>
            </div>
        </div>
    </header>


    <div id="mobile-sidebar-overlay" class="fixed inset-0 z-50 hidden bg-navy/60 backdrop-blur-sm"></div>

    <aside id="mobile-sidebar" class="fixed inset-y-0 left-0 z-50 flex w-full max-w-[320px] -translate-x-full flex-col bg-white shadow-2xl transition-transform duration-300 ease-in-out" aria-label="Sections menu">
        <div class="flex items-center justify-between border-b border-divider px-5 py-4">
            <a href="/" aria-label="The Daily Monitor home">
                <img src="/assets/brand/tdm-logo-horizontal-navy.svg" alt="The Daily Monitor" class="h-6 w-auto">
            </a>
            <button type="button" id="mobile-menu-close" class="flex h-9 w-9 items-center justify-center text-muted transition hover:text-navy" aria-label="Close menu">
                <svg viewBox="0 0 24 24" class="h-[18px] w-[18px]" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round"><path d="M6 6l12 12M18 6L6 18"></path></svg>
            </button>
        </div>

        <form action="/search" method="GET" role="search" class="border-b border-divider px-4 py-3">
            <div class="flex items-center gap-2 border border-divider bg-paper px-3 focus-within:border-navy">
                <svg viewBox="0 0 24 24" class="h-4 w-4 shrink-0 text-muted" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round"><circle cx="11" cy="11" r="6.5"></circle><path d="M16 16l4.5 4.5"></path></svg>
                <label for="sidebar-search-input" class="sr-only">Search The Daily Monitor</label>
                <input id="sidebar-search-input" type="search" name="q" placeholder="Search news, sections, authors" autocomplete="off" class="w-full border-0 bg-transparent py-2.5 text-[14px] text-ink placeholder:text-muted focus:outline-none">
                <button type="submit" class="shrink-0 text-[11px] font-bold uppercase tracking-[0.1em] text-navy transition hover:text-gold-deep">Go</button>
            </div>
        </form>

        <nav class="flex-1 overflow-y-auto" aria-label="Mobile Navigation">
            <?php foreach ($mobileMenu as $group): ?>
                <?php $isMore = $group['label'] === 'Newsroom'; ?>
                <?php if ($isMore): ?>
                <p class="border-b border-divider bg-paper px-5 py-2.5 text-[10px] font-bold uppercase tracking-[0.18em] text-muted">More</p>
                <?php endif; ?>
                <details class="group border-b border-divider" <?= $groupActive($group) ? 'open' : '' ?>>
                    <summary class="flex cursor-pointer list-none items-center justify-between px-5 py-3.5 transition hover:bg-paper <?= $groupActive($group) ? 'font-bold text-navy' : 'font-semibold text-ink' ?>">
                        <span class="flex items-center gap-3">
                            <span class="h-4 w-[3px] shrink-0 <?= $groupActive($group) ? 'bg-navy' : 'bg-gold' ?>"></span>
                            <?= htmlspecialchars($group['label']) ?>
                        </span>
                        <svg viewBox="0 0 24 24" class="h-3.5 w-3.5 shrink-0 text-mist transition-transform group-open:rotate-180" fill="none" stroke="currentColor" stroke-width="2.4" stroke-linecap="round"><path d="M6 9l6 6 6-6"></path></svg>
                    </summary>
                    <div class="pb-1.5 pl-[34px] pr-5">
                        <?php foreach ($group['children'] as $child): ?>
                        <a href="<?= $child['href'] ?>" class="block border-b border-divider py-2.5 text-[13px] leading-snug transition last:border-b-0 <?= $isActive($child['href']) ? 'font-bold text-navy' : 'text-muted hover:text-navy' ?>"><?= htmlspecialchars($child['label']) ?></a>
                        <?php endforeach; ?>
                    </div>
                </details>
            <?php endforeach; ?>
        </nav>

        <div class="border-t border-divider px-5 py-4">
            <a href="/contact" class="block bg-navy px-4 py-3 text-center text-[12px] font-bold uppercase tracking-[0.12em] text-white transition hover:bg-gold-deep">Send a News Tip</a>
            <a href="/managedm/login" class="mt-3 block text-center text-[11px] font-bold uppercase tracking-[0.12em] text-gold-deep transition hover:text-navy">Newsroom Login</a>
        </div>
    </aside>

    <?php if (!empty($breakingNewsItem)): ?>
    <?php
    $breakingAgo = 'Just now';
    $breakingStamp = $breakingNewsItem['starts_at'] ?? $breakingNewsItem['created_at'] ?? null;
    if (!empty($breakingStamp)) {
        $breakingDiff = time() - strtotime($breakingStamp);
        if ($breakingDiff >= 86400) {
            $breakingAgo = date('j M', strtotime($breakingStamp));
        } elseif ($breakingDiff >= 3600) {
            $breakingHours = (int) floor($breakingDiff / 3600);
            $breakingAgo = $breakingHours . ($breakingHours === 1 ? ' hour ago' : ' hours ago');
        } elseif ($breakingDiff >= 60) {
            $breakingAgo = (int) floor($breakingDiff / 60) . ' min ago';
        }
    }
    ?>
    <div class="border-b border-divider bg-white" role="region" aria-label="Breaking News" id="breaking-bar">
        <div class="mx-auto flex max-w-[1240px] items-center gap-3 px-4 py-2.5 sm:px-6 lg:px-8">
            <span class="shrink-0 bg-breaking px-2 py-1.5 text-[12px] font-bold uppercase tracking-[0.12em] text-white">Breaking</span>
            <a href="<?= htmlspecialchars($breakingNewsItem['target_url'] ?? '#') ?>" class="min-w-0 flex-1 truncate font-serif text-base font-semibold leading-snug text-navy hover:underline">
                <?= htmlspecialchars($breakingNewsItem['headline']) ?>
            </a>
            <span class="hidden shrink-0 text-[13px] text-muted md:inline"><?= htmlspecialchars($breakingAgo) ?></span>
            <button type="button" id="breaking-dismiss" class="flex h-9 w-9 shrink-0 items-center justify-center text-xl leading-none text-muted transition hover:text-navy" aria-label="Dismiss breaking news">&times;</button>
        </div>
    </div>
    <?php endif; ?>

    <main id="main-content">
        {{content}}
    </main>

    <footer class="mt-12 bg-navy text-white">
        <div class="mx-auto max-w-7xl px-4 py-12 sm:px-6 lg:px-8">
            <div class="grid grid-cols-1 gap-10 md:grid-cols-2 lg:grid-cols-4">
                <div>
                    <img src="/assets/brand/tdm-logo-horizontal-reverse.svg" alt="The Daily Monitor" class="h-9 w-auto">
                    <p class="mt-4 text-sm leading-relaxed text-mist">
                        An independent digital-first news and media platform providing verified, fearless, and accessible reporting across Nigeria, the African continent, and the international community.
                    </p>
                    <p class="mt-4 text-xs leading-relaxed text-slate">
                        Newsroom &amp; Editorial HQ: Lagos, Nigeria.<br>
                        Editorial Inquiries: <a href="mailto:contact@thedailymonitor.com.ng" class="font-semibold text-gold hover:text-white">contact@thedailymonitor.com.ng</a>
                    </p>
                </div>

                <div>
                    <h4 class="border-b border-slate pb-2 text-xs font-bold uppercase tracking-widest text-gold">Editorial Sections</h4>
                    <ul class="mt-4 space-y-2 text-sm text-mist">
                        <li><a href="/nigeria" class="hover:text-white">Nigeria News</a></li>
                        <li><a href="/politics" class="hover:text-white">Politics &amp; Governance</a></li>
                        <li><a href="/world" class="hover:text-white">World &amp; Diplomacy</a></li>
                        <li><a href="/africa" class="hover:text-white">Africa &amp; ECOWAS</a></li>
                        <li><a href="/business" class="hover:text-white">Business &amp; Economy</a></li>
                        <li><a href="/technology" class="hover:text-white">Technology &amp; AI</a></li>
                        <li><a href="/sports" class="hover:text-white">Sports News</a></li>
                        <li><a href="/opinion" class="hover:text-white">Opinion &amp; Analysis</a></li>
                    </ul>
                </div>

                <div>
                    <h4 class="border-b border-slate pb-2 text-xs font-bold uppercase tracking-widest text-gold">Company &amp; Legal</h4>
                    <ul class="mt-4 space-y-2 text-sm text-mist">
                        <li><a href="/about" class="hover:text-white">About Us</a></li>
                        <li><a href="/contact" class="hover:text-white">Contact &amp; Newsroom</a></li>
                        <li><a href="/editorial-policy" class="hover:text-white">Editorial Policy</a></li>
                        <li><a href="/corrections-policy" class="hover:text-white">Corrections Policy</a></li>
                        <li><a href="/privacy-policy" class="hover:text-white">Privacy Policy</a></li>
                        <li><a href="/terms" class="hover:text-white">Terms of Use</a></li>
                        <li><a href="/advertise" class="hover:text-white">Advertise With Us</a></li>
                    </ul>
                </div>

                <div>
                    <h4 class="border-b border-slate pb-2 text-xs font-bold uppercase tracking-widest text-gold">The Daily Briefing</h4>
                    <p class="mt-4 text-sm leading-relaxed text-mist">
                        Receive essential headlines and deep-dive analysis directly in your inbox every morning.
                    </p>
                    <form action="/newsletter/subscribe" method="POST" class="mt-4 flex flex-col gap-2">
                        <?= csrf_field() ?>
                        <input type="hidden" name="return_to" value="/newsletter">
                        <input type="email" name="email" placeholder="Your email address" required class="w-full border border-slate bg-navy-deep px-3 py-2.5 text-sm text-white placeholder:text-slate focus:border-gold focus:outline-none">
                        <button type="submit" class="w-full bg-gold px-4 py-2.5 text-sm font-bold uppercase tracking-wider text-navy transition hover:bg-white">Subscribe to Briefing</button>
                    </form>
                    <a href="/newsletter" class="mt-3 inline-block text-[11px] font-semibold text-gold hover:text-white">What you get in the briefing &rarr;</a>
                </div>
            </div>

            <div class="mt-10 flex flex-col items-center gap-4 border-t border-slate pt-6 text-xs text-slate sm:flex-row sm:justify-between">
                <div class="text-center leading-relaxed sm:text-left">&copy; <?= date('Y') ?> The Daily Monitor. All rights reserved.<br class="sm:hidden"> <span class="sm:inline">The Daily Monitor operates independently.</span></div>
                <div class="flex flex-wrap items-center justify-center gap-x-5 gap-y-2 sm:justify-end">
                    <a href="/privacy-policy" class="hover:text-white">Privacy</a>
                    <a href="/terms" class="hover:text-white">Terms</a>
                    <a href="/editorial-policy" class="hover:text-white">Editorial Independence</a>
                    <button type="button" id="cookie-settings" class="hover:text-white">Cookie Settings</button>
                </div>
            </div>
        </div>
    </footer>

    <div id="search-modal" class="fixed inset-0 z-[70] hidden" role="dialog" aria-modal="true" aria-labelledby="search-modal-title">
        <div id="search-modal-backdrop" class="absolute inset-0 bg-navy/70 backdrop-blur-sm"></div>
        <div class="relative mx-auto mt-0 w-full max-w-[720px] bg-white shadow-2xl sm:mt-[12vh]">
            <form id="search-modal-form" action="/search" method="GET" role="search" class="border-b-2 border-navy">
                <div class="flex items-center gap-3 px-4 py-4 sm:px-6">
                    <svg viewBox="0 0 24 24" class="h-5 w-5 shrink-0 text-muted" fill="none" stroke="currentColor" stroke-width="1.9" stroke-linecap="round"><circle cx="11" cy="11" r="6.5"></circle><path d="M16 16l4.5 4.5"></path></svg>
                    <label id="search-modal-title" for="search-modal-input" class="sr-only">Search The Daily Monitor</label>
                    <input id="search-modal-input" type="search" name="q" autocomplete="off" placeholder="Search news, sections and authors" class="w-full border-0 bg-transparent text-base text-ink placeholder:text-muted focus:outline-none sm:text-lg">
                    <button type="button" id="search-modal-close" class="flex h-9 w-9 shrink-0 items-center justify-center text-muted transition hover:text-navy" aria-label="Close search">
                        <svg viewBox="0 0 24 24" class="h-[18px] w-[18px]" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round"><path d="M6 6l12 12M18 6L6 18"></path></svg>
                    </button>
                </div>
            </form>
            <div class="px-4 py-5 sm:px-6">
                <p class="text-[11px] font-bold uppercase tracking-[0.16em] text-muted">Popular Sections</p>
                <div class="mt-3 flex flex-wrap gap-2">
                    <?php foreach (array_slice($navItems, 1, 8) as $quick): ?>
                    <a href="<?= $quick['href'] ?>" class="border border-divider px-3 py-1.5 text-xs font-semibold text-ink transition hover:border-navy hover:text-navy"><?= htmlspecialchars($quick['label']) ?></a>
                    <?php endforeach; ?>
                </div>
                <button type="submit" form="search-modal-form" class="mt-5 w-full bg-navy px-4 py-3 text-[11px] font-bold uppercase tracking-[0.1em] text-white transition hover:bg-navy-deep">Search</button>
            </div>
        </div>
    </div>

    <div id="notify-modal" class="fixed inset-0 z-[80] hidden items-center justify-center p-4" role="dialog" aria-modal="true" aria-labelledby="notify-title" aria-describedby="notify-desc">
        <div id="notify-backdrop" class="absolute inset-0 bg-navy/70 backdrop-blur-sm"></div>
        <div class="relative w-full max-w-[480px] bg-white shadow-2xl">
            <div class="flex flex-col items-center px-6 pb-7 pt-9 text-center sm:px-9">
                <span class="flex h-[72px] w-[72px] items-center justify-center rounded-full bg-paper">
                    <svg viewBox="0 0 24 24" class="h-9 w-9 text-mist" fill="currentColor" aria-hidden="true"><path d="M12 2.6a1.2 1.2 0 0 1 1.2 1.2v.5a5.9 5.9 0 0 1 4.7 5.8v3.3l1.3 2.2a1 1 0 0 1-.9 1.5H5.7a1 1 0 0 1-.9-1.5l1.3-2.2v-3.3a5.9 5.9 0 0 1 4.7-5.8v-.5A1.2 1.2 0 0 1 12 2.6z"></path><path d="M9.6 18.7a2.4 2.4 0 0 0 4.8 0z"></path></svg>
                </span>
                <h2 id="notify-title" class="mt-5 font-serif text-xl font-bold leading-snug text-navy">Stay Informed</h2>
                <p id="notify-desc" class="mt-2 text-[15px] leading-relaxed text-muted sm:text-base">Subscribe to our notifications for the latest news and updates. You can disable anytime.</p>
            </div>
            <div class="flex flex-col-reverse gap-2.5 border-t border-divider px-6 py-4 sm:flex-row sm:items-center sm:justify-end sm:gap-3 sm:px-9">
                <button type="button" id="notify-later" class="w-full px-5 py-3 text-[15px] font-semibold text-link transition hover:text-navy sm:w-auto">Later</button>
                <button type="button" id="notify-subscribe" class="w-full bg-link px-6 py-3 text-[15px] font-semibold text-white transition hover:bg-navy sm:w-auto sm:min-w-[140px]">Subscribe</button>
            </div>
        </div>
    </div>

    <div id="cookie-banner" class="fixed inset-x-0 bottom-0 z-40 hidden border-t-2 border-navy bg-white shadow-[0_-8px_30px_rgba(16,29,54,0.12)]" role="dialog" aria-live="polite" aria-labelledby="cookie-title" aria-describedby="cookie-desc">
        <div class="mx-auto flex max-w-[1240px] flex-col gap-4 px-4 py-4 sm:px-6 lg:flex-row lg:items-center lg:justify-between lg:px-8">
            <div class="max-w-3xl">
                <p id="cookie-title" class="text-[11px] font-bold uppercase tracking-[0.16em] text-gold-deep">Your Privacy</p>
                <p id="cookie-desc" class="mt-1.5 text-sm leading-relaxed text-ink">
                    We use cookies to keep the site secure, understand how it is read and improve your experience. You can accept all cookies or continue with essential cookies only. Read our <a href="/privacy-policy" class="font-semibold text-link underline decoration-1 underline-offset-2 hover:text-navy">Privacy Policy</a>.
                </p>
            </div>
            <div class="flex shrink-0 flex-col gap-2 sm:flex-row">
                <button type="button" id="cookie-essential" class="order-2 border border-navy px-5 py-2.5 text-[11px] font-bold uppercase tracking-[0.1em] text-navy transition hover:bg-paper sm:order-1">Essential only</button>
                <button type="button" id="cookie-accept" class="order-1 bg-navy px-5 py-2.5 text-[11px] font-bold uppercase tracking-[0.1em] text-white transition hover:bg-navy-deep sm:order-2">Accept all</button>
            </div>
        </div>
    </div>

    <script>
        (function () {
            var sidebar = document.getElementById('mobile-sidebar');
            var overlay = document.getElementById('mobile-sidebar-overlay');
            var openBtns = [document.getElementById('mobile-menu-button'), document.getElementById('desktop-menu-button')];
            var closeBtn = document.getElementById('mobile-menu-close');
            if (!sidebar || !overlay) return;

            function openMenu() {
                sidebar.classList.remove('-translate-x-full');
                overlay.classList.remove('hidden');
                document.body.style.overflow = 'hidden';
                openBtns.forEach(function (b) { if (b) b.setAttribute('aria-expanded', 'true'); });
            }

            function closeMenu() {
                sidebar.classList.add('-translate-x-full');
                overlay.classList.add('hidden');
                document.body.style.overflow = '';
                openBtns.forEach(function (b) { if (b) b.setAttribute('aria-expanded', 'false'); });
            }

            openBtns.forEach(function (b) { if (b) b.addEventListener('click', openMenu); });
            if (closeBtn) closeBtn.addEventListener('click', closeMenu);
            overlay.addEventListener('click', closeMenu);
            document.addEventListener('keydown', function (e) {
                if (e.key === 'Escape' && !overlay.classList.contains('hidden')) closeMenu();
            });
            window.addEventListener('resize', closeMenu);

            var breakingBar = document.getElementById('breaking-bar');
            var breakingDismiss = document.getElementById('breaking-dismiss');
            if (breakingBar && breakingDismiss) {
                var breakingKey = 'tdm-breaking-dismissed';
                var headline = breakingBar.querySelector('a') ? breakingBar.querySelector('a').textContent.trim() : '';
                try {
                    if (sessionStorage.getItem(breakingKey) === headline) breakingBar.remove();
                } catch (e) {}
                breakingDismiss.addEventListener('click', function () {
                    try { sessionStorage.setItem(breakingKey, headline); } catch (e) {}
                    breakingBar.remove();
                });
            }

            var searchModal = document.getElementById('search-modal');
            var searchOpen = document.getElementById('search-open');
            var searchClose = document.getElementById('search-modal-close');
            var searchBackdrop = document.getElementById('search-modal-backdrop');
            var searchInput = document.getElementById('search-modal-input');
            var openSearch = function () {
                if (!searchModal) return;
                searchModal.classList.remove('hidden');
                document.body.style.overflow = 'hidden';
                if (searchOpen) searchOpen.setAttribute('aria-expanded', 'true');
                if (searchInput) { searchInput.value = ''; searchInput.focus(); }
            };
            var closeSearch = function () {
                if (!searchModal || searchModal.classList.contains('hidden')) return;
                searchModal.classList.add('hidden');
                document.body.style.overflow = '';
                if (searchOpen) { searchOpen.setAttribute('aria-expanded', 'false'); searchOpen.focus(); }
            };
            if (searchOpen) searchOpen.addEventListener('click', openSearch);
            if (searchClose) searchClose.addEventListener('click', closeSearch);
            if (searchBackdrop) searchBackdrop.addEventListener('click', closeSearch);
            document.addEventListener('keydown', function (e) {
                if (e.key === 'Escape') closeSearch();
                if ((e.key === 'k' || e.key === 'K') && (e.metaKey || e.ctrlKey)) {
                    e.preventDefault();
                    openSearch();
                }
            });

            var cookieBanner = document.getElementById('cookie-banner');
            var cookieSettings = document.getElementById('cookie-settings');
            var cookieKey = 'tdm-cookie-consent';
            var getConsent = function () {
                try { return localStorage.getItem(cookieKey); } catch (e) { return 'set'; }
            };
            var saveConsent = function (value) {
                try { localStorage.setItem(cookieKey, value); } catch (e) {}
                if (cookieBanner) cookieBanner.classList.add('hidden');
                try {
                    if (value === 'all' && window.__tdmAnalytics) {
                        window.__tdmAnalytics.pageview();
                        window.__tdmAnalytics.flush();
                    }
                } catch (e) {}
            };
            if (cookieBanner && !getConsent()) cookieBanner.classList.remove('hidden');
            var acceptBtn = document.getElementById('cookie-accept');
            var essentialBtn = document.getElementById('cookie-essential');
            if (acceptBtn) acceptBtn.addEventListener('click', function () { saveConsent('all'); });
            if (essentialBtn) essentialBtn.addEventListener('click', function () { saveConsent('essential'); });
            if (cookieSettings) cookieSettings.addEventListener('click', function () {
                if (cookieBanner) cookieBanner.classList.remove('hidden');
                if (cookieBanner) cookieBanner.scrollIntoView({ behavior: 'smooth', block: 'end' });
            });

            var notifyModal = document.getElementById('notify-modal');
            var notifyKey = 'tdm-notify-choice';
            var notifyChoice = function () {
                try { return localStorage.getItem(notifyKey); } catch (e) { return 'set'; }
            };
            var closeNotify = function (choice) {
                try { localStorage.setItem(notifyKey, choice); } catch (e) {}
                if (notifyModal) {
                    notifyModal.classList.add('hidden');
                    notifyModal.classList.remove('flex');
                }
                if (document.getElementById('cookie-banner')?.classList.contains('hidden')) {
                    document.body.style.overflow = '';
                }
            };
            var openNotify = function () {
                if (!notifyModal) return;
                notifyModal.classList.remove('hidden');
                notifyModal.classList.add('flex');
                document.body.style.overflow = 'hidden';
                document.getElementById('notify-subscribe')?.focus();
            };
            if (notifyModal && !notifyChoice() && !('Notification' in window && Notification.permission === 'granted')) {
                setTimeout(openNotify, 3500);
            }
            var notifyLater = document.getElementById('notify-later');
            var notifySubscribe = document.getElementById('notify-subscribe');
            var notifyBackdrop = document.getElementById('notify-backdrop');
            if (notifyLater) notifyLater.addEventListener('click', function () { closeNotify('later'); });
            if (notifyBackdrop) notifyBackdrop.addEventListener('click', function () { closeNotify('later'); });
            if (notifySubscribe) notifySubscribe.addEventListener('click', function () {
                if ('Notification' in window && typeof Notification.requestPermission === 'function') {
                    Notification.requestPermission().then(function () { closeNotify('answered'); }, function () { closeNotify('answered'); });
                } else {
                    closeNotify('unsupported');
                }
            });
            document.addEventListener('keydown', function (e) {
                if (e.key === 'Escape' && notifyModal && !notifyModal.classList.contains('hidden')) closeNotify('later');
            });
        })();
    </script>

    <?php
    $analyticsOn = false;
    $analyticsConsent = false;
    try {
        $analyticsOn = \app\services\AnalyticsService::isEnabled();
        $analyticsConsent = \app\services\AnalyticsService::setting('analytics_require_consent', '0') === '1';
    } catch (\Throwable $e) {
        $analyticsOn = false;
    }
    ?>
    <?php if ($analyticsOn): ?>
    <script>
        window.__tdmAnalyticsConfig = {
            endpoint: '/analytics/collect',
            requireConsent: <?= $analyticsConsent ? 'true' : 'false' ?>
        };
    </script>
    <script src="/assets/js/analytics.js" defer></script>
    <?php endif; ?>

</body>
</html>
