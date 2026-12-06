<?php

namespace app\controllers;

use app\services\AuditService;
use core\Access;
use core\Application;
use core\Controller;
use core\Request;
use PDO;

class AdminSettingsController extends Controller
{
    public string $layout = 'admin';

    private const GROUPS = [
        'general' => ['label' => 'General', 'description' => 'Site name, tagline and default metadata.'],
        'contact' => ['label' => 'Contact', 'description' => 'Public addresses shown across the site.'],
        'branding' => ['label' => 'Branding', 'description' => 'Brand colour tokens and social profiles.'],
        'editorial' => ['label' => 'Editorial', 'description' => 'Newsroom-wide publishing switches.'],
        'advertising' => ['label' => 'Advertising', 'description' => 'Ad units, disclosure label and partner destinations.'],
    ];

    private const FIELDS = [
        'general' => [
            'site_name' => ['label' => 'Site Name', 'type' => 'text'],
            'site_tagline' => ['label' => 'Tagline', 'type' => 'text'],
            'site_url' => ['label' => 'Canonical Site URL', 'type' => 'url'],
            'site_description' => ['label' => 'Site Description', 'type' => 'textarea'],
        ],
        'contact' => [
            'contact_email' => ['label' => 'General Enquiries', 'type' => 'email'],
            'news_tips_email' => ['label' => 'News Tips', 'type' => 'email'],
            'ads_email' => ['label' => 'Advertising', 'type' => 'email'],
        ],
        'branding' => [
            'brand_primary_color' => ['label' => 'Primary Navy', 'type' => 'color'],
            'brand_gold_color' => ['label' => 'Accent Gold', 'type' => 'color'],
            'brand_breaking_color' => ['label' => 'Breaking Red', 'type' => 'color'],
            'social_facebook' => ['label' => 'Facebook URL', 'type' => 'url'],
            'social_x' => ['label' => 'X (Twitter) URL', 'type' => 'url'],
            'social_instagram' => ['label' => 'Instagram URL', 'type' => 'url'],
            'social_youtube' => ['label' => 'YouTube URL', 'type' => 'url'],
        ],
        'editorial' => [
            'breaking_news_active' => ['label' => 'Show breaking news ticker', 'type' => 'toggle'],
            'enable_newsletter' => ['label' => 'Show newsletter signup', 'type' => 'toggle'],
        ],
        'advertising' => [
            'ads_enabled' => ['label' => 'Ads enabled site-wide', 'type' => 'toggle'],
            'ads_label_text' => ['label' => 'Disclosure label', 'type' => 'text'],
            'ad_slot_leaderboard' => ['label' => 'Leaderboard units (728×90)', 'type' => 'toggle'],
            'ad_slot_billboard' => ['label' => 'Billboard units (970×250)', 'type' => 'toggle'],
            'ad_slot_mpu' => ['label' => 'MPU units (300×250)', 'type' => 'toggle'],
            'ad_slot_in-article' => ['label' => 'In-article units (336×250)', 'type' => 'toggle'],
            'ad_slot_half-page' => ['label' => 'Half-page units (300×600)', 'type' => 'toggle'],
            'ad_sponsor_url' => ['label' => 'Sponsor link', 'type' => 'url'],
            'ad_sponsor_phone' => ['label' => 'Sponsor phone number', 'type' => 'text'],
            'ad_type_leaderboard' => ['label' => 'Leaderboard creative type', 'type' => 'select', 'options' => ['image' => 'Image + link', 'code' => 'Code (AdSense style)']],
            'ad_type_billboard' => ['label' => 'Billboard creative type', 'type' => 'select', 'options' => ['image' => 'Image + link', 'code' => 'Code (AdSense style)']],
            'ad_type_mpu' => ['label' => 'MPU creative type', 'type' => 'select', 'options' => ['image' => 'Image + link', 'code' => 'Code (AdSense style)']],
            'ad_type_in-article' => ['label' => 'In-article creative type', 'type' => 'select', 'options' => ['image' => 'Image + link', 'code' => 'Code (AdSense style)']],
            'ad_type_half-page' => ['label' => 'Half-page creative type', 'type' => 'select', 'options' => ['image' => 'Image + link', 'code' => 'Code (AdSense style)']],
            'ad_code_leaderboard' => ['label' => 'Leaderboard ad code (script/HTML)', 'type' => 'code'],
            'ad_code_billboard' => ['label' => 'Billboard ad code (script/HTML)', 'type' => 'code'],
            'ad_code_mpu' => ['label' => 'MPU ad code (script/HTML)', 'type' => 'code'],
            'ad_code_in-article' => ['label' => 'In-article ad code (script/HTML)', 'type' => 'code'],
            'ad_code_half-page' => ['label' => 'Half-page ad code (script/HTML)', 'type' => 'code'],
        ],
    ];

    private function pdo(): PDO
    {
        return Application::$app->db->pdo;
    }

    private function guard(): void
    {
        Access::requireAdmin();
        Access::require('settings.manage');
    }

    private function redirect(string $path, string $message = '', string $kind = 'success'): void
    {
        if ($message !== '') {
            Application::$app->session->set('flash', ['message' => $message, 'kind' => $kind]);
        }
        header('Location: ' . $path, true, 303);
        exit;
    }

    public function index(Request $request)
    {
        $this->guard();

        $flash = Application::$app->session->get('flash');
        if ($flash) {
            Application::$app->session->remove('flash');
        }

        $stored = [];
        foreach ($this->pdo()->query('SELECT setting_key, setting_value FROM site_settings')->fetchAll(PDO::FETCH_ASSOC) as $row) {
            $stored[$row['setting_key']] = (string)$row['setting_value'];
        }

        $activeGroup = trim((string)($_GET['group'] ?? 'general'));
        if (!isset(self::GROUPS[$activeGroup])) {
            $activeGroup = 'general';
        }

        return $this->render('admin/settings/index', [
            'adminTitle' => 'Settings',
            'groups' => self::GROUPS,
            'fields' => self::FIELDS,
            'values' => $stored,
            'activeGroup' => $activeGroup,
            'flash' => $flash ?: null,
        ]);
    }

    public function save(Request $request)
    {
        $this->guard();

        $group = trim((string)($_POST['group'] ?? ''));
        if (!isset(self::FIELDS[$group])) {
            $this->redirect('/managedm/settings', 'Unknown settings group.', 'error');
        }

        if (!csrf_valid()) {
            $this->redirect('/managedm/settings?group=' . $group, 'Your session expired. Please try again.', 'error');
        }

        $pdo = $this->pdo();
        $saved = [];

        foreach (self::FIELDS[$group] as $key => $meta) {
            $type = $meta['type'];

            if ($type === 'toggle') {
                $value = isset($_POST[$key]) ? '1' : '0';
            } elseif ($type === 'color') {
                $value = trim((string)($_POST[$key] ?? ''));
                if ($value !== '' && !preg_match('/^#[0-9a-fA-F]{6}$/', $value)) {
                    continue;
                }
            } elseif ($type === 'select') {
                $value = trim((string)($_POST[$key] ?? ''));
                if (!isset($meta['options'][$value])) {
                    continue;
                }
            } elseif ($type === 'code') {
                $value = trim((string)($_POST[$key] ?? ''));
                if (mb_strlen($value) > 20000) {
                    $value = mb_substr($value, 0, 20000);
                }
            } else {
                $value = trim((string)($_POST[$key] ?? ''));
                if (mb_strlen($value) > 5000) {
                    $value = mb_substr($value, 0, 5000);
                }
            }

            $find = $pdo->prepare('SELECT id FROM site_settings WHERE setting_key = ? LIMIT 1');
            $find->execute([$key]);
            $id = $find->fetchColumn();

            if ($id) {
                $pdo->prepare('UPDATE site_settings SET setting_value = ?, setting_group = ?, updated_at = NOW() WHERE id = ?')
                    ->execute([$value, $group, (int)$id]);
            } else {
                $pdo->prepare('INSERT INTO site_settings (uuid, setting_group, setting_key, setting_value, created_at, updated_at) VALUES (?,?,?,?,NOW(),NOW())')
                    ->execute([bin2hex(random_bytes(16)), $group, $key, $value]);
            }

            $saved[] = $key;
        }

        AuditService::log('settings.updated', 'settings', null, ['group' => $group, 'keys' => $saved]);

        $this->redirect('/managedm/settings?group=' . $group, 'Settings saved.');
    }
}
