<?php

namespace app\services;

use core\Application;
use PDO;

class AnalyticsCollector
{
    private PDO $pdo;

    public function __construct()
    {
        $this->pdo = Application::$app->db->pdo;
    }

    public function handlePageview(array $payload): array
    {
        $path = AnalyticsService::normalizePath($payload['path'] ?? '/');
        $title = AnalyticsService::clip($payload['title'] ?? null, 255);
        $referrer = (string)($payload['referrer'] ?? ($_SERVER['HTTP_REFERER'] ?? ''));

        $utm = [
            'utm_source' => $_COOKIE['tdm_utm_source'] ?? ($payload['utm_source'] ?? ''),
            'utm_medium' => $_COOKIE['tdm_utm_medium'] ?? ($payload['utm_medium'] ?? ''),
            'utm_campaign' => $_COOKIE['tdm_utm_campaign'] ?? ($payload['utm_campaign'] ?? ''),
            'utm_content' => $_COOKIE['tdm_utm_content'] ?? ($payload['utm_content'] ?? ''),
            'utm_term' => $_COOKIE['tdm_utm_term'] ?? ($payload['utm_term'] ?? ''),
        ];

        $session = $this->resolveSession($path, $referrer, $utm, $payload);
        $sessionId = (int)$session['session_id'];

        $this->pdo->prepare(
            'UPDATE analytics_pageviews SET is_exit = 0 WHERE session_id = ? AND is_exit = 1'
        )->execute([$sessionId]);

        $this->pdo->prepare(
            'INSERT INTO analytics_pageviews (uuid, session_id, visitor_key, user_id, path, title, is_landing, is_exit, engagement_seconds, scroll_depth, viewed_at)
             VALUES (?,?,?,?,?,?,?,1,0,0,NOW())'
        )->execute([
            AnalyticsService::uuid(),
            $sessionId,
            $session['visitor_key'],
            $session['user_id'],
            $path,
            $title,
            $session['is_new'] ? 1 : 0,
        ]);

        $this->pdo->prepare(
            'UPDATE analytics_sessions SET page_view_count = page_view_count + 1, exit_path = ?, last_seen_at = NOW() WHERE id = ?'
        )->execute([$path, $sessionId]);

        $this->finalizeSession($sessionId);

        $this->pdo->prepare('UPDATE articles SET view_count = view_count + 1, updated_at = updated_at WHERE slug = ? AND deleted_at IS NULL')
            ->execute([basename($path)]);

        return ['session_id' => $sessionId, 'visitor_key' => $session['visitor_key']];
    }

    private function resolveSession(string $path, string $referrer, array $utm, array $payload = []): array
    {
        $visitorKey = AnalyticsService::visitorKey();
        $isNewVisitor = false;

        if ($visitorKey === null) {
            $visitorKey = AnalyticsService::issueVisitorKey();
            $isNewVisitor = true;
        }

        $timeout = AnalyticsService::sessionTimeout() * 60;
        $sessionCookie = $_COOKIE['tdm_sid'] ?? null;

        $userId = null;
        try {
            $authUser = \core\Auth::user();
            $userId = $authUser ? (int)$authUser->id : null;
        } catch (\Throwable $e) {
            $userId = null;
        }

        if (is_string($sessionCookie) && preg_match('/^[a-f0-9]{32}$/', $sessionCookie)) {
            $stmt = $this->pdo->prepare(
                'SELECT * FROM analytics_sessions WHERE session_key = ? AND last_seen_at >= DATE_SUB(NOW(), INTERVAL ? SECOND) LIMIT 1'
            );
            $stmt->execute([$sessionCookie, $timeout]);
            $existing = $stmt->fetch(PDO::FETCH_ASSOC);

            if ($existing) {
                return [
                    'session_id' => (int)$existing['id'],
                    'visitor_key' => $existing['visitor_key'],
                    'user_id' => $existing['user_id'] !== null ? (int)$existing['user_id'] : null,
                    'is_new' => false,
                ];
            }
        }

        $hasPriorSession = false;
        $prior = $this->pdo->prepare('SELECT 1 FROM analytics_sessions WHERE visitor_key = ? LIMIT 1');
        $prior->execute([$visitorKey]);
        $hasPriorSession = (bool)$prior->fetchColumn();

        $source = AnalyticsService::classifySource($referrer, $utm);
        $ua = AnalyticsService::parseUserAgent((string)($_SERVER['HTTP_USER_AGENT'] ?? ''));
        $geo = AnalyticsService::lookupCountry((string)($_SERVER['REMOTE_ADDR'] ?? ''));

        $screenWidth = isset($payload['screen_width']) ? (int)$payload['screen_width'] : null;
        $screenHeight = isset($payload['screen_height']) ? (int)$payload['screen_height'] : null;

        $sessionKey = bin2hex(random_bytes(16));
        $secure = (!empty($_SERVER['HTTPS']) && $_SERVER['HTTPS'] !== 'off');
        setcookie('tdm_sid', $sessionKey, [
            'expires' => 0,
            'path' => '/',
            'secure' => $secure,
            'httponly' => true,
            'samesite' => 'Lax',
        ]);
        $_COOKIE['tdm_sid'] = $sessionKey;

        $referrerHost = $referrer !== '' ? (string)parse_url($referrer, PHP_URL_HOST) : null;
        $referrerPath = $referrer !== '' ? AnalyticsService::normalizePath($referrer) : null;

        $this->pdo->prepare(
            'INSERT INTO analytics_sessions (uuid, session_key, visitor_key, user_id, is_new_visitor, started_at, last_seen_at, landing_path, exit_path, referrer_host, referrer_path, source, medium, campaign, campaign_content, campaign_term, device_type, browser, browser_version, os, screen_width, screen_height, language, country_code, country_name)
             VALUES (?,?,?,?,?,NOW(),NOW(),?,?,?,?,?,?,?,?,?,?,?,?,?,?,?,?,?,?)'
        )->execute([
            AnalyticsService::uuid(),
            $sessionKey,
            $visitorKey,
            $userId,
            ($isNewVisitor || !$hasPriorSession) ? 1 : 0,
            $path,
            $path,
            $referrerHost ? substr($referrerHost, 0, 255) : null,
            $referrerPath,
            $source['source'],
            $source['medium'],
            $source['campaign'],
            $source['campaign_content'],
            $source['campaign_term'],
            $ua['device_type'],
            $ua['browser'],
            $ua['browser_version'],
            $ua['os'],
            $screenWidth,
            $screenHeight,
            substr((string)($_SERVER['HTTP_ACCEPT_LANGUAGE'] ?? ''), 0, 20) ?: null,
            $geo['country_code'],
            $geo['country_name'],
        ]);

        return [
            'session_id' => (int)$this->pdo->lastInsertId(),
            'visitor_key' => $visitorKey,
            'user_id' => $userId,
            'is_new' => true,
        ];
    }

    public function handleEvents(array $events, ?int $sessionId = null, ?string $visitorKey = null): int
    {
        if (empty($events)) {
            return 0;
        }

        $userId = null;
        try {
            $authUser = \core\Auth::user();
            $userId = $authUser ? (int)$authUser->id : null;
        } catch (\Throwable $e) {
            $userId = null;
        }

        if ($sessionId === null) {
            $sessionCookie = $_COOKIE['tdm_sid'] ?? null;
            if (is_string($sessionCookie) && preg_match('/^[a-f0-9]{32}$/', $sessionCookie)) {
                $stmt = $this->pdo->prepare('SELECT id, visitor_key FROM analytics_sessions WHERE session_key = ? LIMIT 1');
                $stmt->execute([$sessionCookie]);
                $row = $stmt->fetch(PDO::FETCH_ASSOC);
                if ($row) {
                    $sessionId = (int)$row['id'];
                    $visitorKey = $visitorKey ?: $row['visitor_key'];
                }
            }
        }

        $visitorKey = $visitorKey ?: AnalyticsService::visitorKey() ?: '';
        $sessionId = $sessionId ?? 0;

        $insert = $this->pdo->prepare(
            'INSERT IGNORE INTO analytics_events (uuid, event_id, session_id, visitor_key, user_id, event_name, event_category, page_path, page_title, target_url, value, position_value, params, received_at)
             VALUES (?,?,?,?,?,?,?,?,?,?,?,?,?,NOW())'
        );

        $conversionEvents = $this->conversionEventNames();
        $inserted = 0;

        foreach (array_slice($events, 0, 50) as $event) {
            $name = trim((string)($event['name'] ?? ''));
            if ($name === '' || !preg_match('/^[a-z0-9_]{1,80}$/', $name)) {
                continue;
            }

            $eventId = trim((string)($event['id'] ?? ''));
            if ($eventId === '' || !preg_match('/^[a-zA-Z0-9_\-]{8,64}$/', $eventId)) {
                $eventId = bin2hex(random_bytes(12));
            }

            $params = $event['params'] ?? null;
            if (is_array($params)) {
                $params = $this->sanitizeParams($params);
                $params = $params === [] ? null : json_encode($params, JSON_UNESCAPED_UNICODE | JSON_UNESCAPED_SLASHES);
            } else {
                $params = null;
            }

            $insert->execute([
                AnalyticsService::uuid(),
                $eventId,
                $sessionId,
                $visitorKey,
                $userId,
                $name,
                AnalyticsService::clip($event['category'] ?? null, 60),
                AnalyticsService::clip($event['path'] ?? null, 500),
                AnalyticsService::clip($event['title'] ?? null, 255),
                AnalyticsService::clip($event['target'] ?? null, 500),
                isset($event['value']) && is_numeric($event['value']) ? round((float)$event['value'], 2) : null,
                isset($event['position']) && is_numeric($event['position']) ? (int)$event['position'] : null,
                $params,
            ]);

            if ($insert->rowCount() < 1) {
                continue;
            }

            $inserted++;

            if (in_array($name, $conversionEvents, true)) {
                $this->recordConversion($name, $sessionId, $visitorKey, $userId, $event);
            }
        }

        if ($inserted > 0 && $sessionId > 0) {
            $this->pdo->prepare('UPDATE analytics_sessions SET event_count = event_count + ?, last_seen_at = NOW() WHERE id = ?')
                ->execute([$inserted, $sessionId]);
        }

        return $inserted;
    }

    private function sanitizeParams(array $params): array
    {
        $sensitive = ['password', 'passwd', 'pwd', 'token', 'csrf', '_token', 'secret', 'card', 'cvv', 'cvc', 'pan', 'authorization', 'api_key', 'apikey', 'session', 'cookie'];
        $clean = [];

        foreach (array_slice($params, 0, 20, true) as $key => $value) {
            $k = strtolower((string)$key);
            if (!preg_match('/^[a-z0-9_\-]{1,40}$/i', $k)) {
                continue;
            }
            if (in_array($k, $sensitive, true) || preg_match('/pass|token|secret|card|cvv|cvc|ssn|auth/i', $k)) {
                continue;
            }
            if (is_scalar($value) || $value === null) {
                $clean[$k] = substr((string)$value, 0, 200);
            }
        }

        return $clean;
    }

    private function conversionEventNames(): array
    {
        static $names = null;
        if ($names !== null) {
            return $names;
        }
        try {
            $names = $this->pdo->query('SELECT event_name FROM analytics_conversion_definitions WHERE is_active = 1')
                ->fetchAll(PDO::FETCH_COLUMN) ?: [];
        } catch (\Throwable $e) {
            $names = [];
        }
        return $names;
    }

    private function recordConversion(string $eventName, int $sessionId, string $visitorKey, ?int $userId, array $event): void
    {
        $session = null;
        if ($sessionId > 0) {
            $stmt = $this->pdo->prepare('SELECT source, medium, campaign, landing_path, device_type FROM analytics_sessions WHERE id = ? LIMIT 1');
            $stmt->execute([$sessionId]);
            $session = $stmt->fetch(PDO::FETCH_ASSOC) ?: null;
        }

        $value = isset($event['value']) && is_numeric($event['value']) ? round((float)$event['value'], 2) : null;

        $this->pdo->prepare(
            'INSERT INTO analytics_conversions (uuid, conversion_key, event_name, session_id, visitor_key, user_id, source, medium, campaign, landing_path, device_type, value, converted_at)
             VALUES (?,?,?,?,?,?,?,?,?,?,?,?,NOW())'
        )->execute([
            AnalyticsService::uuid(),
            $eventName . ':' . $sessionId . ':' . substr(hash('sha256', $visitorKey . '|' . gmdate('Y-m-d')), 0, 24),
            $eventName,
            $sessionId,
            $visitorKey,
            $userId,
            $session['source'] ?? null,
            $session['medium'] ?? null,
            $session['campaign'] ?? null,
            $session['landing_path'] ?? null,
            $session['device_type'] ?? null,
            $value,
        ]);
    }

    public function handleEngagement(array $payload): void
    {
        $sessionKey = $_COOKIE['tdm_sid'] ?? null;
        if (!is_string($sessionKey) || !preg_match('/^[a-f0-9]{32}$/', $sessionKey)) {
            return;
        }

        $stmt = $this->pdo->prepare('SELECT id FROM analytics_sessions WHERE session_key = ? LIMIT 1');
        $stmt->execute([$sessionKey]);
        $sessionId = (int)$stmt->fetchColumn();
        if ($sessionId <= 0) {
            return;
        }

        $seconds = max(0, min(86400, (int)($payload['seconds'] ?? 0)));
        $scroll = max(0, min(100, (int)($payload['scroll'] ?? 0)));
        $path = AnalyticsService::normalizePath($payload['path'] ?? '/');

        $this->pdo->prepare(
            'UPDATE analytics_pageviews SET engagement_seconds = GREATEST(engagement_seconds, ?), scroll_depth = GREATEST(scroll_depth, ?)
             WHERE id = (SELECT id FROM (SELECT id FROM analytics_pageviews WHERE session_id = ? AND path = ? ORDER BY id DESC LIMIT 1) AS t)'
        )->execute([$seconds, $scroll, $sessionId, $path]);

        $this->pdo->prepare('UPDATE analytics_sessions SET last_seen_at = NOW() WHERE id = ?')->execute([$sessionId]);

        $this->finalizeSession($sessionId);
    }

    public function finalizeSession(int $sessionId): void
    {
        $stmt = $this->pdo->prepare('SELECT started_at, last_seen_at, page_view_count, event_count FROM analytics_sessions WHERE id = ? LIMIT 1');
        $stmt->execute([$sessionId]);
        $row = $stmt->fetch(PDO::FETCH_ASSOC);
        if (!$row) {
            return;
        }

        $duration = max(0, strtotime($row['last_seen_at']) - strtotime($row['started_at']));
        $pageviews = (int)$row['page_view_count'];
        $events = (int)$row['event_count'];

        $engaged = ($duration >= 10 || $pageviews >= 2 || $events >= 1) ? 1 : 0;
        $bounce = ($pageviews <= 1 && $events === 0 && $duration < 10) ? 1 : 0;

        $this->pdo->prepare(
            'UPDATE analytics_sessions SET duration_seconds = ?, is_engaged = ?, is_bounce = ?, ended_at = last_seen_at WHERE id = ?'
        )->execute([$duration, $engaged, $bounce, $sessionId]);
    }
}
