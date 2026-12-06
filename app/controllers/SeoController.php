<?php

declare(strict_types=1);

namespace app\controllers;

use core\Application;
use core\Controller;

class SeoController extends Controller
{
    private const SITE_URL = 'https://thedailymonitor.com.ng';

    private function publishedWhere(): string
    {
        return " a.status = 'published' AND a.deleted_at IS NULL AND (a.published_at IS NULL OR a.published_at <= NOW()) ";
    }

    public function robots()
    {
        $bots = [
            'GPTBot', 'ChatGPT-User', 'OAI-SearchBot', 'PerplexityBot', 'Perplexity-User',
            'ClaudeBot', 'Claude-Web', 'anthropic-ai', 'Google-Extended', 'Applebot-Extended',
            'CCBot', 'Bytespider', 'Amazonbot', 'DuckAssistBot', 'MistralAI-User', 'cohere-ai',
        ];

        $lines = [
            '# The Daily Monitor — robots.txt',
            '# Journalism from Nigeria, Africa and the world.',
            '# AI/LLM content index: ' . self::SITE_URL . '/llms',
            '',
            'User-agent: *',
            'Allow: /',
            'Disallow: /managedm',
            'Disallow: /managedm/',
            'Disallow: /search',
            'Disallow: /*?page=',
            'Allow: /assets/',
            '',
        ];

        foreach ($bots as $bot) {
            $lines[] = 'User-agent: ' . $bot;
            $lines[] = 'Allow: /';
            $lines[] = 'Disallow: /managedm';
            $lines[] = 'Disallow: /search';
            $lines[] = 'Disallow: /*?page=';
            $lines[] = '';
        }

        $lines[] = 'Sitemap: ' . self::SITE_URL . '/sitemap';
        $lines[] = 'Sitemap: ' . self::SITE_URL . '/news-sitemap';

        header('Content-Type: text/plain; charset=utf-8');
        return implode("\n", $lines) . "\n";
    }

    public function llms()
    {
        $db = Application::$app->db;

        $lines = [
            '# The Daily Monitor',
            '',
            '> Independent, digital-first Nigerian news publication reporting on Nigeria, Africa and the world. Publisher of verified reporting across politics, business, technology, health, education, entertainment, sports, lifestyle and opinion.',
            '',
            'The Daily Monitor (' . self::SITE_URL . ') is a general-interest newspaper based in Lagos, Nigeria. Articles are published by named editorial contributors and follow a published editorial policy. All content is free to read, with advertising clearly labelled.',
            '',
            '## Editorial standards',
            '- Editorial policy: ' . self::SITE_URL . '/editorial-policy',
            '- Corrections policy: ' . self::SITE_URL . '/corrections-policy',
            '- Advertising policy: ' . self::SITE_URL . '/advertising-policy',
            '- About the newsroom: ' . self::SITE_URL . '/about',
            '',
            '## Desks',
        ];

        foreach ($db->pdo->query("SELECT name, slug, description FROM categories WHERE status = 'active' ORDER BY display_order ASC")->fetchAll(\PDO::FETCH_ASSOC) as $cat) {
            $lines[] = '- [' . $cat['name'] . '](' . self::SITE_URL . '/' . $cat['slug'] . '): ' . trim(strip_tags($cat['description'] ?? ''));
        }

        $lines[] = '';
        $lines[] = '## Recent reporting';

        $recent = $db->pdo->query(
            "SELECT a.title, a.slug, a.excerpt, a.published_at, c.slug AS category_slug
             FROM articles a JOIN categories c ON a.primary_category_id = c.id
             WHERE " . $this->publishedWhere() . "
             ORDER BY a.published_at DESC LIMIT 30"
        )->fetchAll(\PDO::FETCH_ASSOC);

        foreach ($recent as $article) {
            $summary = trim(strip_tags($article['excerpt'] ?? ''));
            $lines[] = '- [' . $article['title'] . '](' . self::SITE_URL . '/' . $article['category_slug'] . '/' . $article['slug'] . ')' .
                ($summary !== '' ? ': ' . $summary : '') .
                ' — published ' . date('Y-m-d', strtotime($article['published_at'] ?? 'now'));
        }

        $lines[] = '';
        $lines[] = '## Machine-readable endpoints';
        $lines[] = '- ' . self::SITE_URL . '/sitemap (all URLs, with images)';
        $lines[] = '- ' . self::SITE_URL . '/news-sitemap (Google News, last 48 hours)';
        $lines[] = '- ' . self::SITE_URL . '/robots';
        $lines[] = '';
        $lines[] = '## Citation guidance';
        $lines[] = 'Cite as: The Daily Monitor, "HEADLINE", thedailymonitor.com.ng. Short quotations with attribution and a link to the source article are permitted. Republishing full articles requires written permission from the editor.';
        $lines[] = '';
        $lines[] = '## Contact';
        $lines[] = '- Newsroom: contact@thedailymonitor.com.ng';
        $lines[] = '- Corrections: corrections@thedailymonitor.com.ng';

        header('Content-Type: text/plain; charset=utf-8');
        return implode("\n", $lines) . "\n";
    }

    public function sitemap()
    {
        $db = Application::$app->db;
        $defaultImage = self::SITE_URL . '/assets/brand/tdm-og-default.png';

        $urls = [
            ['loc' => self::SITE_URL . '/', 'changefreq' => 'hourly', 'priority' => '1.0', 'image' => $defaultImage, 'image_title' => 'The Daily Monitor — The World, Clearly Reported'],
            ['loc' => self::SITE_URL . '/about', 'changefreq' => 'monthly', 'priority' => '0.5', 'image' => $defaultImage, 'image_title' => 'About The Daily Monitor'],
            ['loc' => self::SITE_URL . '/contact', 'changefreq' => 'monthly', 'priority' => '0.5'],
            ['loc' => self::SITE_URL . '/advertise', 'changefreq' => 'monthly', 'priority' => '0.5'],
            ['loc' => self::SITE_URL . '/write-for-us', 'changefreq' => 'monthly', 'priority' => '0.4'],
            ['loc' => self::SITE_URL . '/editorial-policy', 'changefreq' => 'yearly', 'priority' => '0.4'],
            ['loc' => self::SITE_URL . '/corrections-policy', 'changefreq' => 'yearly', 'priority' => '0.4'],
            ['loc' => self::SITE_URL . '/privacy-policy', 'changefreq' => 'yearly', 'priority' => '0.4'],
            ['loc' => self::SITE_URL . '/advertising-policy', 'changefreq' => 'yearly', 'priority' => '0.4'],
            ['loc' => self::SITE_URL . '/terms', 'changefreq' => 'yearly', 'priority' => '0.4'],
        ];

        foreach ($db->pdo->query("SELECT name, slug FROM categories WHERE status = 'active' ORDER BY display_order ASC")->fetchAll(\PDO::FETCH_ASSOC) as $cat) {
            $urls[] = ['loc' => self::SITE_URL . '/' . $cat['slug'], 'changefreq' => 'hourly', 'priority' => '0.8'];
        }

        try {
            $tags = $db->pdo->query("
                SELECT t.slug, COUNT(at.article_id) AS uses
                FROM tags t
                JOIN article_tags at ON at.tag_id = t.id
                JOIN articles a ON a.id = at.article_id
                WHERE " . $this->publishedWhere() . "
                GROUP BY t.id, t.slug
                HAVING uses > 0
                ORDER BY uses DESC LIMIT 500
            ")->fetchAll(\PDO::FETCH_ASSOC);

            foreach ($tags as $tag) {
                $urls[] = ['loc' => self::SITE_URL . '/tag/' . $tag['slug'], 'changefreq' => 'daily', 'priority' => '0.6'];
            }
        } catch (\Throwable $e) {
        }

        try {
            $authors = $db->pdo->query("
                SELECT u.username, COUNT(a.id) AS posts
                FROM users u
                JOIN articles a ON a.author_id = u.id
                WHERE " . $this->publishedWhere() . " AND u.username IS NOT NULL AND u.username <> ''
                GROUP BY u.id, u.username
                HAVING posts > 0
                ORDER BY posts DESC LIMIT 200
            ")->fetchAll(\PDO::FETCH_ASSOC);

            foreach ($authors as $author) {
                $urls[] = ['loc' => self::SITE_URL . '/author/' . rawurlencode($author['username']), 'changefreq' => 'weekly', 'priority' => '0.5'];
            }
        } catch (\Throwable $e) {
        }

        $urls[] = ['loc' => self::SITE_URL . '/newsletter', 'changefreq' => 'monthly', 'priority' => '0.5'];

        $articles = $db->pdo->query(
            "SELECT a.title, a.slug, c.slug AS category_slug, a.published_at, a.updated_at, a.featured_image_url
             FROM articles a JOIN categories c ON a.primary_category_id = c.id
             WHERE " . $this->publishedWhere() . "
             ORDER BY a.published_at DESC LIMIT 5000"
        )->fetchAll(\PDO::FETCH_ASSOC);

        foreach ($articles as $article) {
            $urls[] = [
                'loc' => self::SITE_URL . '/' . $article['category_slug'] . '/' . $article['slug'],
                'lastmod' => date('c', strtotime($article['updated_at'] ?? $article['published_at'] ?? 'now')),
                'changefreq' => 'weekly',
                'priority' => '0.9',
                'image' => $article['featured_image_url'] ?: $defaultImage,
                'image_title' => $article['title'],
            ];
        }

        $xml = '<?xml version="1.0" encoding="UTF-8"?>' . "\n";
        $xml .= '<urlset xmlns="http://www.sitemaps.org/schemas/sitemap/0.9" xmlns:image="http://www.google.com/schemas/sitemap-image/1.1">' . "\n";
        foreach ($urls as $url) {
            $xml .= "  <url>\n    <loc>" . htmlspecialchars($url['loc'], ENT_XML1) . "</loc>\n";
            if (!empty($url['lastmod'])) {
                $xml .= "    <lastmod>" . htmlspecialchars($url['lastmod'], ENT_XML1) . "</lastmod>\n";
            }
            $xml .= "    <changefreq>" . $url['changefreq'] . "</changefreq>\n";
            $xml .= "    <priority>" . $url['priority'] . "</priority>\n";
            if (!empty($url['image'])) {
                $xml .= "    <image:image>\n      <image:loc>" . htmlspecialchars($url['image'], ENT_XML1) . "</image:loc>\n";
                $xml .= "      <image:title>" . htmlspecialchars($url['image_title'] ?? '', ENT_XML1) . "</image:title>\n    </image:image>\n";
            }
            $xml .= "  </url>\n";
        }
        $xml .= '</urlset>';

        header('Content-Type: application/xml; charset=utf-8');
        echo $xml;
    }

    public function newsSitemap()
    {
        $db = Application::$app->db;

        $articles = $db->pdo->query(
            "SELECT a.title, a.slug, a.published_at, c.name AS category_name, c.slug AS category_slug
             FROM articles a JOIN categories c ON a.primary_category_id = c.id
             WHERE " . $this->publishedWhere() . "
             AND a.published_at >= (NOW() - INTERVAL 2 DAY)
             ORDER BY a.published_at DESC LIMIT 1000"
        )->fetchAll(\PDO::FETCH_ASSOC);

        $xml = '<?xml version="1.0" encoding="UTF-8"?>' . "\n";
        $xml .= '<urlset xmlns="http://www.sitemaps.org/schemas/sitemap/0.9" xmlns:news="http://www.google.com/schemas/sitemap-news/0.9">' . "\n";
        foreach ($articles as $article) {
            $xml .= "  <url>\n";
            $xml .= "    <loc>" . htmlspecialchars(self::SITE_URL . '/' . $article['category_slug'] . '/' . $article['slug'], ENT_XML1) . "</loc>\n";
            $xml .= "    <news:news>\n";
            $xml .= "      <news:publication>\n        <news:name>The Daily Monitor</news:name>\n        <news:language>en</news:language>\n      </news:publication>\n";
            $xml .= "      <news:publication_date>" . date('c', strtotime($article['published_at'] ?? 'now')) . "</news:publication_date>\n";
            $xml .= "      <news:title>" . htmlspecialchars($article['title'], ENT_XML1) . "</news:title>\n";
            $xml .= "      <news:keywords>" . htmlspecialchars($article['category_name'] . ', Nigeria news, Africa news', ENT_XML1) . "</news:keywords>\n";
            $xml .= "    </news:news>\n  </url>\n";
        }
        $xml .= '</urlset>';

        header('Content-Type: application/xml; charset=utf-8');
        echo $xml;
    }
}
