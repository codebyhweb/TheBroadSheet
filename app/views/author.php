<?php
$initial = mb_strtoupper(mb_substr((string)$authorName, 0, 1, 'UTF-8'), 'UTF-8');
$hasBreadcrumb = true;
?>
<div class="mx-auto max-w-7xl px-4 pb-14 pt-8 sm:px-6 lg:px-8">

    <header class="mb-10 flex flex-col gap-5 border-b-[3px] border-navy pb-6 sm:flex-row sm:items-center">
        <?php if (!empty($author['avatar'])): ?>
        <img src="<?= htmlspecialchars($author['avatar']) ?>" alt="<?= htmlspecialchars($authorName) ?>" class="h-20 w-20 shrink-0 rounded-full object-cover" width="80" height="80">
        <?php else: ?>
        <div class="flex h-20 w-20 shrink-0 items-center justify-center rounded-full bg-navy font-serif text-2xl font-bold text-white"><?= htmlspecialchars($initial) ?></div>
        <?php endif; ?>
        <div class="min-w-0">
            <span class="text-xs font-bold uppercase tracking-widest text-gold-deep">Reporter Profile</span>
            <h1 class="mt-1 font-serif text-xl font-bold leading-tight text-navy sm:text-2xl"><?= htmlspecialchars($authorName) ?></h1>
            <p class="mt-2 max-w-2xl text-muted"><?= htmlspecialchars($author['bio'] ?? 'Reporting for The Daily Monitor newsroom.') ?></p>
            <p class="mt-2 text-sm text-muted"><?= (int)$total ?> published report<?= (int)$total === 1 ? '' : 's' ?> · The Daily Monitor, Lagos</p>
        </div>
    </header>

    <?php if (empty($articles)): ?>
    <div class="border border-divider bg-white p-12 text-center">
        <h2 class="font-serif text-xl font-bold text-navy">No published reports yet</h2>
        <p class="mt-2 text-muted">This contributor has no published work at the moment.</p>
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
    $baseUrl = '/author/' . $author['username'];
    $queryParams = [];
    require __DIR__ . '/components/pagination.php';
    ?>
    <?php endif; ?>

    <div class="mt-10"><?php $adSlot = 'billboard'; require __DIR__ . '/components/ad-slot.php'; ?></div>

</div>
