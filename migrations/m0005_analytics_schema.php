<?php

use core\Application;

class m0005_analytics_schema
{
    public function up()
    {
        $db = Application::$app->db;
        $pdo = $db->pdo;

        $pdo->exec("CREATE TABLE IF NOT EXISTS analytics_sessions (
            id BIGINT AUTO_INCREMENT PRIMARY KEY,
            uuid VARCHAR(36) NOT NULL UNIQUE,
            session_key VARCHAR(64) NOT NULL UNIQUE,
            visitor_key VARCHAR(64) NOT NULL,
            user_id INT NULL,
            is_new_visitor TINYINT(1) NOT NULL DEFAULT 1,
            started_at DATETIME NOT NULL,
            ended_at DATETIME NULL,
            last_seen_at DATETIME NOT NULL,
            duration_seconds INT NOT NULL DEFAULT 0,
            page_view_count INT NOT NULL DEFAULT 0,
            event_count INT NOT NULL DEFAULT 0,
            is_engaged TINYINT(1) NOT NULL DEFAULT 0,
            is_bounce TINYINT(1) NOT NULL DEFAULT 1,
            landing_path VARCHAR(500) NULL,
            exit_path VARCHAR(500) NULL,
            referrer_host VARCHAR(255) NULL,
            referrer_path VARCHAR(500) NULL,
            source VARCHAR(120) NOT NULL DEFAULT '(direct)',
            medium VARCHAR(120) NOT NULL DEFAULT '(none)',
            campaign VARCHAR(150) NULL,
            campaign_content VARCHAR(150) NULL,
            campaign_term VARCHAR(150) NULL,
            device_type VARCHAR(20) NOT NULL DEFAULT 'desktop',
            browser VARCHAR(60) NULL,
            browser_version VARCHAR(30) NULL,
            os VARCHAR(60) NULL,
            screen_width SMALLINT UNSIGNED NULL,
            screen_height SMALLINT UNSIGNED NULL,
            language VARCHAR(20) NULL,
            country_code VARCHAR(2) NULL,
            country_name VARCHAR(80) NULL,
            region VARCHAR(120) NULL,
            city VARCHAR(120) NULL,
            created_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP,
            INDEX idx_started (started_at),
            INDEX idx_last_seen (last_seen_at),
            INDEX idx_visitor (visitor_key),
            INDEX idx_source (source, medium),
            INDEX idx_device (device_type),
            INDEX idx_country (country_code),
            INDEX idx_engaged (is_engaged),
            INDEX idx_user (user_id)
        ) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci");

        $pdo->exec("CREATE TABLE IF NOT EXISTS analytics_events (
            id BIGINT AUTO_INCREMENT PRIMARY KEY,
            uuid VARCHAR(36) NOT NULL UNIQUE,
            event_id VARCHAR(64) NOT NULL UNIQUE,
            session_id BIGINT NOT NULL DEFAULT 0,
            visitor_key VARCHAR(64) NOT NULL,
            user_id INT NULL,
            event_name VARCHAR(80) NOT NULL,
            event_category VARCHAR(60) NULL,
            page_path VARCHAR(500) NULL,
            page_title VARCHAR(255) NULL,
            target_url VARCHAR(500) NULL,
            value DECIMAL(14,2) NULL,
            position_value INT NULL,
            params JSON NULL,
            received_at DATETIME NOT NULL DEFAULT CURRENT_TIMESTAMP,
            INDEX idx_event_name (event_name),
            INDEX idx_received (received_at),
            INDEX idx_session (session_id),
            INDEX idx_visitor (visitor_key),
            INDEX idx_path (page_path(191)),
            INDEX idx_name_time (event_name, received_at)
        ) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci");

        $pdo->exec("CREATE TABLE IF NOT EXISTS analytics_pageviews (
            id BIGINT AUTO_INCREMENT PRIMARY KEY,
            uuid VARCHAR(36) NOT NULL UNIQUE,
            session_id BIGINT NOT NULL,
            visitor_key VARCHAR(64) NOT NULL,
            user_id INT NULL,
            path VARCHAR(500) NOT NULL,
            title VARCHAR(255) NULL,
            is_landing TINYINT(1) NOT NULL DEFAULT 0,
            is_exit TINYINT(1) NOT NULL DEFAULT 0,
            engagement_seconds INT NOT NULL DEFAULT 0,
            scroll_depth TINYINT UNSIGNED NOT NULL DEFAULT 0,
            viewed_at DATETIME NOT NULL,
            INDEX idx_viewed (viewed_at),
            INDEX idx_path (path(191)),
            INDEX idx_session (session_id),
            INDEX idx_visitor (visitor_key),
            INDEX idx_path_time (path(191), viewed_at)
        ) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci");

        $pdo->exec("CREATE TABLE IF NOT EXISTS analytics_conversions (
            id BIGINT AUTO_INCREMENT PRIMARY KEY,
            uuid VARCHAR(36) NOT NULL UNIQUE,
            conversion_key VARCHAR(80) NOT NULL UNIQUE,
            event_name VARCHAR(80) NOT NULL,
            session_id BIGINT NOT NULL DEFAULT 0,
            visitor_key VARCHAR(64) NOT NULL,
            user_id INT NULL,
            source VARCHAR(120) NULL,
            medium VARCHAR(120) NULL,
            campaign VARCHAR(150) NULL,
            landing_path VARCHAR(500) NULL,
            device_type VARCHAR(20) NULL,
            value DECIMAL(14,2) NULL,
            converted_at DATETIME NOT NULL,
            INDEX idx_converted (converted_at),
            INDEX idx_event (event_name),
            INDEX idx_visitor (visitor_key)
        ) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci");

        $pdo->exec("CREATE TABLE IF NOT EXISTS analytics_conversion_definitions (
            id INT AUTO_INCREMENT PRIMARY KEY,
            uuid VARCHAR(36) NOT NULL UNIQUE,
            name VARCHAR(120) NOT NULL,
            event_name VARCHAR(80) NOT NULL UNIQUE,
            description VARCHAR(255) NULL,
            counts_as_revenue TINYINT(1) NOT NULL DEFAULT 0,
            is_active TINYINT(1) NOT NULL DEFAULT 1,
            created_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP,
            updated_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP
        ) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci");

        $pdo->exec("CREATE TABLE IF NOT EXISTS analytics_daily (
            id BIGINT AUTO_INCREMENT PRIMARY KEY,
            day DATE NOT NULL,
            dimension VARCHAR(40) NOT NULL,
            dim_value VARCHAR(191) NOT NULL DEFAULT '(none)',
            sessions INT NOT NULL DEFAULT 0,
            visitors INT NOT NULL DEFAULT 0,
            pageviews INT NOT NULL DEFAULT 0,
            events INT NOT NULL DEFAULT 0,
            conversions INT NOT NULL DEFAULT 0,
            revenue DECIMAL(14,2) NOT NULL DEFAULT 0,
            engaged_sessions INT NOT NULL DEFAULT 0,
            bounces INT NOT NULL DEFAULT 0,
            duration_total INT NOT NULL DEFAULT 0,
            UNIQUE KEY uniq_day_dim (day, dimension, dim_value),
            INDEX idx_dim_day (dimension, day)
        ) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci");

        $pdo->exec("CREATE TABLE IF NOT EXISTS analytics_ip_ranges (
            id INT UNSIGNED AUTO_INCREMENT PRIMARY KEY,
            ip_from INT UNSIGNED NOT NULL,
            ip_to INT UNSIGNED NOT NULL,
            country_code VARCHAR(2) NOT NULL,
            country_name VARCHAR(80) NOT NULL,
            INDEX idx_range (ip_from, ip_to)
        ) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci");

        $perm = $pdo->prepare("SELECT id FROM permissions WHERE slug = ? LIMIT 1");
        $ins = $pdo->prepare("INSERT INTO permissions (uuid, name, slug, group_name, created_at) VALUES (?,?,?,?,NOW())");

        $newPerms = [
            ['analytics.view', 'Analytics — View', 'Analytics'],
            ['analytics.configure', 'Analytics — Configure', 'Analytics'],
            ['analytics.export', 'Analytics — Export', 'Analytics'],
        ];

        $permIds = [];
        foreach ($newPerms as [$slug, $name, $group]) {
            $perm->execute([$slug]);
            $existing = $perm->fetchColumn();
            if ($existing) {
                $permIds[$slug] = (int)$existing;
                continue;
            }
            $ins->execute([bin2hex(random_bytes(16)), $name, $slug, $group]);
            $permIds[$slug] = (int)$pdo->lastInsertId();
        }

        $roleId = $pdo->prepare("SELECT id FROM roles WHERE slug = ? LIMIT 1");
        $grant = $pdo->prepare("INSERT INTO role_permissions (uuid, role_id, permission_id, created_at) VALUES (?,?,?,NOW())");
        $has = $pdo->prepare("SELECT id FROM role_permissions WHERE role_id = ? AND permission_id = ? LIMIT 1");

        $grants = [
            'admin' => ['analytics.view', 'analytics.configure', 'analytics.export'],
            'editor' => ['analytics.view', 'analytics.export'],
            'writer' => [],
        ];

        foreach ($grants as $roleSlug => $slugs) {
            $roleId->execute([$roleSlug]);
            $rid = $roleId->fetchColumn();
            if (!$rid) continue;
            foreach ($slugs as $slug) {
                $has->execute([(int)$rid, $permIds[$slug]]);
                if ($has->fetchColumn()) continue;
                $grant->execute([bin2hex(random_bytes(16)), (int)$rid, $permIds[$slug]]);
            }
        }

        $setting = $pdo->prepare("INSERT INTO site_settings (uuid, setting_group, setting_key, setting_value, created_at, updated_at) VALUES (?,?,?,?,NOW(),NOW())");
        $settingExists = $pdo->prepare("SELECT id FROM site_settings WHERE setting_key = ? LIMIT 1");

        $defaults = [
            ['analytics', 'analytics_enabled', '1'],
            ['analytics', 'analytics_session_timeout', '30'],
            ['analytics', 'analytics_retention_days', '400'],
            ['analytics', 'analytics_exclude_bots', '1'],
            ['analytics', 'analytics_exclude_internal_ips', ''],
            ['analytics', 'analytics_require_consent', '0'],
            ['analytics', 'analytics_geo_enabled', '1'],
        ];

        foreach ($defaults as [$group, $key, $value]) {
            $settingExists->execute([$key]);
            if ($settingExists->fetchColumn()) continue;
            $setting->execute([bin2hex(random_bytes(16)), $group, $key, $value]);
        }

        $def = $pdo->prepare("INSERT INTO analytics_conversion_definitions (uuid, name, event_name, description, counts_as_revenue, is_active) VALUES (?,?,?,?,?,1)");
        $defExists = $pdo->prepare("SELECT id FROM analytics_conversion_definitions WHERE event_name = ? LIMIT 1");

        $conversions = [
            ['Newsletter Subscribed', 'newsletter_subscribe', 'Visitor joined The Daily Briefing newsletter', 0],
            ['Contact Message Sent', 'contact_submit', 'Visitor sent a news tip or contact message', 0],
            ['Newsroom Login', 'login', 'Staff signed in to the newsroom CMS', 0],
        ];

        foreach ($conversions as [$name, $event, $desc, $rev]) {
            $defExists->execute([$event]);
            if ($defExists->fetchColumn()) continue;
            $def->execute([bin2hex(random_bytes(16)), $name, $event, $desc, $rev]);
        }
    }

    public function down()
    {
        $pdo = Application::$app->db->pdo;
        foreach (['analytics_daily', 'analytics_conversions', 'analytics_conversion_definitions', 'analytics_pageviews', 'analytics_events', 'analytics_sessions', 'analytics_ip_ranges'] as $t) {
            $pdo->exec("DROP TABLE IF EXISTS `$t`");
        }
    }
}
