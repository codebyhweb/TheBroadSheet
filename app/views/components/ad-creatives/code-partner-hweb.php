<?php
require_once __DIR__ . '/../ads.php';
$adUrl = ad_setting('ad_hweb_url', 'https://hwebtechnologies.com/');
$adPhone = ad_setting('ad_hweb_phone', '+2348139097039');
$adCode = ad_setting('ad_code_billboard', '');
?>
<?php if ($adCode !== ''): ?>
<div data-ad-unit="code-billboard"><?= $adCode ?></div>
<?php else: ?>
<a href="<?= htmlspecialchars($adUrl) ?>" target="_blank" rel="noopener sponsored" data-ad-click="code-partner-hweb"
   class="group flex h-full w-full items-center gap-6 border border-divider bg-white px-7">
    <div class="min-w-0 flex-1">
        <span class="flex items-center gap-2 text-[10px] font-bold uppercase tracking-[0.2em] text-gold-deep">H-Web Technologies Limited <?= ad_partner_tag() ?></span>
        <p class="mt-1.5 font-serif text-[26px] font-bold leading-[1.15] text-navy">Websites, software and mobile apps built to convert.</p>
        <p class="mt-1.5 text-[13px] text-muted">Nigerian digital agency · 6+ years · 50+ projects delivered · RC 8805827</p>
    </div>
    <div class="shrink-0 text-right">
        <span class="block bg-navy px-6 py-3 text-[11px] font-bold uppercase tracking-[0.12em] text-white transition group-hover:bg-gold-deep">Start a Project</span>
        <span class="mt-2 block text-[12px] font-semibold text-muted"><?= htmlspecialchars($adPhone) ?></span>
    </div>
</a>
<?php endif; ?>
