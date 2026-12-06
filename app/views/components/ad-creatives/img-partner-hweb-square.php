<?php
require_once __DIR__ . '/../ads.php';
$adUrl = ad_setting('ad_hweb_url', 'https://hwebtechnologies.com/');
$adImg = '/assets/ads/hweb-728x90.svg';
?>
<a href="<?= htmlspecialchars($adUrl) ?>" target="_blank" rel="noopener sponsored" data-ad-click="img-partner-hweb-square" aria-label="H-Web Technologies Limited">
    <img src="<?= htmlspecialchars($adImg) ?>" alt="H-Web Technologies — your business deserves a better website" width="728" height="90" class="h-[90px] w-full object-contain" loading="lazy" decoding="async">
</a>
