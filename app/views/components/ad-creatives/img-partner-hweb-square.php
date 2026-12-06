<?php
require_once __DIR__ . '/../ads.php';
$adUrl = ad_setting('ad_sponsor_url', 'https://example.com/');
$adImg = '/assets/ads/morning-brief-728x90.svg';
?>
<a href="<?= htmlspecialchars($adUrl) ?>" target="_blank" rel="noopener sponsored" data-ad-click="img-partner-hweb-square" aria-label="Sponsored">
    <img src="<?= htmlspecialchars($adImg) ?>" alt="Advertise with The BroadSheet" width="728" height="90" class="h-[90px] w-full object-contain" loading="lazy" decoding="async">
</a>
