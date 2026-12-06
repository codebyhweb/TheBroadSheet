<?php
$toggle = static function (string $key, bool $on, string $label, string $help): string {
    return '<div class="flex items-start justify-between gap-6 border-b border-divider py-3 last:border-b-0">'
        . '<div><p class="text-[12.5px] font-semibold text-ink">' . htmlspecialchars($label) . '</p>'
        . '<p class="mt-0.5 text-[11.5px] text-muted">' . htmlspecialchars($help) . '</p></div>'
        . '<label class="relative inline-flex shrink-0 cursor-pointer items-center">'
        . '<input type="checkbox" name="' . htmlspecialchars($key) . '" value="1" class="peer sr-only"' . ($on ? ' checked' : '') . '>'
        . '<span class="h-5 w-9 bg-mist transition peer-checked:bg-navy"></span>'
        . '<span class="absolute left-0.5 h-4 w-4 bg-white transition peer-checked:translate-x-4"></span>'
        . '</label></div>';
};
?>
<div class="grid grid-cols-1 gap-4 xl:grid-cols-[1.4fr_1fr]">
    <form method="post" action="/managedm/analytics/settings" class="border border-divider bg-white p-4">
        <?= csrf_field() ?>
        <h2 class="mb-1 text-[10px] font-bold uppercase tracking-[0.1em] text-muted">Collection</h2>
        <div class="mb-4">
            <?= $toggle('analytics_enabled', (bool)$settings['analytics_enabled'], 'Enable analytics collection', 'When off, no visitor data is recorded and the tracking script is not served.') ?>
            <?= $toggle('analytics_exclude_bots', (bool)$settings['analytics_exclude_bots'], 'Exclude known bots', 'Filters search engine crawlers, monitors and headless browsers.') ?>
            <?= $toggle('analytics_require_consent', (bool)$settings['analytics_require_consent'], 'Require cookie consent', 'Only track visitors who accepted all cookies.') ?>
            <?= $toggle('analytics_geo_enabled', (bool)$settings['analytics_geo_enabled'], 'Geographic reporting', 'Resolve visitor IPs against the local country range table.') ?>
        </div>

        <h2 class="mb-2 mt-6 text-[10px] font-bold uppercase tracking-[0.1em] text-muted">Limits</h2>
        <div class="grid grid-cols-1 gap-3 sm:grid-cols-2">
            <label class="block">
                <span class="mb-1 block text-[11.5px] font-semibold text-ink">Session timeout (minutes)</span>
                <input type="number" name="analytics_session_timeout" min="5" max="240" value="<?= (int)$settings['analytics_session_timeout'] ?>"
                       class="w-full border border-divider bg-paper px-2.5 py-1.5 text-[12.5px] outline-none focus:border-slate">
            </label>
            <label class="block">
                <span class="mb-1 block text-[11.5px] font-semibold text-ink">Retention (days)</span>
                <input type="number" name="analytics_retention_days" min="30" max="1095" value="<?= (int)$settings['analytics_retention_days'] ?>"
                       class="w-full border border-divider bg-paper px-2.5 py-1.5 text-[12.5px] outline-none focus:border-slate">
            </label>
        </div>
        <label class="mt-3 block">
            <span class="mb-1 block text-[11.5px] font-semibold text-ink">Internal IPs to ignore</span>
            <textarea name="analytics_exclude_internal_ips" rows="3" placeholder="One IP or CIDR per line, e.g. 102.89.0.0/16"
                      class="w-full border border-divider bg-paper px-2.5 py-1.5 text-[12.5px] outline-none focus:border-slate"><?= htmlspecialchars($settings['analytics_exclude_internal_ips']) ?></textarea>
        </label>

        <div class="mt-5 flex justify-end">
            <button type="submit" class="bg-navy px-4 py-2 text-[12.5px] font-semibold text-white hover:bg-navy-deep">Save settings</button>
        </div>
    </form>

    <div class="space-y-4">
        <section class="border border-divider bg-white p-4">
            <h2 class="mb-3 text-[10px] font-bold uppercase tracking-[0.1em] text-muted">Conversion definitions</h2>
            <?php if (empty($conversions)): ?>
                <p class="py-6 text-center text-[12px] text-muted">None defined yet.</p>
            <?php else: ?>
                <ul class="divide-y divide-divider">
                    <?php foreach ($conversions as $d): ?>
                        <li class="flex items-center justify-between gap-3 py-2">
                            <div class="min-w-0">
                                <p class="truncate text-[12.5px] font-semibold text-ink"><?= htmlspecialchars($d['name']) ?></p>
                                <p class="truncate text-[11px] text-muted"><?= htmlspecialchars($d['event_name']) ?><?= $d['counts_as_revenue'] ? ' Â· counts revenue' : '' ?></p>
                            </div>
                            <form method="post" action="/managedm/analytics/settings/conversion/<?= (int)$d['id'] ?>/toggle" class="shrink-0">
                                <?= csrf_field() ?>
                                <button type="submit" class="border px-2.5 py-1 text-[11px] font-semibold <?= $d['is_active'] ? 'border-success/40 bg-success/10 text-success' : 'border-divider bg-paper text-muted' ?>">
                                    <?= $d['is_active'] ? 'Active' : 'Inactive' ?>
                                </button>
                            </form>
                        </li>
                    <?php endforeach; ?>
                </ul>
            <?php endif; ?>

            <form method="post" action="/managedm/analytics/settings/conversion" class="mt-4 space-y-2 border-t border-divider pt-4">
                <?= csrf_field() ?>
                <input type="text" name="name" placeholder="Display name" required
                       class="w-full border border-divider bg-paper px-2.5 py-1.5 text-[12.5px] outline-none focus:border-slate">
                <input type="text" name="event_name" placeholder="event_name to match" required
                       class="w-full border border-divider bg-paper px-2.5 py-1.5 text-[12.5px] outline-none focus:border-slate">
                <label class="flex items-center gap-2 text-[11.5px] text-muted">
                    <input type="checkbox" name="counts_as_revenue" value="1" class="h-3.5 w-3.5">
                    Counts as revenue
                </label>
                <button type="submit" class="w-full bg-navy px-3 py-2 text-[12px] font-semibold text-white hover:bg-navy-deep">Add definition</button>
            </form>
        </section>

        <section class="border border-l-2 border-divider border-l-breaking bg-white p-4">
            <h2 class="text-[10px] font-bold uppercase tracking-[0.1em] text-muted">Purge data</h2>
            <p class="mt-1.5 text-[11.5px] text-muted">Permanently deletes analytics sessions, page views, events and conversions older than the retention window. Cannot be undone.</p>
            <form method="post" action="/managedm/analytics/settings/purge" class="mt-3 flex items-center gap-2"
                  onsubmit="return confirm('Delete analytics data older than ' + this.days.value + ' days? This cannot be undone.');">
                <?= csrf_field() ?>
                <input type="number" name="days" min="30" max="1095" value="<?= (int)$settings['analytics_retention_days'] ?>"
                       class="w-24 border border-divider bg-paper px-2.5 py-1.5 text-[12.5px] outline-none focus:border-slate">
                <button type="submit" class="bg-breaking px-3 py-1.5 text-[12px] font-semibold text-white hover:opacity-90">Purge older</button>
            </form>
        </section>
    </div>
</div>

