<?php
$term = $term ?? '';
$results = $results ?? [];
$total = (int)($total ?? 0);
$activeCategory = $activeCategory ?? '';
$sort = $sort ?? 'relevance';
?>
<div class="mx-auto max-w-7xl px-4 pb-14 pt-8 sm:px-6 lg:px-8">

    <header class="mb-8 border-b-2 border-navy pb-5">
        <span class="text-xs font-bold uppercase tracking-widest text-gold-deep">Search The Archive</span>
        <h1 class="mt-1 font-serif text-2xl font-bold leading-tight text-navy">Find a story</h1>

        <form action="/search" method="GET" class="mt-5 flex flex-col gap-3 sm:flex-row">
            <label for="search-input" class="sr-only">Search articles</label>
            <input id="search-input" type="search" name="q" value="<?= htmlspecialchars($term) ?>" placeholder="Search headlines, reports, tags…" class="w-full flex-1 border border-divider bg-white px-4 py-3 text-base text-ink focus:border-navy focus:outline-none">
            <select name="category" aria-label="Filter by category" class="border border-divider bg-white px-3 py-3 text-sm text-ink focus:border-navy focus:outline-none">
                <option value="">All categories</option>
                <?php foreach (($categories ?? []) as $cat): ?>
                <option value="<?= htmlspecialchars($cat['slug']) ?>" <?= $activeCategory === $cat['slug'] ? 'selected' : '' ?>><?= htmlspecialchars($cat['name']) ?></option>
                <?php endforeach; ?>
            </select>
            <select name="sort" aria-label="Sort results" class="border border-divider bg-white px-3 py-3 text-sm text-ink focus:border-navy focus:outline-none">
                <option value="relevance" <?= $sort === 'relevance' ? 'selected' : '' ?>>Most relevant</option>
                <option value="newest" <?= $sort === 'newest' ? 'selected' : '' ?>>Newest first</option>
            </select>
            <button type="submit" class="bg-navy px-6 py-3 text-sm font-bold uppercase tracking-wider text-white transition hover:bg-gold-deep">Search</button>
        </form>

        <?php if ($term !== ''): ?>
        <p class="mt-4 text-sm text-muted">
            <strong class="text-navy"><?= $total ?></strong> result<?= $total === 1 ? '' : 's' ?> for &ldquo;<?= htmlspecialchars($term) ?>&rdquo;
            <?php if ($activeCategory !== ''): ?>in <strong class="text-navy"><?= htmlspecialchars($activeCategory) ?></strong><?php endif; ?>
        </p>
        <?php endif; ?>
    </header>

    <?php if ($term === ''): ?>
    <div class="border border-divider bg-white p-10 text-center">
        <h2 class="font-serif text-xl font-bold text-navy">Search The Daily Monitor</h2>
        <p class="mt-2 text-muted">Enter a keyword, name or topic to find published reporting across every desk.</p>
    </div>
    <?php elseif (empty($results)): ?>
    <div class="border border-divider bg-white p-10 text-center">
        <h2 class="font-serif text-xl font-bold text-navy">No stories matched your search</h2>
        <p class="mx-auto mt-2 max-w-xl text-muted">Try shorter keywords, remove the category filter, or browse the news desks from the menu.</p>
        <a href="/" class="mt-5 inline-block bg-navy px-5 py-2.5 text-sm font-semibold text-white transition hover:bg-gold-deep">Return to Homepage</a>
    </div>
    <?php else: ?>
    <div class="mb-8"><?php $adSlot = 'leaderboard'; require __DIR__ . '/components/ad-slot.php'; ?></div>
    <div class="grid grid-cols-1 gap-6 sm:grid-cols-2 lg:grid-cols-3">
        <?php foreach ($results as $article): ?>
            <?php $showImage = true; $titleClass = 'text-lg'; $imageClass = 'aspect-video'; require __DIR__ . '/components/article-card.php'; ?>
        <?php endforeach; ?>
    </div>

    <?php
    $baseUrl = '/search';
    $currentPage = (int)($currentPage ?? 1);
    $totalPages = (int)($totalPages ?? 1);
    $queryParams = array_filter(['q' => $term, 'category' => $activeCategory, 'sort' => $sort], static fn($v) => $v !== '' && $v !== null);
    require __DIR__ . '/components/pagination.php';
    ?>
    <?php endif; ?>

    <div class="mt-10"><?php $adSlot = 'billboard'; require __DIR__ . '/components/ad-slot.php'; ?></div>

</div>
