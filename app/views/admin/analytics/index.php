<?php
$exportType = 'overview';
require __DIR__ . '/_range.php';
$fmt = static fn($v) => number_format((float)$v);
?>

<?php if ($measurementStart && strtotime($measurementStart) > strtotime('-2 days')): ?>
<div class="mb-4 border-l-4 border-link bg-white px-4 py-3">
    <p class="text-[12.5px] text-ink">Tracking began <strong><?= date('j M Y H:i', strtotime($measurementStart)) ?></strong>. Reports will fill in as visitors arrive.</p>
</div>
<?php endif; ?>

<?php if ($totals['sessions'] === 0): ?>
<div class="border border-divider bg-white px-6 py-14 text-center">
    <div class="mx-auto flex h-12 w-12 items-center justify-center rounded-full bg-paper text-muted">
        <svg viewBox="0 0 24 24" class="h-6 w-6" fill="none" stroke="currentColor" stroke-width="1.6" stroke-linecap="round"><path d="M3 3v18h18"></path><path d="M7 15l4-5 3 3 5-7"></path></svg>
    </div>
    <h2 class="mt-3 font-serif text-lg font-bold text-navy">No traffic recorded yet</h2>
    <p class="mx-auto mt-1 max-w-md text-[13px] text-muted">Once visitors browse the site, page views, sessions and conversions will appear here. Data is collected first-party — no external service involved.</p>
    <a href="/" target="_blank" rel="noopener" class="mt-4 inline-block border border-navy px-4 py-2 text-[11px] font-bold uppercase tracking-[0.08em] text-navy transition hover:bg-navy hover:text-white">Open the site</a>
</div>
<?php else: ?>

<div class="mb-4 grid grid-cols-2 gap-3 lg:grid-cols-4">
    <?php foreach ($kpis as $kpi): ?>
    <?php
    $value = $kpi['value'];
    $display = !empty($kpi['duration']) ? $fmtDuration((int)$value) : (!empty($kpi['percent']) ? $value . '%' : $fmt($value));
    $delta = $kpi['delta'];
    $good = $delta === null ? null : (($delta >= 0) !== !empty($kpi['invert']));
    ?>
    <div class="border border-divider bg-white px-3.5 py-3">
        <p class="text-[10px] font-bold uppercase tracking-[0.1em] text-muted"><?= htmlspecialchars($kpi['label']) ?></p>
        <p class="mt-1 font-serif text-2xl font-bold text-navy"><?= $display ?></p>
        <div class="mt-1 flex items-center gap-1.5 text-[11px]">
            <?php if ($delta === null): ?>
            <span class="text-muted">&mdash;</span>
            <?php else: ?>
            <span class="font-semibold <?= $good ? 'text-success' : 'text-breaking' ?>">
                <?= $delta > 0 ? '▲' : ($delta < 0 ? '▼' : '■') ?> <?= abs($delta) ?>%
            </span>
            <span class="text-muted">vs prev.</span>
            <?php endif; ?>
        </div>
    </div>
    <?php endforeach; ?>
</div>

<div class="mb-4 flex flex-wrap items-center gap-3 border border-divider bg-white px-4 py-2.5 text-[12px]">
    <span class="flex items-center gap-1.5"><span class="inline-block h-2 w-2 animate-pulse rounded-full bg-success"></span> <strong class="text-navy"><?= (int)$activeNow ?></strong> active now</span>
    <span class="text-divider">|</span>
    <span class="text-muted">Views / session <strong class="text-navy"><?= $totals['views_per_session'] ?></strong></span>
    <span class="text-divider">|</span>
    <span class="text-muted">Events / session <strong class="text-navy"><?= $totals['events_per_session'] ?></strong></span>
    <span class="text-divider">|</span>
    <span class="text-muted">New visitors <strong class="text-navy"><?= $fmt($totals['new_visitors']) ?></strong></span>
    <a href="/managedm/analytics/realtime" class="ml-auto text-[11px] font-bold uppercase tracking-[0.06em] text-link hover:text-navy">Real-time &rarr;</a>
</div>

<div class="mb-4 grid grid-cols-1 gap-4 xl:grid-cols-3">
    <div class="border border-divider bg-white p-4 xl:col-span-2">
        <h2 class="mb-3 text-[10px] font-bold uppercase tracking-[0.1em] text-muted">Traffic over time</h2>
        <div class="relative h-[240px] w-full">
            <canvas id="chart-traffic" class="block h-full w-full"></canvas>
        </div>
    </div>
    <div class="border border-divider bg-white p-4">
        <h2 class="mb-3 text-[10px] font-bold uppercase tracking-[0.1em] text-muted">Devices</h2>
        <div class="relative h-[240px] w-full">
            <canvas id="chart-devices" class="block h-full w-full"></canvas>
        </div>
    </div>
</div>

<div class="grid grid-cols-1 gap-4 xl:grid-cols-2">
    <div class="border border-divider bg-white p-4">
        <div class="mb-3 flex items-center justify-between">
            <h2 class="text-[10px] font-bold uppercase tracking-[0.1em] text-muted">Top sources</h2>
            <a href="/managedm/analytics/acquisition" class="text-[11px] font-semibold text-link hover:text-navy">All &rarr;</a>
        </div>
        <?php if (empty($sources)): ?>
        <p class="py-6 text-center text-[12px] text-muted">No data.</p>
        <?php else: ?>
        <ul class="space-y-2">
            <?php foreach ($sources as $s): ?>
            <li>
                <div class="flex items-center justify-between text-[12px]"><span class="truncate font-semibold text-ink"><?= htmlspecialchars($s['label']) ?></span><span class="shrink-0 pl-2 text-muted"><?= $fmt($s['sessions']) ?></span></div>
                <div class="mt-1 h-1.5 w-full bg-paper"><div class="h-full bg-navy" style="width: <?= max(2, (float)$s['share']) ?>%"></div></div>
            </li>
            <?php endforeach; ?>
        </ul>
        <?php endif; ?>
    </div>

    <div class="border border-divider bg-white p-4">
        <div class="mb-3 flex items-center justify-between">
            <h2 class="text-[10px] font-bold uppercase tracking-[0.1em] text-muted">Top pages</h2>
            <a href="/managedm/analytics/pages" class="text-[11px] font-semibold text-link hover:text-navy">All &rarr;</a>
        </div>
        <?php if (empty($topPages)): ?>
        <p class="py-6 text-center text-[12px] text-muted">No data.</p>
        <?php else: ?>
        <table class="w-full text-[12px]">
            <tbody class="divide-y divide-divider">
                <?php foreach ($topPages as $p): ?>
                <tr>
                    <td class="max-w-0 truncate py-1.5 pr-2 font-mono text-[11px] text-navy"><?= htmlspecialchars($p['path']) ?></td>
                    <td class="whitespace-nowrap py-1.5 text-right text-muted"><?= $fmt($p['views']) ?> views</td>
                </tr>
                <?php endforeach; ?>
            </tbody>
        </table>
        <?php endif; ?>
    </div>

    <div class="border border-divider bg-white p-4">
        <div class="mb-3 flex items-center justify-between">
            <h2 class="text-[10px] font-bold uppercase tracking-[0.1em] text-muted">Top countries</h2>
            <a href="/managedm/analytics/geo" class="text-[11px] font-semibold text-link hover:text-navy">All &rarr;</a>
        </div>
        <?php if (empty($countries)): ?>
        <p class="py-6 text-center text-[12px] text-muted">No geographic data available.</p>
        <?php else: ?>
        <ul class="space-y-2">
            <?php foreach ($countries as $c): ?>
            <li>
                <div class="flex items-center justify-between text-[12px]"><span class="truncate font-semibold text-ink"><?= htmlspecialchars($c['label']) ?></span><span class="shrink-0 pl-2 text-muted"><?= $fmt($c['sessions']) ?></span></div>
                <div class="mt-1 h-1.5 w-full bg-paper"><div class="h-full bg-gold-deep" style="width: <?= max(2, (float)$c['share']) ?>%"></div></div>
            </li>
            <?php endforeach; ?>
        </ul>
        <?php endif; ?>
    </div>

    <div class="border border-divider bg-white p-4">
        <div class="mb-3 flex items-center justify-between">
            <h2 class="text-[10px] font-bold uppercase tracking-[0.1em] text-muted">Conversions</h2>
            <a href="/managedm/analytics/conversions" class="text-[11px] font-semibold text-link hover:text-navy">All &rarr;</a>
        </div>
        <?php if (empty($conversions)): ?>
        <p class="py-6 text-center text-[12px] text-muted">No conversions in this period.</p>
        <?php else: ?>
        <table class="w-full text-[12px]">
            <tbody class="divide-y divide-divider">
                <?php foreach ($conversions as $c): ?>
                <tr>
                    <td class="py-1.5 pr-2 font-semibold text-ink"><?= htmlspecialchars((string)($c['label'] ?: $c['event_name'])) ?></td>
                    <td class="whitespace-nowrap py-1.5 text-right text-muted"><?= $fmt($c['total']) ?></td>
                </tr>
                <?php endforeach; ?>
            </tbody>
        </table>
        <?php endif; ?>
    </div>
</div>

<script src="https://cdn.jsdelivr.net/npm/chart.js@4.4.1/dist/chart.umd.min.js"></script>
<script>
    (function () {
        if (typeof Chart === 'undefined') return;
        Chart.defaults.font.family = "'Source Sans 3', system-ui, sans-serif";
        Chart.defaults.font.size = 11;
        Chart.defaults.color = '#687180';

        var series = <?= json_encode($series, JSON_UNESCAPED_UNICODE | JSON_HEX_TAG) ?>;
        var devices = <?= json_encode($devices, JSON_UNESCAPED_UNICODE | JSON_HEX_TAG) ?>;

        var trafficEl = document.getElementById('chart-traffic');
        if (trafficEl) {
            var maxPoint = series.reduce(function (m, d) {
                return Math.max(m, d.visitors, d.sessions, d.pageviews);
            }, 0);

            new Chart(trafficEl, {
                type: 'line',
                data: {
                    labels: series.map(function (d) { return d.label; }),
                    datasets: [
                        { label: 'Visitors', data: series.map(function (d) { return d.visitors; }), borderColor: '#101D36', backgroundColor: 'rgba(16,29,54,0.10)', fill: 'origin', tension: 0.25, borderWidth: 2, pointRadius: series.length > 30 ? 0 : 3, pointHoverRadius: 5, clip: 0 },
                        { label: 'Sessions', data: series.map(function (d) { return d.sessions; }), borderColor: '#A8822F', backgroundColor: 'transparent', fill: false, tension: 0.25, borderWidth: 2, pointRadius: series.length > 30 ? 0 : 3, pointHoverRadius: 5, clip: 0 },
                        { label: 'Page views', data: series.map(function (d) { return d.pageviews; }), borderColor: '#9AA6B8', borderDash: [4, 3], tension: 0, borderWidth: 1.5, fill: false, pointRadius: 0, pointHoverRadius: 4, clip: 0 }
                    ]
                },
                options: {
                    responsive: true,
                    maintainAspectRatio: false,
                    interaction: { mode: 'index', intersect: false },
                    layout: { padding: { top: 6, right: 6, bottom: 0, left: 0 } },
                    plugins: {
                        legend: { position: 'bottom', labels: { boxWidth: 10, boxHeight: 10, usePointStyle: true, padding: 14 } },
                        tooltip: { padding: 10, boxPadding: 4, cornerRadius: 2 }
                    },
                    scales: {
                        y: {
                            beginAtZero: true,
                            suggestedMax: maxPoint > 0 ? Math.ceil(maxPoint * 1.15) : 4,
                            grid: { color: '#F0F2F5', drawBorder: false },
                            border: { display: false },
                            ticks: { precision: 0, maxTicksLimit: 6, padding: 6 }
                        },
                        x: {
                            grid: { display: false },
                            border: { display: false },
                            ticks: { maxRotation: 0, autoSkip: true, maxTicksLimit: series.length > 14 ? 7 : 12, padding: 4 }
                        }
                    }
                }
            });
        }

        var devEl = document.getElementById('chart-devices');
        if (devEl && devices.length) {
            new Chart(devEl, {
                type: 'doughnut',
                data: {
                    labels: devices.map(function (d) { return d.label.charAt(0).toUpperCase() + d.label.slice(1); }),
                    datasets: [{ data: devices.map(function (d) { return d.sessions; }), backgroundColor: ['#101D36', '#A8822F', '#C9D1DD', '#3C4A6B', '#687180'], borderWidth: 0 }]
                },
                options: {
                    responsive: true,
                    maintainAspectRatio: false,
                    cutout: '62%',
                    layout: { padding: 4 },
                    plugins: { legend: { position: 'bottom', labels: { boxWidth: 10, boxHeight: 10, usePointStyle: true, padding: 12 } } }
                }
            });
        }
    })();
</script>
<?php endif; ?>
