<?php
require_once __DIR__ . '/../ads.php';
$adUrl = ad_setting('ad_sponsor_url', 'https://example.com/');
$adImg = '/assets/ads/advertise-300x600.svg';
?>
<a href="<?= htmlspecialchars($adUrl) ?>" target="_blank" rel="noopener sponsored" data-ad-click="img-partner-hweb" aria-label="Sponsored">
    <img src="<?= htmlspecialchars($adImg) ?>" alt="Advertise with The BroadSheet" width="970" height="250" class="h-full w-full object-cover" loading="lazy" decoding="async">
</a>
