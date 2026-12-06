<?php
require_once __DIR__ . '/../ads.php';
$adOrigin = rtrim(ad_setting('site_url', 'https://thedailymonitor.com.ng'), '/');
$adHref = $adOrigin . '/newsletter';
$adImg = '/assets/ads/morning-brief-300x250.svg';
?>
<a href="<?= htmlspecialchars($adHref) ?>" data-ad-click="img-house-network" aria-label="Subscribe to the Newsroom Briefing">
    <img src="<?= htmlspecialchars($adImg) ?>" alt="The Daily Monitor — Newsroom Briefing" width="300" height="250" class="h-full w-full object-cover" loading="lazy" decoding="async">
</a>
