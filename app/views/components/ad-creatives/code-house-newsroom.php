<?php
require_once __DIR__ . '/../ads.php';
$adOrigin = rtrim(ad_setting('site_url', 'https://thedailymonitor.com.ng'), '/');
$adHref = $adOrigin . '/newsletter';
$adCode = ad_setting('ad_code_leaderboard', '');
?>
<?php if ($adCode !== ''): ?>
<div data-ad-unit="code-leaderboard"><?= $adCode ?></div>
<?php else: ?>
<a href="<?= htmlspecialchars($adHref) ?>" data-ad-click="code-house-newsroom"
   class="group flex h-full w-full items-center justify-between gap-6 bg-navy px-6 text-white">
    <div class="min-w-0">
        <span class="flex items-center gap-2 text-[10px] font-bold uppercase tracking-[0.2em] text-gold">The Daily Monitor <?= ad_sponsor_tag() ?></span>
        <span class="mt-1 block truncate font-serif text-[19px] font-bold leading-tight">The Morning Brief — verified news, no noise.</span>
        <span class="mt-1 block truncate text-[12px] text-mist">Top stories from Nigeria and the world, in your inbox by 7am.</span>
    </div>
    <span class="shrink-0 bg-gold px-5 py-2.5 text-[11px] font-bold uppercase tracking-[0.1em] text-navy transition group-hover:bg-white">Subscribe Free</span>
</a>
<?php endif; ?>
