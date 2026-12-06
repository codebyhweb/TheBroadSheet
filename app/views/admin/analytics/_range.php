<?php
$presets = [
    'today' => 'Today',
    'yesterday' => 'Yesterday',
    'last7' => 'Last 7 days',
    'last28' => 'Last 28 days',
    'last30' => 'Last 30 days',
    'last90' => 'Last 90 days',
    'this_month' => 'This month',
    'prev_month' => 'Previous month',
];
$fmtDuration = static function (int $seconds): string {
    if ($seconds <= 0) return '0s';
    if ($seconds < 60) return $seconds . 's';
    $m = intdiv($seconds, 60);
    $s = $seconds % 60;
    if ($m < 60) return $m . 'm ' . $s . 's';
    return intdiv($m, 60) . 'h ' . ($m % 60) . 'm';
};
$exportUrl = static function (string $type) use ($range): string {
    return '/managedm/analytics/export?' . http_build_query(['range' => $range['preset'], 'from' => $range['from'], 'to' => $range['to'], 'type' => $type]);
};
$fmt = static fn($v) => number_format((float)$v);
$shareTable = static function (array $rows, string $heading): string {
    if (empty($rows)) {
        return '<p class="py-8 text-center text-[12px] text-muted">No data for this period.</p>';
    }
    $out = '<div class="overflow-x-auto"><table class="w-full text-[12.5px]"><thead class="border-b border-divider text-[10px] uppercase tracking-[0.08em] text-muted"><tr>'
        . '<th class="py-2 text-left font-bold">' . htmlspecialchars($heading) . '</th>'
        . '<th class="py-2 text-right font-bold">Sessions</th>'
        . '<th class="py-2 text-right font-bold">Visitors</th>'
        . '<th class="py-2 text-right font-bold">Share</th>'
        . '</tr></thead><tbody class="divide-y divide-divider">';
    foreach ($rows as $r) {
        $out .= '<tr><td class="max-w-0 truncate py-2 pr-3 font-semibold text-ink">' . htmlspecialchars((string)$r['label']) . '</td>'
            . '<td class="py-2 text-right text-muted">' . number_format((int)$r['sessions']) . '</td>'
            . '<td class="py-2 text-right text-muted">' . number_format((int)$r['visitors']) . '</td>'
            . '<td class="whitespace-nowrap py-2 text-right text-muted">' . $r['share'] . '%</td></tr>';
    }
    return $out . '</tbody></table></div>';
};
?>
<div class="mb-4 flex flex-wrap items-center gap-2 border border-divider bg-white px-3 py-2.5">

    <a href="/managedm/analytics?<?= htmlspecialchars(http_build_query(['range' => $range['preset']])) ?>" class="hidden"></a>

    <div class="flex flex-wrap items-center gap-1">
        <?php foreach ($presets as $key => $label): ?>
        <a href="?<?= htmlspecialchars(http_build_query(['range' => $key])) ?>" class="border px-2.5 py-1.5 text-[11px] font-semibold transition <?= $range['preset'] === $key ? 'border-navy bg-navy text-white' : 'border-divider bg-white text-ink hover:border-navy hover:text-navy' ?>"><?= $label ?></a>
        <?php endforeach; ?>
    </div>

    <form method="GET" class="flex flex-wrap items-center gap-1.5 sm:ml-auto">
        <input type="hidden" name="range" value="custom">
        <label for="an-from" class="sr-only">From date</label>
        <input id="an-from" type="date" name="from" value="<?= htmlspecialchars($range['from']) ?>" max="<?= date('Y-m-d') ?>" class="border border-divider px-2 py-1.5 text-[12px] focus:border-navy focus:outline-none">
        <span class="text-[11px] text-muted">to</span>
        <label for="an-to" class="sr-only">To date</label>
        <input id="an-to" type="date" name="to" value="<?= htmlspecialchars($range['to']) ?>" max="<?= date('Y-m-d') ?>" class="border border-divider px-2 py-1.5 text-[12px] focus:border-navy focus:outline-none">
        <button type="submit" class="border border-navy px-2.5 py-1.5 text-[11px] font-bold uppercase tracking-[0.06em] text-navy transition hover:bg-navy hover:text-white">Apply</button>
    </form>

    <?php if (\core\Access::can('analytics.export') && !empty($exportType)): ?>
    <a href="<?= htmlspecialchars($exportUrl($exportType)) ?>" class="border border-divider px-2.5 py-1.5 text-[11px] font-bold uppercase tracking-[0.06em] text-muted transition hover:border-navy hover:text-navy">CSV</a>
    <?php endif; ?>
</div>

<div class="mb-4 text-[11px] text-muted">
    Showing <span class="font-semibold text-navy"><?= date('j M Y', strtotime($range['from'])) ?></span> to <span class="font-semibold text-navy"><?= date('j M Y', strtotime($range['to'])) ?></span>
    &middot; compared with <?= date('j M Y', strtotime($range['prev_from'])) ?>&ndash;<?= date('j M Y', strtotime($range['prev_to'])) ?>
    &middot; all times in <?= htmlspecialchars(date_default_timezone_get()) ?>
</div>
