<?php
require_once __DIR__ . '/../ads.php';
$adUrl = ad_setting('ad_hweb_url', 'https://hwebtechnologies.com/');
$adImg = '/assets/ads/hweb-billboard-970x250.svg';
?>
<a href="<?= htmlspecialchars($adUrl) ?>" target="_blank" rel="noopener sponsored" data-ad-click="img-partner-hweb" aria-label="H-Web Technologies Limited">
    <img src="<?= htmlspecialchars($adImg) ?>" alt="H-Web Technologies Limited — web, software and mobile development" width="970" height="250" class="h-full w-full object-cover" loading="lazy" decoding="async">
</a>
