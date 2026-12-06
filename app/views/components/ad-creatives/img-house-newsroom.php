<?php
require_once __DIR__ . '/../ads.php';
$adOrigin = rtrim(ad_setting('site_url', 'https://thedailymonitor.com.ng'), '/');
$adHref = $adOrigin . '/newsletter';
$adImg = '/assets/ads/morning-brief-728x90.svg';
?>
<a href="<?= htmlspecialchars($adHref) ?>" data-ad-click="img-house-newsroom" aria-label="Subscribe to The Morning Brief">
    <img src="<?= htmlspecialchars($adImg) ?>" alt="The Daily Monitor — The Morning Brief newsletter" width="728" height="90" class="h-full w-full object-cover" loading="lazy" decoding="async">
</a>
