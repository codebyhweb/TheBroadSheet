<?php
$lead = $articles[0] ?? null;
$rest = array_slice($articles, 1);
?>
<div class="mx-auto max-w-7xl px-4 pb-14 pt-8 sm:px-6 lg:px-8">

    <header class="mb-8 border-b-[3px] border-navy pb-5">
        <div class="mb-1 text-xs font-bold uppercase tracking-widest text-gold-deep">Desk Coverage</div>
        <h1 class="font-serif text-2xl font-bold leading-tight text-navy"><?= htmlspecialchars($category['name']) ?></h1>
        <?php if (!empty($category['description'])): ?>
        <p class="mt-2 max-w-3xl text-lg leading-relaxed text-muted"><?= htmlspecialchars($category['description']) ?></p>
        <?php endif; ?>
        <p class="mt-2 text-sm text-muted"><?= (int)($total ?? count($articles)) ?> published report<?= (int)($total ?? count($articles)) === 1 ? '' : 's' ?></p>
        <?php if (!empty($subcategories)): ?>
        <div class="mt-3 flex flex-wrap items-center gap-2">
            <?php foreach ($subcategories as $sub): ?>
            <a href="/<?= htmlspecialchars($sub['slug']) ?>" class="border border-divider px-2.5 py-1 text-[12px] font-semibold text-ink transition hover:border-navy hover:text-navy"><?= htmlspecialchars($sub['name']) ?></a>
            <?php endforeach; ?>
        </div>
        <?php endif; ?>
    </header>

    <?php if (empty($articles)): ?>
    <div class="border border-divider bg-white p-12 text-center">
        <h3 class="font-serif text-xl font-bold text-navy">No Articles Currently Published</h3>
        <p class="mt-2 text-muted">Our correspondents are still reporting for this desk. Check back shortly.</p>
        <a href="/" class="mt-5 inline-block bg-navy px-5 py-2.5 text-sm font-semibold text-white transition hover:bg-gold-deep">Return to Homepage</a>
    </div>
    <?php else: ?>

    <?php if ($lead): ?>
    <article class="group mb-10 grid grid-cols-1 overflow-hidden border border-divider bg-white transition hover:shadow-lg md:grid-cols-2">
        <?php if (!empty($lead['featured_image_url'])): ?>
        <a href="/<?= htmlspecialchars($lead['category_slug']) ?>/<?= htmlspecialchars($lead['slug']) ?>" class="block aspect-[16/10] overflow-hidden bg-paper">
            <img src="<?= htmlspecialchars($lead['featured_image_url']) ?>" alt="<?= htmlspecialchars($lead['title']) ?>" class="h-full w-full object-cover transition duration-300 group-hover:scale-105" width="1200" height="750">
        </a>
        <?php endif; ?>
        <div class="flex flex-col justify-center p-6 sm:p-8">
            <div class="mb-2 flex flex-wrap items-center gap-3 text-xs text-muted">
                <span class="font-bold uppercase tracking-wider text-navy"><?= htmlspecialchars($category['name']) ?></span>
                <span>• <?= date('F j, Y', strtotime($lead['published_at'] ?? 'now')) ?></span>
                <span>• <?= (int)($lead['reading_time_minutes'] ?? 3) ?> min read</span>
            </div>
            <h2 class="font-serif text-lg font-bold leading-tight text-ink md:text-xl">
                <a href="/<?= htmlspecialchars($lead['category_slug']) ?>/<?= htmlspecialchars($lead['slug']) ?>" class="hover:text-navy"><?= htmlspecialchars($lead['title']) ?></a>
            </h2>
            <p class="mt-3 text-base leading-relaxed text-muted"><?= htmlspecialchars($lead['excerpt'] ?? '') ?></p>
            <div class="mt-5 flex items-center justify-between border-t border-divider pt-3 text-sm">
                <span class="font-semibold text-navy">By <?= htmlspecialchars(trim(($lead['first_name'] ?? '') . ' ' . ($lead['last_name'] ?? '')) ?: $lead['username']) ?></span>
            </div>
        </div>
    </article>
    <?php endif; ?>

    <div class="mb-8"><?php $adSlot = 'leaderboard'; require __DIR__ . '/components/ad-slot.php'; ?></div>

    <div class="grid grid-cols-1 gap-7 sm:grid-cols-2 lg:grid-cols-3">
        <?php foreach ($rest as $article): ?>
            <?php $showImage = true; $titleClass = 'text-xl'; $imageClass = 'aspect-video'; require __DIR__ . '/components/article-card.php'; ?>
        <?php endforeach; ?>
    </div>

    <?php
    $baseUrl = '/' . $category['slug'];
    $queryParams = [];
    require __DIR__ . '/components/pagination.php';
    ?>
    <?php endif; ?>

    <div class="mt-10"><?php $adSlot = 'billboard'; require __DIR__ . '/components/ad-slot.php'; ?></div>

</div>
