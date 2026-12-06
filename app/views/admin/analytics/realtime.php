<?php
$card = static fn(string $label, string $valueHtml, string $sub = '') => '<div class="border border-divider bg-white p-4">'
    . '<p class="text-[10px] font-bold uppercase tracking-[0.1em] text-muted">' . htmlspecialchars($label) . '</p>'
    . '<p class="mt-2 text-[24px] font-bold leading-none text-ink">' . $valueHtml . '</p>'
    . ($sub !== '' ? '<p class="mt-1 text-[11px] text-muted">' . htmlspecialchars($sub) . '</p>' : '') . '</div>';
?>
<div class="mb-4 flex flex-wrap items-center justify-between gap-3">
    <div class="flex items-center gap-2">
        <span class="relative flex h-2 w-2">
            <span class="absolute inline-flex h-full w-full animate-ping bg-success opacity-70"></span>
            <span class="relative inline-flex h-2 w-2 bg-success"></span>
        </span>
        <p class="text-[12px] font-semibold text-ink">Live · refreshes every 10 seconds</p>
    </div>
    <div class="flex items-center gap-2">
        <select id="rt-window" class="border border-divider bg-white px-2.5 py-1.5 text-[12px] outline-none focus:border-slate">
            <option value="5">Last 5 minutes</option>
            <option value="30" selected>Last 30 minutes</option>
            <option value="60">Last 60 minutes</option>
        </select>
        <button type="button" id="rt-refresh" class="border border-divider bg-white px-3 py-1.5 text-[12px] font-semibold text-ink hover:border-slate">Refresh</button>
    </div>
</div>

<div class="grid grid-cols-2 gap-4 md:grid-cols-4">
    <?= $card('Right now', '<span id="rt-active">—</span>', 'active in the last 5 min') ?>
    <?= $card('In window', '<span id="rt-active30">—</span>', 'per selected window') ?>
    <?= $card('Pages open', '<span id="rt-pages-count">—</span>', 'distinct paths') ?>
    <?= $card('Events', '<span id="rt-events-count">—</span>', 'in window') ?>
</div>

<div class="mt-4 grid grid-cols-1 gap-4 xl:grid-cols-3">
    <section class="border border-divider bg-white">
        <div class="border-b border-divider px-4 py-3"><h2 class="text-[10px] font-bold uppercase tracking-[0.1em] text-muted">Top pages</h2></div>
        <ul id="rt-pages" class="divide-y divide-divider"></ul>
    </section>
    <section class="border border-divider bg-white">
        <div class="border-b border-divider px-4 py-3"><h2 class="text-[10px] font-bold uppercase tracking-[0.1em] text-muted">Sources</h2></div>
        <ul id="rt-sources" class="divide-y divide-divider"></ul>
    </section>
    <section class="border border-divider bg-white">
        <div class="border-b border-divider px-4 py-3"><h2 class="text-[10px] font-bold uppercase tracking-[0.1em] text-muted">Devices</h2></div>
        <ul id="rt-devices" class="divide-y divide-divider"></ul>
    </section>
</div>

<section class="mt-4 border border-divider bg-white">
    <div class="border-b border-divider px-4 py-3"><h2 class="text-[10px] font-bold uppercase tracking-[0.1em] text-muted">Live event feed</h2></div>
    <ul id="rt-feed" class="max-h-[400px] divide-y divide-divider overflow-y-auto"></ul>
</section>

<script>
(function () {
    var endpoint = '/managedm/analytics/realtime/data';
    var esc = function (v) {
        return String(v === null || v === undefined ? '' : v).replace(/[&<>"']/g, function (c) {
            return ({ '&': '&amp;', '<': '&lt;', '>': '&gt;', '"': '&quot;', "'": '&#39;' })[c];
        });
    };
    var list = function (id, rows, labelKey, valueKey) {
        var el = document.getElementById(id);
        if (!rows || !rows.length) {
            el.innerHTML = '<li class="px-4 py-6 text-center text-[12px] text-muted">Nothing in this window.</li>';
            return;
        }
        el.innerHTML = rows.map(function (r) {
            return '<li class="flex items-center justify-between gap-3 px-4 py-2">'
                + '<span class="max-w-0 truncate text-[12px] text-ink">' + esc(r[labelKey]) + '</span>'
                + '<span class="shrink-0 text-[12px] font-semibold text-muted">' + esc(r[valueKey]) + '</span></li>';
        }).join('');
    };
    var load = function () {
        var win = document.getElementById('rt-window').value;
        fetch(endpoint + '?min=' + encodeURIComponent(win), { headers: { 'Accept': 'application/json' }, credentials: 'same-origin' })
            .then(function (r) { return r.json(); })
            .then(function (d) {
                document.getElementById('rt-active').textContent = d.active || 0;
                document.getElementById('rt-active30').textContent = d.active30 || 0;
                var pages = d.pages || [];
                document.getElementById('rt-pages-count').textContent = pages.length;
                document.getElementById('rt-events-count').textContent = d.eventCount || 0;
                list('rt-pages', pages, 'path', 'views');
                list('rt-sources', d.sources || [], 'label', 'total');
                list('rt-devices', d.devices || [], 'label', 'total');
                var feed = document.getElementById('rt-feed');
                var recent = d.recent || [];
                if (!recent.length) {
                    feed.innerHTML = '<li class="px-4 py-6 text-center text-[12px] text-muted">Waiting for activity…</li>';
                } else {
                    feed.innerHTML = recent.map(function (r) {
                        return '<li class="flex items-baseline justify-between gap-3 px-4 py-2">'
                            + '<span class="max-w-0 truncate text-[12px] text-ink">' + esc(r.title || r.path) + ' · <span class="text-muted">' + esc(r.path) + '</span></span>'
                            + '<span class="shrink-0 text-[11px] text-muted">' + esc(r.when || r.viewed_at) + '</span></li>';
                    }).join('');
                }
            })
            .catch(function () {});
    };
    var timer = setInterval(load, 10000);
    document.getElementById('rt-refresh').addEventListener('click', load);
    document.getElementById('rt-window').addEventListener('change', load);
    document.addEventListener('visibilitychange', function () {
        clearInterval(timer);
        if (!document.hidden) {
            load();
            timer = setInterval(load, 10000);
        }
    });
    load();
})();
</script>
