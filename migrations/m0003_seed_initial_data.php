<?php

use core\Application;

class m0003_seed_initial_data
{
    private function uuid(): string
    {
        return sprintf(
            '%04x%04x-%04x-%04x-%04x-%04x%04x%04x',
            mt_rand(0, 0xffff),
            mt_rand(0, 0xffff),
            mt_rand(0, 0xffff),
            mt_rand(0, 0x0fff) | 0x4000,
            mt_rand(0, 0x3fff) | 0x8000,
            mt_rand(0, 0xffff),
            mt_rand(0, 0xffff),
            mt_rand(0, 0xffff)
        );
    }

    public function up()
    {
        $db = Application::$app->db;

        // 1. Seed Roles
        $roles = [
            ['name' => 'Administrator', 'slug' => 'admin', 'description' => 'Full access to content, users, categories, settings and site operations'],
            ['name' => 'Editor', 'slug' => 'editor', 'description' => 'Draft, review, correct and publish stories'],
        ];

        $roleStmt = $db->pdo->prepare("INSERT IGNORE INTO roles (uuid, name, slug, description) VALUES (?, ?, ?, ?)");
        foreach ($roles as $role) {
            $roleStmt->execute([$this->uuid(), $role['name'], $role['slug'], $role['description']]);
        }

        // 1b. Seed Permissions and grant them
        $permissions = [
            ['Articles', 'articles.view', 'View all articles including drafts'],
            ['Articles', 'articles.create', 'Create new articles'],
            ['Articles', 'articles.edit', 'Edit own articles'],
            ['Articles', 'articles.edit_any', 'Edit articles by other authors'],
            ['Articles', 'articles.delete', 'Delete or archive articles'],
            ['Articles', 'articles.publish', 'Publish, schedule and unpublish articles'],
            ['Articles', 'articles.feature', 'Set featured and breaking flags'],
            ['Articles', 'articles.revisions', 'Restore previous article revisions'],
            ['Categories', 'categories.view', 'View categories'],
            ['Categories', 'categories.manage', 'Create, edit, reorder and delete categories'],
            ['Media', 'media.view', 'Browse the media library'],
            ['Media', 'media.upload', 'Upload and import images'],
            ['Media', 'media.delete', 'Delete media assets'],
            ['Tags', 'tags.manage', 'Create and assign tags'],
            ['Breaking News', 'breaking.manage', 'Create and expire breaking news banners'],
            ['Homepage', 'homepage.manage', 'Curate homepage slots and layout'],
            ['Newsletter', 'newsletter.view', 'View newsletter subscribers and campaigns'],
            ['Newsletter', 'newsletter.manage', 'Send campaigns and manage subscribers'],
            ['Contact', 'contact.view', 'Read contact form submissions'],
            ['Contact', 'contact.manage', 'Mark, reply to and delete submissions'],
            ['Advertising', 'ads.manage', 'Manage ad slots and advertisements'],
            ['Users', 'users.view', 'View the user list'],
            ['Users', 'users.manage', 'Create, edit and deactivate users'],
            ['Users', 'roles.manage', 'Assign roles and permissions'],
            ['Settings', 'settings.manage', 'Edit site settings, social links and SEO defaults'],
            ['Audit', 'audit.view', 'View the audit log'],
            ['Redirects', 'redirects.manage', 'Manage URL redirects'],
        ];

        $editorGrants = [
            'articles.view', 'articles.create', 'articles.edit', 'articles.edit_any', 'articles.publish',
            'articles.feature', 'articles.revisions',
            'categories.view',
            'media.view', 'media.upload',
            'tags.manage',
            'breaking.manage',
            'contact.view',
        ];

        $permStmt = $db->pdo->prepare("INSERT IGNORE INTO permissions (uuid, name, slug, group_name) VALUES (?, ?, ?, ?)");
        $permIds = [];
        foreach ($permissions as $permission) {
            $permStmt->execute([$this->uuid(), $permission[2], $permission[1], $permission[0]]);
            $row = $db->pdo->query("SELECT id FROM permissions WHERE slug = '" . $permission[1] . "'")->fetch(PDO::FETCH_ASSOC);
            if ($row) {
                $permIds[$permission[1]] = (int)$row['id'];
            }
        }

        $adminRoleId = (int)$db->pdo->query("SELECT id FROM roles WHERE slug = 'admin'")->fetchColumn();
        $editorRoleId = (int)$db->pdo->query("SELECT id FROM roles WHERE slug = 'editor'")->fetchColumn();
        $grantStmt = $db->pdo->prepare("INSERT INTO role_permissions (uuid, role_id, permission_id) VALUES (?, ?, ?)");

        foreach ($permIds as $slug => $permissionId) {
            $grantStmt->execute([$this->uuid(), $adminRoleId, $permissionId]);
        }
        foreach ($editorGrants as $slug) {
            if (isset($permIds[$slug])) {
                $grantStmt->execute([$this->uuid(), $editorRoleId, $permIds[$slug]]);
            }
        }

        // 2. Seed Initial Super Admin User if not exists
        $userCheck = $db->pdo->query("SELECT id FROM users WHERE email = 'admin@thedailymonitor.com.ng'")->fetch();
        if (!$userCheck) {
            $hashedPassword = password_hash('Password@2026!', PASSWORD_BCRYPT);
            $userUuid = $this->uuid();
            $userInsert = $db->pdo->prepare("INSERT INTO users (uuid, email, username, password, first_name, last_name, status) VALUES (?, ?, ?, ?, ?, ?, ?)");
            $userInsert->execute([
                $userUuid,
                'admin@thedailymonitor.com.ng',
                'dailyadmin',
                $hashedPassword,
                'Editor-in-Chief',
                'The Daily Monitor',
                1
            ]);
            $userId = (int)$db->pdo->lastInsertId();

            // Link to admin role
            $adminRole = $db->pdo->query("SELECT id FROM roles WHERE slug = 'admin'")->fetch(PDO::FETCH_ASSOC);
            if ($adminRole) {
                $linkStmt = $db->pdo->prepare("INSERT INTO user_roles (uuid, user_id, role_id) VALUES (?, ?, ?)");
                $linkStmt->execute([$this->uuid(), $userId, (int)$adminRole['id']]);
            }
        }

        // 3. Seed PRD Main Categories (Section 4.1)
        $categories = [
            ['name' => 'Nigeria', 'slug' => 'nigeria', 'description' => 'National news, states, public institutions and society', 'order' => 1],
            ['name' => 'Politics', 'slug' => 'politics', 'description' => 'Elections, political parties, government and public policy', 'order' => 2],
            ['name' => 'World', 'slug' => 'world', 'description' => 'International politics, conflicts, diplomacy and global events', 'order' => 3],
            ['name' => 'Africa', 'slug' => 'africa', 'description' => 'African countries, regional organizations and continental affairs', 'order' => 4],
            ['name' => 'Business & Economy', 'slug' => 'business', 'description' => 'Companies, finance, markets, trade and economic policy', 'order' => 5],
            ['name' => 'Technology', 'slug' => 'technology', 'description' => 'Digital products, AI, telecommunications and innovation', 'order' => 6],
            ['name' => 'Education', 'slug' => 'education', 'description' => 'Schools, universities, examinations, scholarships and education policy', 'order' => 7],
            ['name' => 'Entertainment', 'slug' => 'entertainment', 'description' => 'Music, film, celebrities and popular culture', 'order' => 8],
            ['name' => 'Sports', 'slug' => 'sports', 'description' => 'Football, athletics and international sporting events', 'order' => 9],
            ['name' => 'Lifestyle', 'slug' => 'lifestyle', 'description' => 'Relationships, culture, travel and everyday life', 'order' => 10],
            ['name' => 'Health & Science', 'slug' => 'health-science', 'description' => 'Public health, research, medicine and scientific developments', 'order' => 11],
            ['name' => 'Opinion & Analysis', 'slug' => 'opinion', 'description' => 'Editorials, commentary, explainers and analysis', 'order' => 12],
        ];

        $catStmt = $db->pdo->prepare("INSERT IGNORE INTO categories (uuid, name, slug, description, display_order, status) VALUES (?, ?, ?, ?, ?, 'active')");
        foreach ($categories as $cat) {
            $catStmt->execute([$this->uuid(), $cat['name'], $cat['slug'], $cat['description'], $cat['order']]);
        }

        // 4. Seed Homepage Slots
        $slots = [
            ['key' => 'lead_story', 'name' => 'Lead Hero Story', 'order' => 1],
            ['key' => 'supporting_1', 'name' => 'Supporting Lead Story 1', 'order' => 2],
            ['key' => 'supporting_2', 'name' => 'Supporting Lead Story 2', 'order' => 3],
            ['key' => 'supporting_3', 'name' => 'Supporting Lead Story 3', 'order' => 4],
            ['key' => 'editor_pick_1', 'name' => "Editor's Pick 1", 'order' => 5],
            ['key' => 'editor_pick_2', 'name' => "Editor's Pick 2", 'order' => 6],
        ];

        $slotStmt = $db->pdo->prepare("INSERT IGNORE INTO homepage_slots (uuid, slot_key, slot_name, display_order, is_active) VALUES (?, ?, ?, ?, 1)");
        foreach ($slots as $slot) {
            $slotStmt->execute([$this->uuid(), $slot['key'], $slot['name'], $slot['order']]);
        }

        // 5. Seed Ad Slots
        $adSlots = [
            ['key' => 'homepage_top_banner', 'name' => 'Homepage Top Leaderboard', 'placement' => 'homepage_header', 'width' => 970, 'height' => 90],
            ['key' => 'in_feed_banner', 'name' => 'In-Feed Article Banner', 'placement' => 'feed_mid', 'width' => 728, 'height' => 90],
            ['key' => 'article_sidebar', 'name' => 'Article Right Sidebar', 'placement' => 'article_sidebar', 'width' => 300, 'height' => 250],
            ['key' => 'article_body', 'name' => 'Article Mid-Content Placement', 'placement' => 'article_inline', 'width' => 728, 'height' => 90],
            ['key' => 'category_header', 'name' => 'Category Page Top Banner', 'placement' => 'category_header', 'width' => 728, 'height' => 90],
        ];

        $adStmt = $db->pdo->prepare("INSERT IGNORE INTO ad_slots (uuid, slot_key, name, placement, width, height, is_active) VALUES (?, ?, ?, ?, ?, ?, 1)");
        foreach ($adSlots as $adSlot) {
            $adStmt->execute([$this->uuid(), $adSlot['key'], $adSlot['name'], $adSlot['placement'], $adSlot['width'], $adSlot['height']]);
        }

        // 6. Seed Site Settings
        $settings = [
            ['group' => 'general', 'key' => 'site_name', 'value' => 'The Daily Monitor'],
            ['group' => 'general', 'key' => 'site_tagline', 'value' => 'The World, Clearly Reported.'],
            ['group' => 'general', 'key' => 'site_url', 'value' => 'https://thedailymonitor.com.ng'],
            ['group' => 'general', 'key' => 'site_description', 'value' => 'A digital-first Nigerian news and media platform for local, national, African and international journalism.'],
            ['group' => 'contact', 'key' => 'contact_email', 'value' => 'contact@thedailymonitor.com.ng'],
            ['group' => 'contact', 'key' => 'news_tips_email', 'value' => 'tips@thedailymonitor.com.ng'],
            ['group' => 'contact', 'key' => 'ads_email', 'value' => 'advertise@thedailymonitor.com.ng'],
            ['group' => 'branding', 'key' => 'brand_primary_color', 'value' => '#101D36'],
            ['group' => 'branding', 'key' => 'brand_gold_color', 'value' => '#D7B56D'],
            ['group' => 'branding', 'key' => 'brand_breaking_color', 'value' => '#C62828'],
            ['group' => 'editorial', 'key' => 'breaking_news_active', 'value' => '0'],
            ['group' => 'editorial', 'key' => 'enable_newsletter', 'value' => '1'],
            ['group' => 'advertising', 'key' => 'ads_enabled', 'value' => '1'],
            ['group' => 'advertising', 'key' => 'ads_label_text', 'value' => 'Advertisement'],
            ['group' => 'advertising', 'key' => 'ad_slot_leaderboard', 'value' => '1'],
            ['group' => 'advertising', 'key' => 'ad_slot_billboard', 'value' => '1'],
            ['group' => 'advertising', 'key' => 'ad_slot_mpu', 'value' => '1'],
            ['group' => 'advertising', 'key' => 'ad_slot_in-article', 'value' => '1'],
            ['group' => 'advertising', 'key' => 'ad_slot_half-page', 'value' => '1'],
            ['group' => 'advertising', 'key' => 'ad_hweb_url', 'value' => 'https://hwebtechnologies.com/'],
            ['group' => 'advertising', 'key' => 'ad_hweb_phone', 'value' => '+2348139097039'],
            ['group' => 'advertising', 'key' => 'ad_type_leaderboard', 'value' => 'image'],
            ['group' => 'advertising', 'key' => 'ad_type_billboard', 'value' => 'image'],
            ['group' => 'advertising', 'key' => 'ad_type_mpu', 'value' => 'image'],
            ['group' => 'advertising', 'key' => 'ad_type_in-article', 'value' => 'image'],
            ['group' => 'advertising', 'key' => 'ad_type_half-page', 'value' => 'image'],
        ];

        $setStmt = $db->pdo->prepare("INSERT IGNORE INTO site_settings (uuid, setting_group, setting_key, setting_value) VALUES (?, ?, ?, ?)");
        foreach ($settings as $setting) {
            $setStmt->execute([$this->uuid(), $setting['group'], $setting['key'], $setting['value']]);
        }
    }

    public function down()
    {
        $db = Application::$app->db;
        $db->pdo->exec("DELETE FROM site_settings");
        $db->pdo->exec("DELETE FROM ad_slots");
        $db->pdo->exec("DELETE FROM homepage_slots");
        $db->pdo->exec("DELETE FROM categories");
        $db->pdo->exec("DELETE FROM user_roles");
        $db->pdo->exec("DELETE FROM users WHERE email = 'admin@thedailymonitor.com.ng'");
        $db->pdo->exec("DELETE FROM roles");
    }
}
