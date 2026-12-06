<?php
require __DIR__ . '/_range.php';
$sortLink = static function (string $key, string $label) use ($range, $search, $sort): string {
    $next = ($sort === $key) ? $key . '_asc' : $key . '_desc';
    if ($sort === $key . '_desc') {
        $next = $key . '_asc';
    } elseif ($sort === $key . '_asc') {
        $next = $key . '_desc';
    }
    $arrow = '';
    if ($sort === $key . '_desc') {
        $arrow = ' ↓';
    } elseif ($sort === $key . '_asc') {
        $arrow = ' ↑';
    }
    $url = '/managedm/analytics/pages?' . http_build_query(['range' => $range['preset'], 'from' => $range['from'], 'to' => $range['to'], 'q' => $search, 'sort' => $next]);
    return '<a href="' . htmlspecialchars($url) . '" class="hover:text-ink">' . htmlspecialchars($label) . $arrow . '</a>';
};
?>
<section class="border border-divider bg-white">
    <div class="flex flex-wrap items-center justify-between gap-3 border-b border-divider px-4 py-3">
        <h2 class="text-[10px] font-bold uppercase tracking-[0.1em] text-muted">All pages</h2>
        <form method="get" class="flex items-center gap-2">
            <input type="hidden" name="range" value="<?= htmlspecialchars($range['preset']) ?>">
            <input type="hidden" name="from" value="<?= htmlspecialchars($range['from']) ?>">
            <input type="hidden" name="to" value="<?= htmlspecialchars($range['to']) ?>">
            <input type="hidden" name="sort" value="<?= htmlspecialchars($sort) ?>">
            <input type="search" name="q" value="<?= htmlspecialchars($search) ?>" placeholder="Search path or title…"
                   class="w-56 border border-divider bg-paper px-2.5 py-1.5 text-[12px] outline-none focus:border-slate">
            <button type="submit" class="border border-divider bg-paper px-3 py-1.5 text-[12px] font-semibold text-ink hover:border-slate">Search</button>
        </form>
    </div>

    <?php if (empty($rows)): ?>
        <p class="px-4 py-14 text-center text-[12.5px] text-muted">
            <?= $search !== '' ? 'No pages match “' . htmlspecialchars($search) . '”.' : 'No page views recorded for this period.' ?>
        </p>
    <?php else: ?>
        <div class="overflow-x-auto">
            <table class="w-full text-[12.5px]">
                <thead class="border-b border-divider bg-paper text-[10px] uppercase tracking-[0.08em] text-muted">
                    <tr>
                        <th class="px-4 py-2 text-left font-bold">Page</th>
                        <th class="px-4 py-2 text-right font-bold"><?= $sortLink('views', 'Views') ?></th>
                        <th class="px-4 py-2 text-right font-bold"><?= $sortLink('visitors', 'Visitors') ?></th>
                        <th class="px-4 py-2 text-right font-bold"><?= $sortLink('entrances', 'Entrances') ?></th>
                        <th class="px-4 py-2 text-right font-bold"><?= $sortLink('bounce', 'Bounce rate') ?></th>
                        <th class="px-4 py-2 text-right font-bold"><?= $sortLink('time', 'Avg. time') ?></th>
                    </tr>
                </thead>
                <tbody class="divide-y divide-divider">
                    <?php foreach ($rows as $r):
                        $secs = (int)$r['avg_seconds'];
                        $timeLabel = $secs > 0 ? sprintf('%dm %02ds', intdiv($secs, 60), $secs % 60) : '—';
                    ?>
                        <tr class="hover:bg-paper">
                            <td class="max-w-0 px-4 py-2.5">
                                <p class="truncate font-semibold text-ink"><?= htmlspecialchars($r['path']) ?></p>
                                <p class="text-[11px] text-muted"><?= (int)$r['avg_scroll'] ?>% avg. scroll</p>
                            </td>
                            <td class="whitespace-nowrap px-4 py-2.5 text-right font-semibold text-ink"><?= number_format((int)$r['views']) ?></td>
                            <td class="whitespace-nowrap px-4 py-2.5 text-right text-muted"><?= number_format((int)$r['visitors']) ?></td>
                            <td class="whitespace-nowrap px-4 py-2.5 text-right text-muted"><?= number_format((int)$r['entrances']) ?></td>
                            <td class="whitespace-nowrap px-4 py-2.5 text-right text-muted"><?= $r['bounce_rate'] ?>%</td>
                            <td class="whitespace-nowrap px-4 py-2.5 text-right text-muted"><?= $timeLabel ?></td>
                        </tr>
                    <?php endforeach; ?>
                </tbody>
            </table>
        </div>
        <?php require __DIR__ . '/../_pagination.php'; ?>
    <?php endif; ?>
</section>
