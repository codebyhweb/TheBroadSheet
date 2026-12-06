<?php
require __DIR__ . '/_range.php';
$geoUnavailable = empty($countries);
?>
<?php if (empty($geoEnabled)): ?>
    <div class="mb-4 border-l-2 border-gold bg-white p-4">
        <p class="text-[12.5px] font-semibold text-ink">Geographic reporting is switched off.</p>
        <p class="mt-1 text-[12px] text-muted">Enable it in <a href="/managedm/analytics/settings" class="text-link underline">analytics settings</a>.</p>
    </div>
<?php endif; ?>

<div class="grid grid-cols-1 gap-4 xl:grid-cols-[1.3fr_1fr]">
    <section class="border border-divider bg-white">
        <div class="border-b border-divider px-4 py-3">
            <h2 class="text-[10px] font-bold uppercase tracking-[0.1em] text-muted">Countries</h2>
        </div>
        <?php if (empty($countries)): ?>
            <div class="px-4 py-14 text-center">
                <p class="text-[12.5px] text-muted">No country data for this period.</p>
                <?php if (!empty($geoUnavailable)): ?>
                    <p class="mx-auto mt-2 max-w-sm text-[11.5px] text-muted">No IP range table has been imported yet, so visitor IPs cannot be resolved to a country. Sessions still record their referrer, device and page data.</p>
                <?php endif; ?>
            </div>
        <?php else: ?>
            <table class="w-full text-[12.5px]">
                <thead class="border-b border-divider bg-paper text-[10px] uppercase tracking-[0.08em] text-muted">
                    <tr>
                        <th class="px-4 py-2 text-left font-bold">Country</th>
                        <th class="px-4 py-2 text-right font-bold">Sessions</th>
                        <th class="px-4 py-2 text-right font-bold">Share</th>
                    </tr>
                </thead>
                <tbody class="divide-y divide-divider">
                    <?php $top = max(array_map(static fn($c) => (int)$c['sessions'], $countries)); ?>
                    <?php foreach ($countries as $c): ?>
                        <tr>
                            <td class="px-4 py-2 font-semibold text-ink"><?= htmlspecialchars($c['label']) ?></td>
                            <td class="px-4 py-2 text-right text-muted"><?= number_format((int)$c['sessions']) ?></td>
                            <td class="w-32 px-4 py-2">
                                <div class="flex items-center gap-2">
                                    <div class="h-1.5 flex-1 bg-paper"><div class="h-full bg-slate" style="width:<?= $top > 0 ? round((int)$c['sessions'] / $top * 100) : 0 ?>%"></div></div>
                                    <span class="w-10 shrink-0 text-right text-muted"><?= $c['share'] ?>%</span>
                                </div>
                            </td>
                        </tr>
                    <?php endforeach; ?>
                </tbody>
            </table>
        <?php endif; ?>
    </section>

    <section class="border border-divider bg-white">
        <div class="border-b border-divider px-4 py-3">
            <h2 class="text-[10px] font-bold uppercase tracking-[0.1em] text-muted">Cities</h2>
        </div>
        <?php if (empty($cities)): ?>
            <p class="px-4 py-14 text-center text-[12.5px] text-muted">No city data for this period.</p>
        <?php else: ?>
            <table class="w-full text-[12.5px]">
                <tbody class="divide-y divide-divider">
                    <?php foreach ($cities as $c): ?>
                        <tr>
                            <td class="max-w-0 truncate px-4 py-2 font-semibold text-ink"><?= htmlspecialchars($c['label']) ?></td>
                            <td class="px-4 py-2 text-right text-muted"><?= number_format((int)$c['sessions']) ?></td>
                        </tr>
                    <?php endforeach; ?>
                </tbody>
            </table>
        <?php endif; ?>
    </section>
</div>
