<?php

namespace app\controllers;

use app\services\AnalyticsService;
use core\Application;
use core\Controller;
use core\Request;
use PDO;

class AnalyticsCollectController extends Controller
{
    public string $layout = 'main';

    private function pdo(): PDO
    {
        return Application::$app->db->pdo;
    }

    private function json(array $payload, int $status = 200): void
    {
        http_response_code($status);
        header('Content-Type: application/json; charset=utf-8');
        header('X-Robots-Tag: noindex, nofollow');
        echo json_encode($payload, JSON_UNESCAPED_UNICODE | JSON_UNESCAPED_SLASHES);
        exit;
    }

    private function rateLimited(string $bucket, int $max, int $windowSeconds): bool
    {
        $dir = Application::$ROOT_DIR . '/storage/cache';
        if (!is_dir($dir)) {
            @mkdir($dir, 0775, true);
        }
        $ip = $_SERVER['REMOTE_ADDR'] ?? 'unknown';
        $file = $dir . '/an-' . $bucket . '-' . md5($ip) . '.json';
        $now = time();
        $data = is_file($file) ? json_decode((string)@file_get_contents($file), true) : null;
        if (!is_array($data) || ($now - (int)($data['start'] ?? 0)) >= $windowSeconds) {
            $data = ['start' => $now, 'count' => 0];
        }
        $data['count'] = (int)$data['count'] + 1;
        @file_put_contents($file, json_encode($data), LOCK_EX);
        return $data['count'] > $max;
    }

    private function readJsonBody(): array
    {
        $raw = (string)file_get_contents('php://input');
        if ($raw === '' || strlen($raw) > 64000) {
            return [];
        }
        $decoded = json_decode($raw, true);
        return is_array($decoded) ? $decoded : [];
    }

    public function collect(Request $request): void
    {
        if (!AnalyticsService::shouldTrack()) {
            $this->json(['ok' => false, 'reason' => 'disabled']);
        }

        if (!AnalyticsService::consentGranted()) {
            $this->json(['ok' => false, 'reason' => 'consent']);
        }

        if ($this->rateLimited('collect', 120, 60)) {
            $this->json(['ok' => false, 'reason' => 'rate'], 429);
        }

        $body = $this->readJsonBody();
        $type = (string)($body['type'] ?? 'pageview');
        $collector = new \app\services\AnalyticsCollector();

        try {
            if ($type === 'pageview') {
                $result = $collector->handlePageview([
                    'path' => (string)($body['path'] ?? '/'),
                    'title' => (string)($body['title'] ?? ''),
                    'referrer' => (string)($body['referrer'] ?? ''),
                    'utm_source' => (string)($body['utm_source'] ?? ''),
                    'utm_medium' => (string)($body['utm_medium'] ?? ''),
                    'utm_campaign' => (string)($body['utm_campaign'] ?? ''),
                    'utm_content' => (string)($body['utm_content'] ?? ''),
                    'utm_term' => (string)($body['utm_term'] ?? ''),
                    'screen_width' => (int)($body['screen_width'] ?? 0),
                    'screen_height' => (int)($body['screen_height'] ?? 0),
                ]);
                $this->json(['ok' => true, 'session' => $result['session_id']]);
            }

            if ($type === 'events') {
                $events = $body['events'] ?? [];
                if (!is_array($events)) {
                    $this->json(['ok' => false, 'reason' => 'bad_payload'], 422);
                }
                $count = $collector->handleEvents($events);
                $this->json(['ok' => true, 'accepted' => $count]);
            }

            if ($type === 'engagement') {
                $collector->handleEngagement([
                    'seconds' => (int)($body['seconds'] ?? 0),
                    'scroll' => (int)($body['scroll'] ?? 0),
                    'path' => (string)($body['path'] ?? '/'),
                ]);
                $this->json(['ok' => true]);
            }

            $this->json(['ok' => false, 'reason' => 'unknown_type'], 422);
        } catch (\Throwable $e) {
            \core\Logger::error('Analytics collect failed: ' . $e->getMessage());
            $this->json(['ok' => false, 'reason' => 'error'], 500);
        }
    }
}
