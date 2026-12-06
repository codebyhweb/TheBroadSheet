<?php
$totalPages = (int)($totalPages ?? 1);
$currentPage = (int)($currentPage ?? 1);
$baseUrl = $baseUrl ?? '/';
$query = $queryParams ?? [];
$buildUrl = static function (int $page) use ($baseUrl, $query): string {
    $query['page'] = $page;
    return $baseUrl . '?' . http_build_query($query);
};
if ($totalPages < 2) {
    return;
}
$from = max(1, $currentPage - 2);
$to = min($totalPages, $currentPage + 2);
?>
<nav class="mt-10 flex flex-wrap items-center justify-center gap-2" aria-label="Pagination">
    <?php if ($currentPage > 1): ?>
    <a href="<?= htmlspecialchars($buildUrl($currentPage - 1)) ?>" rel="prev" class="border border-divider px-4 py-2 text-sm font-semibold text-navy transition hover:border-navy">&larr; Previous</a>
    <?php else: ?>
    <span class="border border-divider px-4 py-2 text-sm font-semibold text-mist">&larr; Previous</span>
    <?php endif; ?>

    <?php if ($from > 1): ?>
    <a href="<?= htmlspecialchars($buildUrl(1)) ?>" class="border border-divider px-3.5 py-2 text-sm font-semibold text-navy transition hover:border-navy">1</a>
    <?php if ($from > 2): ?><span class="px-1 text-muted">&hellip;</span><?php endif; ?>
    <?php endif; ?>

    <?php for ($page = $from; $page <= $to; $page++): ?>
        <?php if ($page === $currentPage): ?>
        <span aria-current="page" class="border border-navy bg-navy px-3.5 py-2 text-sm font-bold text-white"><?= $page ?></span>
        <?php else: ?>
        <a href="<?= htmlspecialchars($buildUrl($page)) ?>" class="border border-divider px-3.5 py-2 text-sm font-semibold text-navy transition hover:border-navy"><?= $page ?></a>
        <?php endif; ?>
    <?php endfor; ?>

    <?php if ($to < $totalPages): ?>
    <?php if ($to < $totalPages - 1): ?><span class="px-1 text-muted">&hellip;</span><?php endif; ?>
    <a href="<?= htmlspecialchars($buildUrl($totalPages)) ?>" class="border border-divider px-3.5 py-2 text-sm font-semibold text-navy transition hover:border-navy"><?= $totalPages ?></a>
    <?php endif; ?>

    <?php if ($currentPage < $totalPages): ?>
    <a href="<?= htmlspecialchars($buildUrl($currentPage + 1)) ?>" rel="next" class="border border-divider px-4 py-2 text-sm font-semibold text-navy transition hover:border-navy">Next &rarr;</a>
    <?php else: ?>
    <span class="border border-divider px-4 py-2 text-sm font-semibold text-mist">Next &rarr;</span>
    <?php endif; ?>
</nav>
