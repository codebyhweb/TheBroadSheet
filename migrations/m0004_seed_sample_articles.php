<?php

use core\Application;

class m0004_seed_sample_articles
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

        $author = $db->pdo->query("SELECT id FROM users LIMIT 1")->fetch(PDO::FETCH_ASSOC);
        $authorId = $author ? (int)$author['id'] : 1;

        $categories = $db->pdo->query("SELECT id, slug FROM categories")->fetchAll(PDO::FETCH_KEY_PAIR);

        $sampleArticles = [
            [
                'title' => 'Nigeria Economic Outlook: Central Bank Accelerates Foreign Exchange Reforms as Inflation Moderates',
                'slug' => 'nigeria-economic-outlook-cbn-fx-reforms-inflation-moderates',
                'excerpt' => 'Monetary authorities reinforce liquidity measures and structural transparency to stabilize the naira and foster industrial growth across key sectors.',
                'body' => '<p>The Central Bank of Nigeria has outlined a renewed framework aimed at deepening market transparency and enhancing foreign exchange liquidity across domestic commercial banks.</p><p>Speaking during a policy briefing in Abuja, senior monetary officials highlighted that foreign exchange inflows have demonstrated resilient upward momentum following targeted regulatory adjustments.</p><p>"Our primary objective remains anchored on price stability, exchange rate predictability, and establishing an enabling financial climate for productive enterprise," the governor noted.</p><p>Financial analysts project that sustained implementation will bolster foreign direct investment into agriculture, manufacturing, and technology infrastructure over the coming fiscal year.</p>',
                'category_slug' => 'business',
                'content_type' => 'standard',
                'is_featured' => 1,
                'featured_image_url' => 'https://images.unsplash.com/photo-1611974789855-9c2a0a7236a3?auto=format&fit=crop&w=1200&q=80',
                'reading_time' => 4
            ],
            [
                'title' => 'National Assembly Advances Digital Rights and Critical Infrastructure Protection Bill',
                'slug' => 'national-assembly-advances-digital-rights-infrastructure-bill',
                'excerpt' => 'Lawmakers in Abuja open public hearings on comprehensive legislation safeguarding telecommunication networks and citizens online data security.',
                'body' => '<p>The Senate Committee on Communications and Information Technology commenced legislative debate on the Critical National Infrastructure and Digital Protections Bill.</p><p>The legislation establishes punitive measures against the vandalism of fiber optic cables and energy transmission stations, while simultaneously enforcing constitutional privacy protections for Nigerian citizens online.</p>',
                'category_slug' => 'politics',
                'content_type' => 'standard',
                'is_featured' => 0,
                'featured_image_url' => 'https://images.unsplash.com/photo-1541872703-74c5e44368f9?auto=format&fit=crop&w=800&q=80',
                'reading_time' => 3
            ],
            [
                'title' => 'African Union Concludes Continental Energy Transition Summit with Focus on Grid Modernization',
                'slug' => 'african-union-energy-transition-summit-grid-modernization',
                'excerpt' => 'Heads of state and energy ministers commit to regional power interconnectivity and accelerated renewable deployment under the AfCFTA framework.',
                'body' => '<p>Delegates from across 42 African nations gathered in Addis Ababa to ratify new regional energy agreements aimed at electrifying industrial corridors across West and Central Africa.</p><p>The consensus statement emphasized equitable transition finance and domestic value-addition for strategic minerals essential to clean energy technologies.</p>',
                'category_slug' => 'africa',
                'content_type' => 'analysis',
                'is_featured' => 0,
                'featured_image_url' => 'https://images.unsplash.com/photo-1497435334941-8c899ee9e8e9?auto=format&fit=crop&w=800&q=80',
                'reading_time' => 5
            ],
            [
                'title' => 'Tech Innovation: Nigerian AI Research Lab Launches Local Language Translation Engine',
                'slug' => 'nigerian-ai-research-lab-launches-local-language-engine',
                'excerpt' => 'A team of indigenous computational linguists open-sources neural models for Yoruba, Hausa, and Igbo with unprecedented contextual precision.',
                'body' => '<p>A consortium of Nigerian computer scientists and natural language processing specialists has released high-accuracy acoustic and translation models for three major indigenous languages.</p><p>The platform is designed to assist educational institutions, healthcare providers, and judicial systems in delivering public services without linguistic barriers.</p>',
                'category_slug' => 'technology',
                'content_type' => 'exclusive',
                'is_featured' => 0,
                'featured_image_url' => 'https://images.unsplash.com/photo-1518770660439-4636190af475?auto=format&fit=crop&w=800&q=80',
                'reading_time' => 3
            ],
            [
                'title' => 'Education Reform: Federal Ministry Unveils STEM Curriculum Upgrade for Secondary Schools',
                'slug' => 'education-ministry-unveils-stem-curriculum-upgrade',
                'excerpt' => 'Revised syllabi integrate practical coding, renewable energy fundamentals, and technical vocational apprenticeships nationwide.',
                'body' => '<p>The Federal Ministry of Education has announced an upgraded curriculum designed to align secondary school instruction with modern industrial demands.</p><p>Pilot implementations will commence across six geopolitical zones with specialized instructor training programmes.</p>',
                'category_slug' => 'education',
                'content_type' => 'standard',
                'is_featured' => 0,
                'featured_image_url' => 'https://images.unsplash.com/photo-1509062522246-3755977927d7?auto=format&fit=crop&w=800&q=80',
                'reading_time' => 3
            ],
            [
                'title' => 'Editorial: The Imperative of Verified Information in a Fragmented Digital Age',
                'slug' => 'editorial-imperative-verified-information-fragmented-age',
                'excerpt' => 'As algorithmic feeds prioritize sensationalism over context, disciplined editorial verification remains the cornerstone of public trust and democracy.',
                'body' => '<p>In an era dominated by hyper-speed content feeds, the civic responsibility of rigorous journalism is more paramount than ever.</p><p>At The Daily Monitor, we reaffirm our commitment to independent investigation, uncompromised verification, and clear reporting that serves readers first.</p>',
                'category_slug' => 'opinion',
                'content_type' => 'editorial',
                'is_featured' => 0,
                'featured_image_url' => 'https://images.unsplash.com/photo-1585829365295-ab7cd400c167?auto=format&fit=crop&w=800&q=80',
                'reading_time' => 4
            ]
        ];

        $stmt = $db->pdo->prepare("INSERT INTO articles (
            uuid, title, slug, excerpt, body, content_type, primary_category_id,
            author_id, featured_image_url, status, is_featured, is_breaking,
            reading_time_minutes, published_at, created_by
        ) VALUES (?, ?, ?, ?, ?, ?, ?, ?, ?, 'published', ?, 0, ?, NOW(), ?)");

        foreach ($sampleArticles as $art) {
            $catId = $categories[$art['category_slug']] ?? 1;
            $stmt->execute([
                $this->uuid(),
                $art['title'],
                $art['slug'],
                $art['excerpt'],
                $art['body'],
                $art['content_type'],
                $catId,
                $authorId,
                $art['featured_image_url'],
                $art['is_featured'],
                $art['reading_time'],
                $authorId
            ]);
        }

        // Also add an active Breaking News item for demonstration
        $breakingCheck = $db->pdo->query("SELECT id FROM breaking_news LIMIT 1")->fetch();
        if (!$breakingCheck) {
            $breakStmt = $db->pdo->prepare("INSERT INTO breaking_news (uuid, headline, target_url, priority, is_active, starts_at, created_by) VALUES (?, ?, ?, 1, 1, NOW(), ?)");
            $breakStmt->execute([
                $this->uuid(),
                'Central Bank of Nigeria announces new operational framework for domestic commercial lenders; foreign currency liquidity targets updated.',
                '/business/nigeria-economic-outlook-cbn-fx-reforms-inflation-moderates',
                $authorId
            ]);
        }
    }

    public function down()
    {
        $db = Application::$app->db;
        $db->pdo->exec("DELETE FROM articles");
        $db->pdo->exec("DELETE FROM breaking_news");
    }
}
