<?php

class m0005_public_site_foundation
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
        $db = \core\Application::$app->db;

        $columns = $db->pdo->query("SHOW COLUMNS FROM articles")->fetchAll(PDO::FETCH_COLUMN);
        if (!in_array('view_count', $columns, true)) {
            $db->pdo->exec("ALTER TABLE articles ADD COLUMN view_count INT NOT NULL DEFAULT 0 AFTER reading_time_minutes");
        }

        $tagColumns = $db->pdo->query("SHOW COLUMNS FROM tags")->fetchAll(PDO::FETCH_COLUMN);
        if (!in_array('usage_count', $tagColumns, true)) {
            $db->pdo->exec("ALTER TABLE tags ADD COLUMN usage_count INT NOT NULL DEFAULT 0 AFTER description");
        }

        $db->pdo->exec("CREATE INDEX idx_tag_name ON tags (name)");
    }

    public function down()
    {
        $db = \core\Application::$app->db;
        $db->pdo->exec("ALTER TABLE articles DROP COLUMN view_count");
        $db->pdo->exec("ALTER TABLE tags DROP COLUMN usage_count");
    }
}
