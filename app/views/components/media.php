<?php
if (!function_exists('media_image_url')) {
    function media_image_url(?string $url, int $width = 1200): string
    {
        if (!$url) {
            return '/assets/brand/tdm-og-default.png';
        }
        if (str_contains($url, 'res.cloudinary.com') && preg_match('#/upload/(?:v\d+/)?(.+)$#', $url, $m)) {
            return 'https://res.cloudinary.com/' . (preg_replace('#^https?://res\.cloudinary\.com/([^/]+)/.*$#', '$1', $url)) .
                '/image/upload/f_auto,q_auto,c_limit,w_' . $width . '/' . $m[1];
        }
        return $url;
    }

    function media_srcset(?string $url): string
    {
        if (!$url || !str_contains($url, 'res.cloudinary.com')) {
            return '';
        }
        $widths = [400, 640, 800, 1200, 1600];
        $parts = [];
        foreach ($widths as $w) {
            $parts[] = media_image_url($url, $w) . ' ' . $w . 'w';
        }
        return implode(', ', $parts);
    }
}
