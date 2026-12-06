<?php
$ago = static function (?string $dt): string {
    if (!$dt) return '—';
    $diff = time() - strtotime($dt);
    if ($diff < 60) return 'just now';
    if ($diff < 3600) return (int)floor($diff / 60) . 'm ago';
    if ($diff < 86400) return (int)floor($diff / 3600) . 'h ago';
    return (int)floor($diff / 86400) . 'd ago';
};
$cards = [
    ['Published', $counts['published'], '/managedm/articles?status=published', 'text-success'],
    ['Drafts', $counts['draft'], '/managedm/articles?status=draft', 'text-muted'],
    ['Breaking Live', $counts['breaking'], '/managedm/breaking', 'text-breaking'],
    ['Total Views', $counts['views'], '/managedm/articles', 'text-navy'],
];
?>
<div class="space-y-6">

    <div class="grid grid-cols-2 gap-3 lg:grid-cols-4">
        <?php foreach ($cards as [$label, $value, $href, $tone]): ?>
        <a href="<?= $href ?>" class="border border-divider bg-white px-4 py-3 transition hover:border-navy">
            <div class="text-[10px] font-bold uppercase tracking-[0.12em] text-muted"><?= $label ?></div>
            <div class="mt-1 font-serif text-2xl font-bold <?= $tone ?>"><?= number_format((int)$value) ?></div>
        </a>
        <?php endforeach; ?>
    </div>

    <div class="grid grid-cols-1 gap-6 lg:grid-cols-3">

        <section class="lg:col-span-2">
            <h2 class="mb-3 text-[11px] font-bold uppercase tracking-[0.14em] text-muted">Recent Publishing Activity</h2>
            <div class="divide-y divide-divider border border-divider bg-white">
                <?php if (empty($recentArticles)): ?>
                <p class="px-4 py-6 text-sm text-muted">No articles yet. Create your first story.</p>
                <?php endif; ?>
                <?php foreach ($recentArticles as $a): ?>
                <div class="flex items-center gap-3 px-4 py-3">
                    <div class="min-w-0 flex-1">
                        <p class="truncate text-[13px] font-semibold text-navy"><?= htmlspecialchars($a['title']) ?></p>
                        <p class="text-[11px] text-muted"><?= htmlspecialchars($a['category_name'] ?? 'Uncategorised') ?> &middot; updated <?= $ago($a['updated_at']) ?></p>
                    </div>
                    <span class="shrink-0 border border-divider px-2 py-0.5 text-[10px] font-bold uppercase tracking-[0.08em] text-muted"><?= htmlspecialchars(\app\models\Taxonomy::statusLabel($a['status'])) ?></span>
                </div>
                <?php endforeach; ?>
            </div>
        </section>

        <div class="space-y-6">
            <section>
                <h2 class="mb-3 text-[11px] font-bold uppercase tracking-[0.14em] text-muted">Recent Corrections</h2>
                <div class="border border-divider bg-white">
                    <?php if (empty($recentCorrections)): ?>
                    <p class="px-4 py-5 text-[13px] text-muted">No corrections recorded.</p>
                    <?php else: ?>
                    <ul class="divide-y divide-divider">
                        <?php foreach ($recentCorrections as $c): ?>
                        <li class="px-4 py-3">
                            <p class="truncate text-[12px] font-semibold text-navy"><?= htmlspecialchars($c['title']) ?></p>
                            <p class="mt-0.5 line-clamp-2 text-[11px] text-muted"><?= htmlspecialchars(mb_substr((string)$c['correction_note'], 0, 90)) ?></p>
                        </li>
                        <?php endforeach; ?>
                    </ul>
                    <?php endif; ?>
                </div>
            </section>

            <section>
                <h2 class="mb-3 text-[11px] font-bold uppercase tracking-[0.14em] text-muted">Audit Trail</h2>
                <div class="border border-divider bg-white">
                    <?php if (empty($audit)): ?>
                    <p class="px-4 py-5 text-[13px] text-muted">No activity logged yet.</p>
                    <?php else: ?>
                    <ul class="divide-y divide-divider">
                        <?php foreach ($audit as $log): ?>
                        <li class="px-4 py-2.5">
                            <p class="text-[12px] font-semibold text-navy"><?= htmlspecialchars($log['action']) ?></p>
                            <p class="text-[11px] text-muted">
                                <?= htmlspecialchars(trim(($log['first_name'] ?? '') . ' ' . ($log['last_name'] ?? '')) ?: ($log['username'] ?? 'system')) ?>
                                &middot; <?= $ago($log['created_at']) ?>
                            </p>
                        </li>
                        <?php endforeach; ?>
                    </ul>
                    <?php endif; ?>
                </div>
            </section>
        </div>
    </div>
</div>
