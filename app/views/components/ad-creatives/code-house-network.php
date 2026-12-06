<?php
require_once __DIR__ . '/../ads.php';
$adOrigin = rtrim(ad_setting('site_url', 'https://thedailymonitor.com.ng'), '/');
$adHref = $adOrigin . '/newsletter';
$adCode = ad_setting('ad_code_mpu', '');
?>
<?php if ($adCode !== ''): ?>
<div data-ad-unit="code-mpu"><?= $adCode ?></div>
<?php else: ?>
<a href="<?= htmlspecialchars($adHref) ?>" data-ad-click="code-house-network"
   class="flex h-full w-full flex-col justify-between bg-paper p-5">
    <div>
        <span class="flex items-center gap-2 text-[10px] font-bold uppercase tracking-[0.18em] text-gold-deep">Marketplace <?= ad_sponsor_tag() ?></span>
        <p class="mt-2 font-serif text-[21px] font-bold leading-tight text-navy">Advertise to Nigeria's decision-makers.</p>
        <p class="mt-2 text-[13px] leading-relaxed text-muted">Display, sponsored reports and newsletter placements. Media kit available on request.</p>
    </div>
    <span class="mt-4 block bg-navy px-4 py-2.5 text-center text-[11px] font-bold uppercase tracking-[0.12em] text-white">Request Media Kit</span>
</a>
<?php endif; ?>
