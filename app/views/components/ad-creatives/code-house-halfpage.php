<?php
require_once __DIR__ . '/../ads.php';
$adOrigin = rtrim(ad_setting('site_url', 'https://thedailymonitor.com.ng'), '/');
$adHref = $adOrigin . '/advertise';
$adCode = ad_setting('ad_code_half-page', '');
?>
<?php if ($adCode !== ''): ?>
<div data-ad-unit="code-half-page"><?= $adCode ?></div>
<?php else: ?>
<a href="<?= htmlspecialchars($adHref) ?>" data-ad-click="code-house-halfpage"
   class="group flex h-full w-full flex-col justify-between overflow-hidden bg-navy p-6 text-white">
    <div>
        <span class="flex items-center gap-2 text-[10px] font-bold uppercase tracking-[0.2em] text-gold">Advertise <?= ad_partner_tag() ?></span>
        <p class="mt-2 font-serif text-[26px] font-bold leading-[1.15]">Put your brand in front of decision-makers.</p>
        <p class="mt-3 text-[13px] leading-relaxed text-mist">Reach policymakers, business leaders and the global diaspora through The Daily Monitor.</p>
        <ul class="mt-4 space-y-1.5 text-[12px] text-mist">
            <li>Leaderboard &amp; billboard display</li>
            <li>Sponsored special reports</li>
            <li>Executive interviews</li>
            <li>Newsletter placements</li>
        </ul>
    </div>
    <span class="mt-5 block bg-gold px-4 py-3 text-center text-[11px] font-bold uppercase tracking-[0.12em] text-navy transition group-hover:bg-white">Get the Media Kit</span>
</a>
<?php endif; ?>
