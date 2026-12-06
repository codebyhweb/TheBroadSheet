<?php

namespace app\models;

use core\DbModel;

class Article extends DbModel
{
    public int $id = 0;
    public ?string $uuid = '';
    public string $title = '';
    public string $slug = '';
    public ?string $excerpt = '';
    public string $body = '';
    public string $content_type = 'standard';
    public int $primary_category_id = 0;
    public int $author_id = 0;
    public ?int $featured_image_id = null;
    public ?string $featured_image_url = '';
    public string $status = 'draft';
    public int $is_featured = 0;
    public int $is_breaking = 0;
    public int $is_sponsored = 0;
    public ?string $sponsored_by = '';
    public int $reading_time_minutes = 2;
    public ?string $seo_title = '';
    public ?string $seo_description = '';
    public ?string $canonical_url = '';
    public ?string $correction_note = null;
    public ?string $source_name = null;
    public ?string $source_url = null;
    public ?string $published_at = null;
    public ?string $scheduled_at = null;
    public int $created_by = 0;
    public ?int $updated_by = null;
    public ?string $created_at = '';
    public ?string $updated_at = '';
    public ?string $deleted_at = null;

    public static function tableName(): string
    {
        return 'articles';
    }

    public static function primaryKey(): string
    {
        return 'id';
    }

    public function attributes(): array
    {
        return [
            'uuid', 'title', 'slug', 'excerpt', 'body', 'content_type',
            'primary_category_id', 'author_id', 'featured_image_id', 'featured_image_url',
            'status', 'is_featured', 'is_breaking', 'is_sponsored', 'sponsored_by',
            'reading_time_minutes', 'seo_title', 'seo_description', 'canonical_url',
            'correction_note', 'source_name', 'source_url',
            'published_at', 'scheduled_at', 'created_by', 'updated_by'
        ];
    }

    public function rules(): array
    {
        return [
            'title' => [self::RULE_REQUIRED],
            'slug' => [self::RULE_REQUIRED],
            'body' => [self::RULE_REQUIRED],
            'primary_category_id' => [self::RULE_REQUIRED],
        ];
    }

    /**
     * Public canonical URL using category slug and article slug
     */
    public function getUrl(string $categorySlug = 'news'): string
    {
        return '/' . rawurlencode($categorySlug) . '/' . rawurlencode($this->slug);
    }

    /**
     * Direct UUID URL route for readers / preview
     */
    public function getUuidUrl(): string
    {
        return '/article/' . $this->uuid;
    }

    /**
     * Admin route referencing UUID (never internal ID)
     */
    public function getAdminEditUrl(): string
    {
        return '/managedm/articles/edit/' . $this->uuid;
    }

    public function getAdminDeleteUrl(): string
    {
        return '/managedm/articles/delete/' . $this->uuid;
    }

    public function calculateReadingTime(): int
    {
        $wordCount = str_word_count(strip_tags($this->body));
        $minutes = (int)ceil($wordCount / 200);
        return max(1, $minutes);
    }
}
