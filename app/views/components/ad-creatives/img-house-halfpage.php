<?php
require_once __DIR__ . '/../ads.php';
$adOrigin = rtrim(ad_setting('site_url', 'https://thedailymonitor.com.ng'), '/');
$adHref = $adOrigin . '/advertise';
$adImg = '/assets/ads/advertise-300x600.svg';
?>
<a href="<?= htmlspecialchars($adHref) ?>" data-ad-click="img-house-halfpage" aria-label="Advertise with The Daily Monitor">
    <img src="<?= htmlspecialchars($adImg) ?>" alt="Advertise with The Daily Monitor" width="300" height="600" class="h-full w-full object-cover" loading="lazy" decoding="async">
</a>
