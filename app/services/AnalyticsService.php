<?php

namespace app\services;

use core\Application;
use PDO;

class AnalyticsService
{
    private const BOT_PATTERN = '/bot|crawl|spider|slurp|bingpreview|facebookexternalhit|whatsapp|telegrambot|headlesschrome|phantomjs|lighthouse|pingdom|uptime|monitor|curl|wget|python-requests|go-http-client|java\/|okhttp/i';

    private const SEARCH_HOSTS = ['google', 'bing', 'yahoo', 'duckduckgo', 'yandex', 'baidu', 'ecosia', 'brave', 'startpage'];
    private const SOCIAL_HOSTS = ['facebook', 'instagram', 'twitter', 'x.com', 't.co', 'linkedin', 'pinterest', 'reddit', 'tiktok', 'youtube', 'whatsapp', 'telegram', 'threads', 'mastodon'];

    private static ?array $settings = null;

    public static function setting(string $key, ?string $default = null): ?string
    {
        if (self::$settings === null) {
            self::$settings = [];
            try {
                $rows = Application::$app->db->pdo
                    ->query("SELECT setting_key, setting_value FROM site_settings WHERE setting_group = 'analytics'")
                    ->fetchAll(PDO::FETCH_ASSOC);
                foreach ($rows as $row) {
                    self::$settings[$row['setting_key']] = $row['setting_value'];
                }
            } catch (\Throwable $e) {
                self::$settings = [];
            }
        }
        return self::$settings[$key] ?? $default;
    }

    public static function isEnabled(): bool
    {
        return self::setting('analytics_enabled', '1') === '1';
    }

    public static function sessionTimeout(): int
    {
        return max(1, (int)self::setting('analytics_session_timeout', '30'));
    }

    public static function isBot(string $userAgent): bool
    {
        if (self::setting('analytics_exclude_bots', '1') !== '1') {
            return false;
        }
        return $userAgent !== '' && preg_match(self::BOT_PATTERN, $userAgent) === 1;
    }

    public static function isInternalIp(string $ip): bool
    {
        $list = trim((string)self::setting('analytics_exclude_internal_ips', ''));
        if ($list === '' || $ip === '') {
            return false;
        }
        foreach (preg_split('/[\s,]+/', $list) ?: [] as $entry) {
            $entry = trim($entry);
            if ($entry === '') {
                continue;
            }
            if ($entry === $ip) {
                return true;
            }
            if (str_contains($entry, '/') && self::cidrMatch($ip, $entry)) {
                return true;
            }
        }
        return false;
    }

    private static function cidrMatch(string $ip, string $cidr): bool
    {
        [$subnet, $bits] = array_pad(explode('/', $cidr, 2), 2, null);
        if ($bits === null) {
            return false;
        }
        $ipLong = ip2long($ip);
        $subnetLong = ip2long($subnet);
        if ($ipLong === false || $subnetLong === false) {
            return false;
        }
        $mask = -1 << (32 - (int)$bits);
        return ($ipLong & $mask) === ($subnetLong & $mask);
    }

    public static function normalizePath(?string $url): string
    {
        if ($url === null || $url === '') {
            return '/';
        }

        $path = $url;
        if (preg_match('#^https?://#i', $path)) {
            $parsed = parse_url($path);
            $path = $parsed['path'] ?? '/';
        }

        $path = '/' . ltrim(explode('?', $path)[0], '/');
        $path = preg_replace('#/+#', '/', $path) ?? $path;

        return substr($path, 0, 500);
    }

    public static function classifySource(?string $referrer, array $utm = []): array
    {
        $source = trim((string)($utm['utm_source'] ?? ''));
        $medium = trim((string)($utm['utm_medium'] ?? ''));

        if ($source !== '') {
            if ($medium === '') {
                $medium = 'referral';
            }
            return [
                'source' => substr($source, 0, 120),
                'medium' => substr($medium, 0, 120),
                'campaign' => self::clip($utm['utm_campaign'] ?? null, 150),
                'campaign_content' => self::clip($utm['utm_content'] ?? null, 150),
                'campaign_term' => self::clip($utm['utm_term'] ?? null, 150),
            ];
        }

        if ($referrer === '') {
            return ['source' => '(direct)', 'medium' => '(none)', 'campaign' => null, 'campaign_content' => null, 'campaign_term' => null];
        }

        $host = strtolower((string)parse_url($referrer, PHP_URL_HOST));
        $host = preg_replace('/^www\./', '', $host) ?? $host;
        $ownHost = strtolower((string)parse_url((string)($_SERVER['HTTP_HOST'] ?? 'thedailymonitor.com.ng'), PHP_URL_HOST));
        $ownHost = preg_replace('/^www\./', '', $ownHost) ?? $ownHost;

        if ($host === $ownHost || $host === '') {
            return ['source' => '(direct)', 'medium' => '(none)', 'campaign' => null, 'campaign_content' => null, 'campaign_term' => null];
        }

        foreach (self::SEARCH_HOSTS as $engine) {
            if (str_contains($host, $engine)) {
                return ['source' => $engine, 'medium' => 'organic', 'campaign' => null, 'campaign_content' => null, 'campaign_term' => null];
            }
        }

        foreach (self::SOCIAL_HOSTS as $network) {
            if (str_contains($host, $network)) {
                return ['source' => str_replace('.com', '', $network), 'medium' => 'social', 'campaign' => null, 'campaign_content' => null, 'campaign_term' => null];
            }
        }

        if (str_contains($host, 'mail') || str_contains($host, 'newsletter')) {
            return ['source' => $host, 'medium' => 'email', 'campaign' => null, 'campaign_content' => null, 'campaign_term' => null];
        }

        return ['source' => $host, 'medium' => 'referral', 'campaign' => null, 'campaign_content' => null, 'campaign_term' => null];
    }

    public static function parseUserAgent(string $ua): array
    {
        $device = 'desktop';
        if (preg_match('/ipad|tablet|playbook|silk|(android(?!.*mobile))/i', $ua)) {
            $device = 'tablet';
        } elseif (preg_match('/mobile|iphone|ipod|android.*mobile|windows phone|blackberry|opera mini|iemobile/i', $ua)) {
            $device = 'mobile';
        }

        $browser = 'Unknown';
        $version = null;
        $map = [
            'Edge' => '/edg(?:e|ios|a)?\/([\d.]+)/i',
            'Opera' => '/opr\/([\d.]+)|opera[ \/]([\d.]+)/i',
            'Samsung Internet' => '/samsungbrowser\/([\d.]+)/i',
            'Chrome' => '/chrome\/([\d.]+)/i',
            'Firefox' => '/firefox\/([\d.]+)/i',
            'Safari' => '/version\/([\d.]+).*safari/i',
            'IE' => '/(?:msie |rv:)([\d.]+)/i',
        ];
        foreach ($map as $name => $pattern) {
            if (preg_match($pattern, $ua, $m)) {
                $browser = $name;
                $version = $m[1] !== '' ? $m[1] : ($m[2] ?? null);
                break;
            }
        }

        $os = 'Unknown';
        $osMap = [
            'Windows' => '/windows nt/i',
            'iOS' => '/iphone|ipad|ipod/i',
            'Android' => '/android/i',
            'macOS' => '/mac os x/i',
            'Linux' => '/linux/i',
            'ChromeOS' => '/cros/i',
        ];
        foreach ($osMap as $name => $pattern) {
            if (preg_match($pattern, $ua)) {
                $os = $name;
                break;
            }
        }

        return [
            'device_type' => $device,
            'browser' => $browser,
            'browser_version' => $version !== null ? substr($version, 0, 30) : null,
            'os' => $os,
        ];
    }

    public static function lookupCountry(string $ip): array
    {
        if (self::setting('analytics_geo_enabled', '1') !== '1' || $ip === '') {
            return ['country_code' => null, 'country_name' => null];
        }

        $long = ip2long($ip);
        if ($long === false) {
            return ['country_code' => null, 'country_name' => null];
        }

        try {
            $stmt = Application::$app->db->pdo->prepare(
                'SELECT country_code, country_name FROM analytics_ip_ranges WHERE ip_from <= ? AND ip_to >= ? LIMIT 1'
            );
            $stmt->execute([$long, $long]);
            $row = $stmt->fetch(PDO::FETCH_ASSOC);
            if ($row) {
                return ['country_code' => $row['country_code'], 'country_name' => $row['country_name']];
            }
        } catch (\Throwable $e) {
        }

        return ['country_code' => null, 'country_name' => null];
    }

    public static function visitorKey(): ?string
    {
        $cookie = $_COOKIE['tdm_vid'] ?? null;
        if (is_string($cookie) && preg_match('/^[a-f0-9]{32}$/', $cookie)) {
            return $cookie;
        }
        return null;
    }

    public static function issueVisitorKey(): string
    {
        $key = bin2hex(random_bytes(16));
        $secure = (!empty($_SERVER['HTTPS']) && $_SERVER['HTTPS'] !== 'off');
        setcookie('tdm_vid', $key, [
            'expires' => time() + 60 * 60 * 24 * 365,
            'path' => '/',
            'secure' => $secure,
            'httponly' => true,
            'samesite' => 'Lax',
        ]);
        $_COOKIE['tdm_vid'] = $key;
        return $key;
    }

    public static function consentGranted(): bool
    {
        if (self::setting('analytics_require_consent', '0') !== '1') {
            return true;
        }
        $consent = (string)($_COOKIE['tdm-cookie-consent'] ?? '');
        return $consent === 'all';
    }

    public static function shouldTrack(): bool
    {
        if (!self::isEnabled()) {
            return false;
        }
        if (self::isBot($_SERVER['HTTP_USER_AGENT'] ?? '')) {
            return false;
        }
        if (self::isInternalIp($_SERVER['REMOTE_ADDR'] ?? '')) {
            return false;
        }
        return true;
    }

    public static function clip($value, int $max): ?string
    {
        if ($value === null) {
            return null;
        }
        $value = trim((string)$value);
        if ($value === '') {
            return null;
        }
        return substr($value, 0, $max);
    }

    public static function uuid(): string
    {
        $b = random_bytes(16);
        $b[6] = chr((ord($b[6]) & 0x0f) | 0x40);
        $b[8] = chr((ord($b[8]) & 0x3f) | 0x80);
        return vsprintf('%s%s-%s-%s-%s-%s%s%s', str_split(bin2hex($b), 4));
    }
}
