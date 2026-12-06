<?php
$page = max(1, (int)($page ?? 1));
$totalPages = max(1, (int)($totalPages ?? 1));
$total = (int)($total ?? 0);
$perPage = max(1, (int)($perPage ?? 20));
$shown = (int)($shown ?? 0);
$buildUrl = $buildUrl ?? static fn(int $p): string => '?page=' . $p;

$first = $total > 0 ? (($page - 1) * $perPage) + 1 : 0;
$last = $total > 0 ? $first + $shown - 1 : 0;

$prevUrl = $page > 1 ? $buildUrl($page - 1) : null;
$nextUrl = $page < $totalPages ? $buildUrl($page + 1) : null;
?>
<div class="flex flex-wrap items-center justify-between gap-3 rounded-lg border border-divider bg-white px-4 py-3">

    <div class="flex items-center gap-2 text-[12.5px] text-muted">
        <span>Total:</span>
        <span class="rounded-full bg-paper px-2.5 py-0.5 text-[12px] font-semibold text-navy"><?= number_format($total) ?></span>
        <span class="text-divider">&middot;</span>
        <span>Showing <?= $first ?>&ndash;<?= $last ?></span>
    </div>

    <div class="flex items-center gap-2">
        <span class="mr-1 text-[12.5px] text-muted">Page <span class="font-semibold text-navy"><?= $page ?></span> of <span class="font-semibold text-navy"><?= $totalPages ?></span></span>

        <?php if ($prevUrl): ?>
        <a href="<?= htmlspecialchars($prevUrl) ?>" rel="prev" aria-label="Previous page" class="flex h-9 w-9 items-center justify-center rounded-md border border-divider bg-white text-muted transition hover:border-navy hover:text-navy">
            <svg viewBox="0 0 24 24" class="h-4 w-4" fill="none" stroke="currentColor" stroke-width="2.2" stroke-linecap="round" stroke-linejoin="round"><path d="M15 18l-6-6 6-6"></path></svg>
        </a>
        <?php else: ?>
        <span aria-hidden="true" class="flex h-9 w-9 items-center justify-center rounded-md border border-divider bg-paper text-mist">
            <svg viewBox="0 0 24 24" class="h-4 w-4" fill="none" stroke="currentColor" stroke-width="2.2" stroke-linecap="round" stroke-linejoin="round"><path d="M15 18l-6-6 6-6"></path></svg>
        </span>
        <?php endif; ?>

        <span aria-current="page" class="flex h-9 min-w-9 items-center justify-center rounded-md border border-navy bg-navy px-2 text-[13px] font-bold text-white shadow-sm"><?= $page ?></span>

        <?php if ($nextUrl): ?>
        <a href="<?= htmlspecialchars($nextUrl) ?>" rel="next" aria-label="Next page" class="flex h-9 w-9 items-center justify-center rounded-md border border-divider bg-white text-muted transition hover:border-navy hover:text-navy">
            <svg viewBox="0 0 24 24" class="h-4 w-4" fill="none" stroke="currentColor" stroke-width="2.2" stroke-linecap="round" stroke-linejoin="round"><path d="M9 18l6-6-6-6"></path></svg>
        </a>
        <?php else: ?>
        <span aria-hidden="true" class="flex h-9 w-9 items-center justify-center rounded-md border border-divider bg-paper text-mist">
            <svg viewBox="0 0 24 24" class="h-4 w-4" fill="none" stroke="currentColor" stroke-width="2.2" stroke-linecap="round" stroke-linejoin="round"><path d="M9 18l6-6-6-6"></path></svg>
        </span>
        <?php endif; ?>
    </div>
</div>
