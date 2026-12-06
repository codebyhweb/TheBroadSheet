<?php
$tag = $tag ?? ['name' => 'Tag'];
$articles = $articles ?? [];
$total = (int)($total ?? count($articles));
?>
<div class="mx-auto max-w-7xl px-4 pb-14 pt-8 sm:px-6 lg:px-8">

    <header class="mb-8 border-b-[3px] border-navy pb-5">
        <span class="text-xs font-bold uppercase tracking-widest text-gold-deep">Topic</span>
        <h1 class="mt-1 font-serif text-2xl font-bold leading-tight text-navy"><?= htmlspecialchars($tag['name']) ?></h1>
        <p class="mt-2 text-sm text-muted"><?= $total ?> published report<?= $total === 1 ? '' : 's' ?> tagged &ldquo;<?= htmlspecialchars($tag['name']) ?>&rdquo;.</p>
    </header>

    <?php if (empty($articles)): ?>
    <div class="border border-divider bg-white p-10 text-center">
        <h2 class="font-serif text-xl font-bold text-navy">No reports yet for this topic</h2>
        <p class="mt-2 text-muted">Stories tagged with this topic will appear here as they are published.</p>
        <a href="/" class="mt-5 inline-block bg-navy px-5 py-2.5 text-sm font-semibold text-white transition hover:bg-gold-deep">Return to Homepage</a>
    </div>
    <?php else: ?>
    <div class="mb-8"><?php $adSlot = 'leaderboard'; require __DIR__ . '/components/ad-slot.php'; ?></div>
    <div class="grid grid-cols-1 gap-7 sm:grid-cols-2 lg:grid-cols-3">
        <?php foreach ($articles as $article): ?>
            <?php $showImage = true; $titleClass = 'text-xl'; $imageClass = 'aspect-video'; require __DIR__ . '/components/article-card.php'; ?>
        <?php endforeach; ?>
    </div>

    <?php
    $baseUrl = '/tag/' . $tag['slug'];
    $currentPage = (int)($currentPage ?? 1);
    $totalPages = (int)($totalPages ?? 1);
    $queryParams = [];
    require __DIR__ . '/components/pagination.php';
    ?>
    <?php endif; ?>

    <div class="mt-10"><?php $adSlot = 'billboard'; require __DIR__ . '/components/ad-slot.php'; ?></div>

</div>
