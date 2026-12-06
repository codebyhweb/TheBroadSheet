<?php
require_once __DIR__ . '/../ads.php';
$adUrl = ad_setting('ad_hweb_url', 'https://hwebtechnologies.com/');
$adCode = ad_setting('ad_code_in-article', '');
?>
<?php if ($adCode !== ''): ?>
<div data-ad-unit="code-in-article"><?= $adCode ?></div>
<?php else: ?>
<a href="<?= htmlspecialchars($adUrl) ?>" target="_blank" rel="noopener sponsored" data-ad-click="code-partner-hweb-square"
   class="group flex w-full flex-col items-center gap-2 border border-divider bg-white px-4 py-3 text-center sm:flex-row sm:gap-4 sm:text-left">
    <div class="flex min-w-0 flex-1 flex-col gap-0.5">
        <span class="flex items-center justify-center gap-2 text-[9px] font-bold uppercase tracking-[0.16em] text-gold-deep sm:justify-start">H-Web Technologies <?= ad_partner_tag() ?></span>
        <p class="font-serif text-[15px] font-bold leading-tight text-navy">Your business deserves a better website.</p>
        <p class="text-[11.5px] leading-snug text-muted">Web development, software, mobile apps and branding.</p>
    </div>
    <span class="shrink-0 bg-navy px-3 py-1.5 text-[10px] font-bold uppercase tracking-[0.1em] text-white transition group-hover:bg-gold-deep">Visit site</span>
</a>
<?php endif; ?>
