<?php
require __DIR__ . '/_range.php';
$conversionTotal = 0;
foreach ($summary as $s) {
    $conversionTotal += (int)$s['total'];
}
?>
<div class="grid grid-cols-2 gap-4 md:grid-cols-4">
    <?php foreach ([
        ['Conversions', number_format($conversionTotal), 'all goals'],
        ['Rate', ($totals['conversion_rate'] ?? 0) . '%', 'of sessions'],
        ['Sessions', number_format((int)($totals['sessions'] ?? 0)), 'in range'],
        ['Definitions', count($summary), 'event types'],
    ] as $card): ?>
        <div class="border border-divider bg-white p-4">
            <p class="text-[10px] font-bold uppercase tracking-[0.1em] text-muted"><?= htmlspecialchars($card[0]) ?></p>
            <p class="mt-2 text-[22px] font-bold leading-none text-ink"><?= htmlspecialchars((string)$card[1]) ?></p>
            <p class="mt-1 text-[11px] text-muted"><?= htmlspecialchars($card[2]) ?></p>
        </div>
    <?php endforeach; ?>
</div>

<div class="mt-4 grid grid-cols-1 gap-4 xl:grid-cols-2">
    <?php foreach ([
        ['By source', $bySource, 'Source'],
        ['By medium', $byMedium, 'Medium'],
        ['By device', $byDevice, 'Device'],
        ['By landing page', $byLanding, 'Landing page'],
    ] as $block): ?>
        <section class="border border-divider bg-white p-4">
            <h2 class="mb-3 text-[10px] font-bold uppercase tracking-[0.1em] text-muted"><?= htmlspecialchars($block[0]) ?></h2>
            <?= $shareTable($block[1], $block[2]) ?>
        </section>
    <?php endforeach; ?>
</div>

<section class="mt-4 border border-divider bg-white">
    <div class="border-b border-divider px-4 py-3">
        <h2 class="text-[10px] font-bold uppercase tracking-[0.1em] text-muted">Goal completions</h2>
    </div>
    <?php if (empty($summary)): ?>
        <p class="px-4 py-14 text-center text-[12.5px] text-muted">No conversions recorded for this period.</p>
    <?php else: ?>
        <table class="w-full text-[12.5px]">
            <thead class="border-b border-divider bg-paper text-[10px] uppercase tracking-[0.08em] text-muted">
                <tr>
                    <th class="px-4 py-2 text-left font-bold">Event</th>
                    <th class="px-4 py-2 text-right font-bold">Completions</th>
                    <th class="px-4 py-2 text-right font-bold">Users</th>
                </tr>
            </thead>
            <tbody class="divide-y divide-divider">
                <?php foreach ($summary as $s): ?>
                    <tr class="hover:bg-paper">
                        <td class="px-4 py-2.5 font-semibold text-ink"><?= htmlspecialchars($s['event_name']) ?></td>
                        <td class="px-4 py-2.5 text-right text-muted"><?= number_format((int)$s['total']) ?></td>
                        <td class="px-4 py-2.5 text-right text-muted"><?= number_format((int)$s['users']) ?></td>
                    </tr>
                <?php endforeach; ?>
            </tbody>
        </table>
    <?php endif; ?>
</section>
