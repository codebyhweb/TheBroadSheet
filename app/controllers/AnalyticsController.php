<?php

namespace app\controllers;

use app\services\AnalyticsReport;
use app\services\AuditService;
use core\Access;
use core\Application;
use core\Controller;
use core\Request;
use PDO;

class AnalyticsController extends Controller
{
    public string $layout = 'admin';

    private function pdo(): PDO
    {
        return Application::$app->db->pdo;
    }

    private function guard(string $permission = 'analytics.view'): void
    {
        Access::requireAdmin();
        Access::require($permission);
    }

    protected function view(string $view, array $params = [])
    {
        $flash = Application::$app->session->get('flash');
        if ($flash) {
            Application::$app->session->remove('flash');
        }
        $params['flash'] = $params['flash'] ?? ($flash ?: null);
        return $this->render($view, $params);
    }

    private function redirect(string $path, string $message = '', string $kind = 'success'): void
    {
        if ($message !== '') {
            Application::$app->session->set('flash', ['message' => $message, 'kind' => $kind]);
        }
        header('Location: ' . $path, true, 303);
        exit;
    }

    public function range(): array
    {
        $preset = (string)($_GET['range'] ?? 'last7');
        $today = strtotime('today');

        switch ($preset) {
            case 'today':
                $from = $to = date('Y-m-d', $today);
                break;
            case 'yesterday':
                $from = $to = date('Y-m-d', strtotime('-1 day', $today));
                break;
            case 'last28':
                $from = date('Y-m-d', strtotime('-27 days', $today));
                $to = date('Y-m-d', $today);
                break;
            case 'last30':
                $from = date('Y-m-d', strtotime('-29 days', $today));
                $to = date('Y-m-d', $today);
                break;
            case 'last90':
                $from = date('Y-m-d', strtotime('-89 days', $today));
                $to = date('Y-m-d', $today);
                break;
            case 'this_month':
                $from = date('Y-m-01', $today);
                $to = date('Y-m-d', $today);
                break;
            case 'prev_month':
                $from = date('Y-m-01', strtotime('first day of last month', $today));
                $to = date('Y-m-t', strtotime('last day of last month', $today));
                break;
            case 'custom':
                $from = (string)($_GET['from'] ?? date('Y-m-d', strtotime('-6 days', $today)));
                $to = (string)($_GET['to'] ?? date('Y-m-d', $today));
                break;
            case 'last7':
            default:
                $preset = 'last7';
                $from = date('Y-m-d', strtotime('-6 days', $today));
                $to = date('Y-m-d', $today);
                break;
        }

        if (!preg_match('/^\d{4}-\d{2}-\d{2}$/', $from)) {
            $from = date('Y-m-d', strtotime('-6 days', $today));
        }
        if (!preg_match('/^\d{4}-\d{2}-\d{2}$/', $to)) {
            $to = date('Y-m-d', $today);
        }
        if (strtotime($from) > strtotime($to)) {
            [$from, $to] = [$to, $from];
        }

        $maxDays = 400;
        if ((strtotime($to) - strtotime($from)) / 86400 > $maxDays) {
            $from = date('Y-m-d', strtotime('-' . $maxDays . ' days', strtotime($to)));
        }

        $span = max(1, (int)round((strtotime($to) - strtotime($from)) / 86400) + 1);
        $prevTo = date('Y-m-d', strtotime('-1 day', strtotime($from)));
        $prevFrom = date('Y-m-d', strtotime('-' . ($span - 1) . ' days', strtotime($prevTo)));

        return [
            'preset' => $preset,
            'from' => $from,
            'to' => $to,
            'prev_from' => $prevFrom,
            'prev_to' => $prevTo,
            'days' => $span,
        ];
    }

    private function report(): AnalyticsReport
    {
        $r = $this->range();
        return new AnalyticsReport($r['from'], $r['to']);
    }

    private function baseParams(string $title): array
    {
        $r = $this->range();
        return [
            'adminTitle' => $title,
            'range' => $r,
            'rangeQuery' => http_build_query(['range' => $r['preset'], 'from' => $r['from'], 'to' => $r['to']]),
        ];
    }

    public function index()
    {
        $this->guard();
        $r = $this->range();
        $report = new AnalyticsReport($r['from'], $r['to']);
        $prev = new AnalyticsReport($r['prev_from'], $r['prev_to']);

        $totals = $report->totals();
        $prevTotals = $prev->totals();

        $change = static function ($now, $before): ?float {
            if ($before == 0) {
                return $now > 0 ? 100.0 : null;
            }
            return round((($now - $before) / $before) * 100, 1);
        };

        $kpis = [
            ['key' => 'visitors', 'label' => 'Visitors', 'value' => $totals['visitors'], 'prev' => $prevTotals['visitors'], 'delta' => $change($totals['visitors'], $prevTotals['visitors'])],
            ['key' => 'sessions', 'label' => 'Sessions', 'value' => $totals['sessions'], 'prev' => $prevTotals['sessions'], 'delta' => $change($totals['sessions'], $prevTotals['sessions'])],
            ['key' => 'pageviews', 'label' => 'Page views', 'value' => $totals['pageviews'], 'prev' => $prevTotals['pageviews'], 'delta' => $change($totals['pageviews'], $prevTotals['pageviews'])],
            ['key' => 'avg_session_seconds', 'label' => 'Avg. session', 'value' => $totals['avg_session_seconds'], 'prev' => $prevTotals['avg_session_seconds'], 'delta' => $change($totals['avg_session_seconds'], $prevTotals['avg_session_seconds']), 'duration' => true],
            ['key' => 'engagement_rate', 'label' => 'Engagement rate', 'value' => $totals['engagement_rate'], 'prev' => $prevTotals['engagement_rate'], 'delta' => $change($totals['engagement_rate'], $prevTotals['engagement_rate']), 'percent' => true],
            ['key' => 'bounce_rate', 'label' => 'Bounce rate', 'value' => $totals['bounce_rate'], 'prev' => $prevTotals['bounce_rate'], 'delta' => $change($totals['bounce_rate'], $prevTotals['bounce_rate']), 'percent' => true, 'invert' => true],
            ['key' => 'conversions', 'label' => 'Conversions', 'value' => $totals['conversions'], 'prev' => $prevTotals['conversions'], 'delta' => $change($totals['conversions'], $prevTotals['conversions'])],
            ['key' => 'conversion_rate', 'label' => 'Conversion rate', 'value' => $totals['conversion_rate'], 'prev' => $prevTotals['conversion_rate'], 'delta' => $change($totals['conversion_rate'], $prevTotals['conversion_rate']), 'percent' => true],
        ];

        $params = $this->baseParams('Analytics');
        $params['adminSubtitle'] = 'Traffic, engagement and conversions for The Daily Monitor';
        $params['kpis'] = $kpis;
        $params['series'] = $report->dailySeries($r['from'], $r['to']);
        $params['sources'] = $report->breakdown('source', 8);
        $params['devices'] = $report->breakdown('device_type', 5);
        $params['countries'] = $report->breakdown('country_name', 8);
        $params['topPages'] = $report->topPages(8);
        $params['topEvents'] = $report->eventSummary(8);
        $params['conversions'] = $report->conversionSummary();
        $params['activeNow'] = $report->activeVisitors(5);
        $params['measurementStart'] = $report->measurementStart();
        $params['totals'] = $totals;

        return $this->view('admin/analytics/index', $params);
    }

    public function realtime()
    {
        $this->guard();
        $report = $this->report();
        $params = $this->baseParams('Real-time');
        $params['adminSubtitle'] = 'Visitors active in the last 30 minutes';
        $params['rt'] = $report->realtime();
        $params['hourly'] = $report->hourlyToday();
        return $this->view('admin/analytics/realtime', $params);
    }

    public function realtimeData()
    {
        $this->guard();
        $report = $this->report();
        header('Content-Type: application/json');
        echo json_encode($report->realtime(), JSON_UNESCAPED_UNICODE);
        exit;
    }

    public function acquisition()
    {
        $this->guard();
        $report = $this->report();
        $params = $this->baseParams('Acquisition');
        $params['adminSubtitle'] = 'Where your readers come from';
        $params['sources'] = $report->breakdown('source', 25);
        $params['mediums'] = $report->breakdown('medium', 15);
        $params['campaigns'] = $report->breakdown('campaign', 20);
        $params['landing'] = $report->breakdown('landing_path', 20);
        $params['totals'] = $report->totals();
        return $this->view('admin/analytics/acquisition', $params);
    }

    public function pages()
    {
        $this->guard();
        $report = $this->report();
        $search = trim((string)($_GET['q'] ?? ''));
        $sort = (string)($_GET['sort'] ?? 'views');
        $page = max(1, (int)($_GET['page'] ?? 1));
        $perPage = 25;

        $all = $report->topPages(1000, $search, $sort);
        $total = count($all);
        $totalPages = max(1, (int)ceil($total / $perPage));
        $page = min($page, $totalPages);
        $slice = array_slice($all, ($page - 1) * $perPage, $perPage);

        $params = $this->baseParams('Page Performance');
        $params['adminSubtitle'] = 'How each page performs';
        $params['rows'] = $slice;
        $params['search'] = $search;
        $params['sort'] = $sort;
        $params['page'] = $page;
        $params['perPage'] = $perPage;
        $params['totalPages'] = $totalPages;
        $params['total'] = $total;
        $params['shown'] = count($slice);
        $params['buildUrl'] = function (int $p) use ($search, $sort): string {
            $q = ['range' => $this->range()['preset'], 'page' => $p];
            if ($search !== '') { $q['q'] = $search; }
            if ($sort !== '') { $q['sort'] = $sort; }
            return '/managedm/analytics/pages?' . http_build_query($q);
        };
        return $this->view('admin/analytics/pages', $params);
    }

    public function events()
    {
        $this->guard();
        $report = $this->report();
        $params = $this->baseParams('Events');
        $params['adminSubtitle'] = 'Every interaction captured on the site';
        $params['summary'] = $report->eventSummary(60);
        $params['recent'] = $report->recentEvents(80);
        return $this->view('admin/analytics/events', $params);
    }

    public function conversions()
    {
        $this->guard();
        $report = $this->report();
        $params = $this->baseParams('Conversions');
        $params['adminSubtitle'] = 'Goal completions and their sources';
        $params['summary'] = $report->conversionSummary();
        $params['bySource'] = $report->conversionsBy('source', 12);
        $params['byMedium'] = $report->conversionsBy('medium', 10);
        $params['byDevice'] = $report->conversionsBy('device_type', 6);
        $params['byLanding'] = $report->conversionsBy('landing_path', 12);
        $params['totals'] = $report->totals();
        return $this->view('admin/analytics/conversions', $params);
    }

    public function devices()
    {
        $this->guard();
        $report = $this->report();
        $params = $this->baseParams('Devices');
        $params['adminSubtitle'] = 'Browsers, operating systems and screen sizes';
        $params['devices'] = $report->breakdown('device_type', 10);
        $params['browsers'] = $report->breakdown('browser', 15);
        $params['systems'] = $report->breakdown('os', 12);
        return $this->view('admin/analytics/devices', $params);
    }

    public function geo()
    {
        $this->guard();
        $report = $this->report();
        $params = $this->baseParams('Geography');
        $params['adminSubtitle'] = 'Where readers are located';
        $params['countries'] = $report->breakdown('country_name', 40);
        $params['cities'] = $report->breakdown('city', 25);
        $params['geoEnabled'] = \app\services\AnalyticsService::setting('analytics_geo_enabled', '1') === '1';
        return $this->view('admin/analytics/geo', $params);
    }

    public function settings()
    {
        $this->guard('analytics.configure');
        $pdo = $this->pdo();

        $settings = [];
        foreach ($pdo->query("SELECT setting_key, setting_value FROM site_settings WHERE setting_group = 'analytics'")->fetchAll(PDO::FETCH_ASSOC) as $row) {
            $settings[$row['setting_key']] = $row['setting_value'];
        }

        $conversions = $pdo->query('SELECT * FROM analytics_conversion_definitions ORDER BY id')->fetchAll(PDO::FETCH_ASSOC);

        $stats = [
            'sessions' => (int)$pdo->query('SELECT COUNT(*) FROM analytics_sessions')->fetchColumn(),
            'events' => (int)$pdo->query('SELECT COUNT(*) FROM analytics_events')->fetchColumn(),
            'pageviews' => (int)$pdo->query('SELECT COUNT(*) FROM analytics_pageviews')->fetchColumn(),
            'conversions' => (int)$pdo->query('SELECT COUNT(*) FROM analytics_conversions')->fetchColumn(),
            'oldest' => $pdo->query('SELECT MIN(started_at) FROM analytics_sessions')->fetchColumn(),
        ];

        $params = $this->baseParams('Analytics Settings');
        $params['adminSubtitle'] = 'Tracking configuration and data controls';
        $params['settings'] = $settings;
        $params['conversions'] = $conversions;
        $params['stats'] = $stats;
        return $this->view('admin/analytics/settings', $params);
    }

    public function settingsSave(Request $request)
    {
        $this->guard('analytics.configure');

        if (!csrf_valid()) {
            $this->redirect('/managedm/analytics/settings', 'Your session expired.', 'error');
        }

        $pdo = $this->pdo();
        $update = $pdo->prepare("UPDATE site_settings SET setting_value = ?, updated_at = NOW() WHERE setting_key = ? AND setting_group = 'analytics'");
        $insert = $pdo->prepare("INSERT INTO site_settings (uuid, setting_group, setting_key, setting_value, created_at, updated_at) VALUES (?, 'analytics', ?, ?, NOW(), NOW())");
        $exists = $pdo->prepare("SELECT id FROM site_settings WHERE setting_key = ? AND setting_group = 'analytics' LIMIT 1");

        $keys = [
            'analytics_enabled' => isset($_POST['analytics_enabled']) ? '1' : '0',
            'analytics_exclude_bots' => isset($_POST['analytics_exclude_bots']) ? '1' : '0',
            'analytics_require_consent' => isset($_POST['analytics_require_consent']) ? '1' : '0',
            'analytics_geo_enabled' => isset($_POST['analytics_geo_enabled']) ? '1' : '0',
            'analytics_session_timeout' => (string)max(1, min(240, (int)($_POST['analytics_session_timeout'] ?? 30))),
            'analytics_retention_days' => (string)max(30, min(3650, (int)($_POST['analytics_retention_days'] ?? 400))),
            'analytics_exclude_internal_ips' => trim((string)($_POST['analytics_exclude_internal_ips'] ?? '')),
        ];

        foreach ($keys as $key => $value) {
            $exists->execute([$key]);
            if ($exists->fetchColumn()) {
                $update->execute([$value, $key]);
            } else {
                $insert->execute([bin2hex(random_bytes(16)), $key, $value]);
            }
        }

        AuditService::log('analytics.settings_updated', 'analytics', null, ['keys' => array_keys($keys)]);
        $this->redirect('/managedm/analytics/settings', 'Analytics settings saved.');
    }

    public function conversionSave(Request $request)
    {
        $this->guard('analytics.configure');

        if (!csrf_valid()) {
            $this->redirect('/managedm/analytics/settings', 'Your session expired.', 'error');
        }

        $name = trim((string)($_POST['name'] ?? ''));
        $event = trim((string)($_POST['event_name'] ?? ''));

        if ($name === '' || !preg_match('/^[a-z0-9_]{1,80}$/', $event)) {
            $this->redirect('/managedm/analytics/settings', 'Provide a name and a valid event slug (lowercase, underscores).', 'error');
        }

        $pdo = $this->pdo();
        $pdo->prepare('INSERT INTO analytics_conversion_definitions (uuid, name, event_name, description, counts_as_revenue, is_active) VALUES (?,?,?,?,?,1)')
            ->execute([
                bin2hex(random_bytes(16)),
                mb_substr($name, 0, 120, 'UTF-8'),
                $event,
                mb_substr(trim((string)($_POST['description'] ?? '')), 0, 255, 'UTF-8') ?: null,
                isset($_POST['counts_as_revenue']) ? 1 : 0,
            ]);

        AuditService::log('analytics.conversion_created', 'analytics', null, ['event' => $event]);
        $this->redirect('/managedm/analytics/settings', 'Conversion event added.');
    }

    public function conversionToggle(Request $request, int $id)
    {
        $this->guard('analytics.configure');

        if (!csrf_valid()) {
            $this->redirect('/managedm/analytics/settings', 'Your session expired.', 'error');
        }

        $this->pdo()->prepare('UPDATE analytics_conversion_definitions SET is_active = 1 - is_active WHERE id = ?')->execute([$id]);
        AuditService::log('analytics.conversion_toggled', 'analytics', null, ['id' => $id]);
        $this->redirect('/managedm/analytics/settings', 'Conversion status changed.');
    }

    public function purge()
    {
        $this->guard('analytics.configure');

        if (!csrf_valid()) {
            $this->redirect('/managedm/analytics/settings', 'Your session expired.', 'error');
        }

        $days = max(30, (int)($_POST['days'] ?? 400));
        $pdo = $this->pdo();
        $cutoff = date('Y-m-d H:i:s', strtotime('-' . $days . ' days'));

        $pdo->prepare('DELETE FROM analytics_events WHERE received_at < ?')->execute([$cutoff]);
        $pdo->prepare('DELETE FROM analytics_pageviews WHERE viewed_at < ?')->execute([$cutoff]);
        $pdo->prepare('DELETE FROM analytics_conversions WHERE converted_at < ?')->execute([$cutoff]);
        $pdo->prepare('DELETE FROM analytics_sessions WHERE started_at < ?')->execute([$cutoff]);

        AuditService::log('analytics.purged', 'analytics', null, ['older_than_days' => $days]);
        $this->redirect('/managedm/analytics/settings', 'Data older than ' . $days . ' days has been removed.');
    }

    public function export()
    {
        $this->guard('analytics.export');

        $r = $this->range();
        $report = new AnalyticsReport($r['from'], $r['to']);
        $type = (string)($_GET['type'] ?? 'pages');

        AuditService::log('analytics.exported', 'analytics', null, ['type' => $type, 'from' => $r['from'], 'to' => $r['to']]);

        header('Content-Type: text/csv; charset=utf-8');
        header('Content-Disposition: attachment; filename="analytics-' . $type . '-' . $r['from'] . '-to-' . $r['to'] . '.csv"');
        header('X-Robots-Tag: noindex, nofollow');

        $out = fopen('php://output', 'w');

        if ($type === 'pages') {
            fputcsv($out, ['page', 'views', 'visitors', 'entrances', 'exits', 'avg_seconds', 'bounce_rate'], ',', '"', '');
            foreach ($report->topPages(5000) as $row) {
                fputcsv($out, [$row['path'], $row['views'], $row['visitors'], $row['entrances'], $row['exits'], $row['avg_seconds'], $row['bounce_rate']], ',', '"', '');
            }
        } elseif ($type === 'traffic') {
            fputcsv($out, ['day', 'sessions', 'visitors', 'pageviews'], ',', '"', '');
            foreach ($report->dailySeries($r['from'], $r['to']) as $row) {
                fputcsv($out, [$row['day'], $row['sessions'], $row['visitors'], $row['pageviews']], ',', '"', '');
            }
        } elseif ($type === 'events') {
            fputcsv($out, ['event', 'total', 'visitors'], ',', '"', '');
            foreach ($report->eventSummary(5000) as $row) {
                fputcsv($out, [$row['event_name'], $row['total'], $row['visitors']], ',', '"', '');
            }
        } elseif ($type === 'conversions') {
            fputcsv($out, ['event', 'label', 'total', 'visitors', 'revenue'], ',', '"', '');
            foreach ($report->conversionSummary() as $row) {
                fputcsv($out, [$row['event_name'], (string)($row['label'] ?? ''), $row['total'], $row['visitors'], $row['revenue']], ',', '"', '');
            }
        } elseif ($type === 'acquisition') {
            fputcsv($out, ['source', 'medium', 'sessions', 'visitors', 'pageviews', 'engagement'], ',', '"', '');
            foreach ($report->breakdown('source', 5000) as $row) {
                fputcsv($out, [$row['label'], '', $row['sessions'], $row['visitors'], $row['pageviews'], $row['engaged']], ',', '"', '');
            }
        } elseif ($type === 'devices') {
            fputcsv($out, ['dimension', 'value', 'sessions', 'visitors'], ',', '"', '');
            foreach (['device_type' => $report->breakdown('device_type', 100), 'browser' => $report->breakdown('browser', 100), 'os' => $report->breakdown('os', 100)] as $dim => $rows) {
                foreach ($rows as $row) {
                    fputcsv($out, [$dim, $row['label'], $row['sessions'], $row['visitors']], ',', '"', '');
                }
            }
        } elseif ($type === 'geo') {
            fputcsv($out, ['country', 'sessions', 'visitors'], ',', '"', '');
            foreach ($report->breakdown('country_name', 5000) as $row) {
                fputcsv($out, [$row['label'], $row['sessions'], $row['visitors']], ',', '"', '');
            }
        } else {
            fputcsv($out, ['metric', 'value'], ',', '"', '');
            foreach ($report->totals() as $key => $value) {
                fputcsv($out, [$key, $value], ',', '"', '');
            }
        }

        fclose($out);
        exit;
    }
}
