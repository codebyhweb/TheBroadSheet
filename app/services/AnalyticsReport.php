<?php

namespace app\services;

use core\Application;
use PDO;

class AnalyticsReport
{
    private PDO $pdo;

    public array $from;
    public array $to;

    public function __construct(string $fromDate, string $toDate)
    {
        $this->pdo = Application::$app->db->pdo;
        $this->from = [$fromDate . ' 00:00:00', $toDate . ' 23:59:59'];
    }

    public function setRange(string $from, string $to): void
    {
        $this->from = [$from . ' 00:00:00', $to . ' 23:59:59'];
    }

    private function rows(string $sql, array $params = []): array
    {
        $stmt = $this->pdo->prepare($sql);
        $stmt->execute($params);
        return $stmt->fetchAll(PDO::FETCH_ASSOC);
    }

    private function one(string $sql, array $params = []): array
    {
        $rows = $this->rows($sql, $params);
        return $rows[0] ?? [];
    }

    public function totals(): array
    {
        $s = $this->one(
            'SELECT COUNT(*) AS sessions,
                    COUNT(DISTINCT visitor_key) AS visitors,
                    SUM(is_new_visitor) AS new_visitors,
                    SUM(is_engaged) AS engaged_sessions,
                    SUM(is_bounce) AS bounces,
                    COALESCE(SUM(duration_seconds),0) AS duration_total,
                    COALESCE(SUM(page_view_count),0) AS pageviews,
                    COALESCE(SUM(event_count),0) AS events
             FROM analytics_sessions
             WHERE started_at BETWEEN ? AND ?',
            $this->from
        );

        $sessions = (int)($s['sessions'] ?? 0);
        $visitors = (int)($s['visitors'] ?? 0);
        $pageviews = (int)($s['pageviews'] ?? 0);
        $engaged = (int)($s['engaged_sessions'] ?? 0);
        $bounces = (int)($s['bounces'] ?? 0);
        $duration = (int)($s['duration_total'] ?? 0);
        $events = (int)($s['events'] ?? 0);

        $conv = $this->one('SELECT COUNT(*) AS c, COALESCE(SUM(value),0) AS rev FROM analytics_conversions WHERE converted_at BETWEEN ? AND ?', $this->from);

        return [
            'sessions' => $sessions,
            'visitors' => $visitors,
            'new_visitors' => (int)($s['new_visitors'] ?? 0),
            'returning_visitors' => max(0, $visitors - (int)($s['new_visitors'] ?? 0)),
            'engaged_sessions' => $engaged,
            'bounces' => $bounces,
            'pageviews' => $pageviews,
            'events' => $events,
            'avg_session_seconds' => $sessions > 0 ? (int)round($duration / $sessions) : 0,
            'views_per_session' => $sessions > 0 ? round($pageviews / $sessions, 2) : 0,
            'pages_per_visitor' => $visitors > 0 ? round($pageviews / $visitors, 2) : 0,
            'events_per_session' => $sessions > 0 ? round($events / $sessions, 2) : 0,
            'engagement_rate' => $sessions > 0 ? round(($engaged / $sessions) * 100, 1) : 0.0,
            'bounce_rate' => $sessions > 0 ? round(($bounces / $sessions) * 100, 1) : 0.0,
            'conversions' => (int)($conv['c'] ?? 0),
            'revenue' => round((float)($conv['rev'] ?? 0), 2),
            'conversion_rate' => $sessions > 0 ? round(((int)($conv['c'] ?? 0) / $sessions) * 100, 2) : 0.0,
        ];
    }

    public function activeVisitors(int $minutes = 5): int
    {
        $row = $this->one(
            'SELECT COUNT(DISTINCT visitor_key) AS c FROM analytics_sessions WHERE last_seen_at >= DATE_SUB(NOW(), INTERVAL ? MINUTE)',
            [$minutes]
        );
        return (int)($row['c'] ?? 0);
    }

    public function dailySeries(string $from, string $to): array
    {
        $rows = $this->rows(
            "SELECT DATE(started_at) AS day,
                    COUNT(*) AS sessions,
                    COUNT(DISTINCT visitor_key) AS visitors,
                    COALESCE(SUM(page_view_count),0) AS pageviews
             FROM analytics_sessions
             WHERE DATE(started_at) BETWEEN ? AND ?
             GROUP BY DATE(started_at)
             ORDER BY day",
            [$from, $to]
        );

        $byDay = [];
        foreach ($rows as $r) {
            $byDay[$r['day']] = $r;
        }

        $out = [];
        $cursor = strtotime($from);
        $end = strtotime($to);
        while ($cursor <= $end) {
            $key = date('Y-m-d', $cursor);
            $out[] = [
                'day' => $key,
                'label' => date('j M', $cursor),
                'sessions' => (int)($byDay[$key]['sessions'] ?? 0),
                'visitors' => (int)($byDay[$key]['visitors'] ?? 0),
                'pageviews' => (int)($byDay[$key]['pageviews'] ?? 0),
            ];
            $cursor = strtotime('+1 day', $cursor);
        }

        return $out;
    }

    public function breakdown(string $column, int $limit = 10, ?string $where = null): array
    {
        $allowed = ['source', 'medium', 'device_type', 'browser', 'os', 'country_name', 'country_code', 'landing_path', 'city', 'region', 'campaign'];
        if (!in_array($column, $allowed, true)) {
            return [];
        }

        $sql = "SELECT COALESCE(NULLIF($column, ''), '(not set)') AS label,
                       COUNT(*) AS sessions,
                       COUNT(DISTINCT visitor_key) AS visitors,
                       COALESCE(SUM(page_view_count),0) AS pageviews,
                       SUM(is_engaged) AS engaged
                FROM analytics_sessions
                WHERE started_at BETWEEN ? AND ?";

        $params = $this->from;
        if ($where !== null) {
            $sql .= ' AND ' . $where;
        }
        $sql .= " GROUP BY label ORDER BY sessions DESC LIMIT " . max(1, $limit);

        $rows = $this->rows($sql, $params);
        $total = 0;
        foreach ($rows as $r) {
            $total += (int)$r['sessions'];
        }

        return array_map(static function (array $r) use ($total): array {
            $sessions = (int)$r['sessions'];
            return [
                'label' => $r['label'],
                'sessions' => $sessions,
                'visitors' => (int)$r['visitors'],
                'pageviews' => (int)$r['pageviews'],
                'engaged' => (int)$r['engaged'],
                'share' => $total > 0 ? round(($sessions / $total) * 100, 1) : 0.0,
            ];
        }, $rows);
    }

    public function topPages(int $limit = 15, string $search = '', string $sort = 'views'): array
    {
        $sortMap = [
            'views' => 'views DESC',
            'visitors' => 'visitors DESC',
            'entrances' => 'entrances DESC',
            'bounce' => 'bounce_rate DESC',
            'time' => 'avg_seconds DESC',
        ];
        $order = $sortMap[$sort] ?? 'views DESC';

        $sql = "SELECT path,
                       COUNT(*) AS views,
                       COUNT(DISTINCT visitor_key) AS visitors,
                       SUM(is_landing) AS entrances,
                       SUM(is_exit) AS exits,
                       ROUND(AVG(NULLIF(engagement_seconds,0)),0) AS avg_seconds,
                       ROUND(AVG(NULLIF(scroll_depth,0)),0) AS avg_scroll
                FROM analytics_pageviews
                WHERE viewed_at BETWEEN ? AND ?";
        $params = $this->from;

        if ($search !== '') {
            $sql .= ' AND path LIKE ?';
            $params[] = '%' . $search . '%';
        }

        $sql .= " GROUP BY path ORDER BY $order LIMIT " . max(1, $limit);

        $rows = $this->rows($sql, $params);

        return array_map(static function (array $r): array {
            $views = (int)$r['views'];
            $exits = (int)$r['exits'];
            return [
                'path' => $r['path'],
                'views' => $views,
                'visitors' => (int)$r['visitors'],
                'entrances' => (int)$r['entrances'],
                'exits' => $exits,
                'avg_seconds' => (int)$r['avg_seconds'],
                'avg_scroll' => (int)$r['avg_scroll'],
                'bounce_rate' => $views > 0 ? round(($exits / $views) * 100, 1) : 0.0,
            ];
        }, $rows);
    }

    public function pageCount(string $search = ''): int
    {
        $sql = 'SELECT COUNT(DISTINCT path) FROM analytics_pageviews WHERE viewed_at BETWEEN ? AND ?';
        $params = $this->from;
        if ($search !== '') {
            $sql .= ' AND path LIKE ?';
            $params[] = '%' . $search . '%';
        }
        $stmt = $this->pdo->prepare($sql);
        $stmt->execute($params);
        return (int)$stmt->fetchColumn();
    }

    public function eventSummary(int $limit = 50): array
    {
        return $this->rows(
            'SELECT event_name, COUNT(*) AS total, COUNT(DISTINCT visitor_key) AS visitors
             FROM analytics_events
             WHERE received_at BETWEEN ? AND ?
             GROUP BY event_name ORDER BY total DESC LIMIT ' . max(1, $limit),
            $this->from
        );
    }

    public function recentEvents(int $limit = 50): array
    {
        return $this->rows(
            'SELECT event_name, event_category, page_path, target_url, params, received_at
             FROM analytics_events
             WHERE received_at BETWEEN ? AND ?
             ORDER BY id DESC LIMIT ' . max(1, $limit),
            $this->from
        );
    }

    public function eventSeries(): array
    {
        return $this->rows(
            "SELECT DATE(received_at) AS day, event_name, COUNT(*) AS total
             FROM analytics_events
             WHERE received_at BETWEEN ? AND ?
             GROUP BY DATE(received_at), event_name
             ORDER BY day",
            $this->from
        );
    }

    public function conversionSummary(): array
    {
        return $this->rows(
            'SELECT c.event_name,
                    d.name AS label,
                    COUNT(*) AS total,
                    COUNT(DISTINCT c.visitor_key) AS visitors,
                    COALESCE(SUM(c.value),0) AS revenue
             FROM analytics_conversions c
             LEFT JOIN analytics_conversion_definitions d ON d.event_name = c.event_name
             WHERE c.converted_at BETWEEN ? AND ?
             GROUP BY c.event_name, d.name ORDER BY total DESC',
            $this->from
        );
    }

    public function conversionsBy(string $column, int $limit = 10): array
    {
        $allowed = ['source', 'medium', 'campaign', 'landing_path', 'device_type'];
        if (!in_array($column, $allowed, true)) {
            return [];
        }
        return $this->rows(
            "SELECT COALESCE(NULLIF($column,''), '(not set)') AS label, COUNT(*) AS total, COALESCE(SUM(value),0) AS revenue
             FROM analytics_conversions
             WHERE converted_at BETWEEN ? AND ?
             GROUP BY label ORDER BY total DESC LIMIT " . max(1, $limit),
            $this->from
        );
    }

    public function realtime(): array
    {
        $active = $this->activeVisitors(5);

        $pages = $this->rows(
            "SELECT p.path, COUNT(*) AS views
             FROM analytics_pageviews p
             JOIN analytics_sessions s ON s.id = p.session_id
             WHERE s.last_seen_at >= DATE_SUB(NOW(), INTERVAL 30 MINUTE)
             GROUP BY p.path ORDER BY views DESC LIMIT 10"
        );

        $sources = $this->rows(
            "SELECT COALESCE(NULLIF(source,''),'(direct)') AS label, COUNT(*) AS total
             FROM analytics_sessions
             WHERE last_seen_at >= DATE_SUB(NOW(), INTERVAL 30 MINUTE)
             GROUP BY label ORDER BY total DESC LIMIT 8"
        );

        $devices = $this->rows(
            "SELECT device_type AS label, COUNT(*) AS total
             FROM analytics_sessions
             WHERE last_seen_at >= DATE_SUB(NOW(), INTERVAL 30 MINUTE)
             GROUP BY device_type ORDER BY total DESC"
        );

        $events = $this->rows(
            'SELECT event_name, page_path, received_at FROM analytics_events ORDER BY id DESC LIMIT 15'
        );

        $eventCount = (int)$this->rows(
            'SELECT COUNT(*) AS c FROM analytics_events WHERE received_at >= DATE_SUB(NOW(), INTERVAL 30 MINUTE)'
        )[0]['c'];

        $recent = $this->rows(
            "SELECT path, title, viewed_at FROM analytics_pageviews ORDER BY id DESC LIMIT 15"
        );

        $countries = $this->rows(
            "SELECT COALESCE(NULLIF(country_name,''),'Unknown') AS label, COUNT(*) AS total
             FROM analytics_sessions
             WHERE last_seen_at >= DATE_SUB(NOW(), INTERVAL 30 MINUTE)
             GROUP BY label ORDER BY total DESC LIMIT 6"
        );

        return [
            'active' => $active,
            'active30' => $this->activeVisitors(30),
            'pages' => $pages,
            'sources' => $sources,
            'devices' => $devices,
            'events' => $events,
            'eventCount' => $eventCount,
            'recent' => $recent,
            'countries' => $countries,
        ];
    }

    public function measurementStart(): ?string
    {
        $stmt = $this->pdo->query('SELECT MIN(started_at) FROM analytics_sessions');
        $value = $stmt->fetchColumn();
        return $value ?: null;
    }

    public function hourlyToday(): array
    {
        $rows = $this->rows(
            "SELECT HOUR(started_at) AS hr, COUNT(*) AS sessions
             FROM analytics_sessions
             WHERE DATE(started_at) = CURDATE()
             GROUP BY HOUR(started_at) ORDER BY hr"
        );
        $map = [];
        foreach ($rows as $r) {
            $map[(int)$r['hr']] = (int)$r['sessions'];
        }
        $out = [];
        for ($h = 0; $h < 24; $h++) {
            $out[] = ['hour' => sprintf('%02d:00', $h), 'sessions' => $map[$h] ?? 0];
        }
        return $out;
    }
}
