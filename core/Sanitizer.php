<?php

namespace core;

class Sanitizer
{
    private const DROP_WITH_CONTENT = ['script', 'style', 'noscript', 'template', 'object', 'embed', 'applet', 'form', 'input', 'button', 'textarea', 'select', 'link', 'meta', 'base', 'svg', 'math'];

    private const ALLOWED_TAGS = [
        'p', 'br', 'strong', 'b', 'em', 'i', 'u', 's', 'sub', 'sup',
        'h2', 'h3', 'h4', 'blockquote', 'ul', 'ol', 'li',
        'a', 'img', 'figure', 'figcaption',
        'table', 'thead', 'tbody', 'tfoot', 'tr', 'th', 'td', 'caption',
        'hr', 'span', 'div', 'cite', 'q', 'abbr', 'small',
        'iframe', 'video', 'source', 'audio',
    ];

    private const VOID_TAGS = ['br', 'img', 'hr', 'source'];

    private const ALLOWED_ATTRS = [
        'a' => ['href', 'title', 'target', 'rel'],
        'img' => ['src', 'alt', 'title', 'width', 'height', 'loading', 'srcset', 'sizes'],
        'iframe' => ['src', 'width', 'height', 'title', 'allow', 'allowfullscreen', 'frameborder', 'loading'],
        'video' => ['src', 'controls', 'width', 'height', 'poster', 'preload'],
        'source' => ['src', 'type', 'media'],
        'audio' => ['src', 'controls', 'preload'],
        'td' => ['colspan', 'rowspan'],
        'th' => ['colspan', 'rowspan', 'scope'],
        'blockquote' => ['cite'],
        'q' => ['cite'],
        'abbr' => ['title'],
        'ol' => ['start', 'type'],
    ];

    private const ALLOWED_SCHEMES = ['http', 'https', 'mailto', 'tel'];

    private const TRUSTED_EMBED_HOSTS = [
        'www.youtube.com', 'youtube.com', 'youtu.be', 'www.youtube-nocookie.com',
        'player.vimeo.com', 'vimeo.com', 'www.dailymotion.com',
        'open.spotify.com', 'w.soundcloud.com', 'soundcloud.com',
        'datawrapper.dwcdn.net', 'flo.uri.sh', 'public.flourish.studio',
    ];

    public static function html(?string $html): string
    {
        if ($html === null || trim($html) === '') {
            return '';
        }

        try {
            return self::sanitize($html);
        } catch (\Throwable $e) {
            return self::fallback($html);
        }
    }

    private static function sanitize(string $html): string
    {
        $html = self::toValidUtf8($html);
        $html = preg_replace('/<\?xml[^>]*\?>/i', '', $html) ?? $html;
        $html = preg_replace('/<meta[^>]+charset[^>]*>/i', '', $html) ?? $html;

        $previous = libxml_use_internal_errors(true);
        $doc = new \DOMDocument('1.0', 'UTF-8');
        $loaded = $doc->loadHTML(
            '<?xml encoding="UTF-8"><html><body><div id="sanitizer-root">' . $html . '</div></body></html>',
            LIBXML_HTML_NODEFDTD | LIBXML_NONET
        );
        libxml_clear_errors();
        libxml_use_internal_errors($previous);

        if (!$loaded) {
            return self::fallback($html);
        }

        $root = $doc->getElementById('sanitizer-root');
        if (!$root) {
            $xpath = new \DOMXPath($doc);
            $found = $xpath->query('//*[@id="sanitizer-root"]');
            $root = $found && $found->length ? $found->item(0) : null;
        }
        if (!$root) {
            return self::fallback($html);
        }

        self::cleanNode($root, $doc, true);

        $out = '';
        foreach ($root->childNodes as $child) {
            $out .= $doc->saveHTML($child);
        }

        return trim($out);
    }

    private static function toValidUtf8(string $html): string
    {
        if (preg_match('//u', $html) === 1) {
            return $html;
        }

        if (function_exists('mb_convert_encoding')) {
            $converted = @mb_convert_encoding($html, 'UTF-8', 'UTF-8');
            if (is_string($converted)) {
                return $converted;
            }
        }

        return (string)preg_replace('/[\x80-\xFF]/', '', $html);
    }

    private static function fallback(string $html): string
    {
        $allowed = '<p><br><strong><b><em><i><u><ul><ol><li><h2><h3><h4><blockquote><a><img><hr><figure><figcaption>';
        return trim(strip_tags($html, $allowed));
    }

    private static function cleanNode(\DOMNode $node, \DOMDocument $doc, bool $isRoot = false): void
    {
        if ($node->nodeType === XML_COMMENT_NODE || $node->nodeType === XML_PI_NODE) {
            $node->parentNode?->removeChild($node);
            return;
        }

        if ($node->nodeType === XML_TEXT_NODE) {
            return;
        }

        if ($node->nodeType !== XML_ELEMENT_NODE) {
            return;
        }

        $tag = strtolower($node->nodeName);

        if (in_array($tag, self::DROP_WITH_CONTENT, true)) {
            $node->parentNode?->removeChild($node);
            return;
        }

        if (!$isRoot && !in_array($tag, self::ALLOWED_TAGS, true)) {
            self::unwrap($node);
            return;
        }

        if ($tag === 'iframe' && !self::isTrustedEmbed($node)) {
            $node->parentNode?->removeChild($node);
            return;
        }

        self::cleanAttributes($node, $tag);

        if ($tag === 'a') {
            self::hardenLink($node);
        }

        $children = [];
        foreach ($node->childNodes as $child) {
            $children[] = $child;
        }
        foreach ($children as $child) {
            self::cleanNode($child, $doc);
        }
    }

    private static function cleanAttributes(\DOMElement $el, string $tag): void
    {
        $allowed = self::ALLOWED_ATTRS[$tag] ?? [];

        $remove = [];
        foreach ($el->attributes as $attr) {
            $name = strtolower($attr->nodeName);

            if (str_starts_with($name, 'on') || !in_array($name, $allowed, true)) {
                $remove[] = $attr->nodeName;
                continue;
            }

            if (in_array($name, ['href', 'src', 'srcset', 'cite', 'poster'], true)) {
                if (!self::isSafeUrl($attr->nodeValue)) {
                    $remove[] = $attr->nodeName;
                }
            }
        }

        foreach ($remove as $name) {
            $el->removeAttribute($name);
        }
    }

    private static function hardenLink(\DOMElement $el): void
    {
        if (!$el->hasAttribute('href')) {
            self::unwrap($el);
            return;
        }

        $href = trim($el->getAttribute('href'));
        if ($href === '' || str_starts_with($href, '#')) {
            return;
        }

        $host = parse_url($href, PHP_URL_HOST);
        $isExternal = $host !== null && !str_contains($host, 'thedailymonitor.com.ng');

        if ($isExternal) {
            $el->setAttribute('rel', 'noopener noreferrer nofollow');
            $el->setAttribute('target', '_blank');
        }
    }

    private static function isTrustedEmbed(\DOMElement $el): bool
    {
        $src = trim($el->getAttribute('src'));
        if ($src === '') {
            return false;
        }

        $host = parse_url($src, PHP_URL_HOST);
        if (!$host) {
            return false;
        }

        return in_array(strtolower($host), self::TRUSTED_EMBED_HOSTS, true);
    }

    public static function isSafeUrl(?string $url): bool
    {
        if ($url === null) {
            return false;
        }

        $url = trim($url);
        if ($url === '') {
            return false;
        }

        if (str_starts_with($url, '//')) {
            return true;
        }

        if (str_starts_with($url, '/') || str_starts_with($url, '#')) {
            return true;
        }

        $scheme = parse_url($url, PHP_URL_SCHEME);
        if ($scheme === null) {
            return true;
        }

        return in_array(strtolower($scheme), self::ALLOWED_SCHEMES, true);
    }

    private static function unwrap(\DOMNode $node): void
    {
        $parent = $node->parentNode;
        if (!$parent) {
            return;
        }

        while ($node->firstChild) {
            $parent->insertBefore($node->firstChild, $node);
        }

        $parent->removeChild($node);
    }

    public static function plainText(?string $html, int $limit = 0): string
    {
        $text = trim(preg_replace('/\s+/', ' ', strip_tags((string)$html)) ?? '');
        return $limit > 0 ? mb_substr($text, 0, $limit) : $text;
    }
}
