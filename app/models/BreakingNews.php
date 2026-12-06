<?php

namespace app\models;

use core\DbModel;

class BreakingNews extends DbModel
{
    public int $id = 0;
    public ?string $uuid = '';
    public string $headline = '';
    public ?string $target_url = '';
    public ?int $article_id = null;
    public int $priority = 1;
    public int $is_active = 1;
    public string $starts_at = '';
    public ?string $expires_at = null;
    public int $created_by = 0;
    public ?string $created_at = '';
    public ?string $updated_at = '';

    public static function tableName(): string
    {
        return 'breaking_news';
    }

    public static function primaryKey(): string
    {
        return 'id';
    }

    public function attributes(): array
    {
        return [
            'uuid', 'headline', 'target_url', 'article_id',
            'priority', 'is_active', 'starts_at', 'expires_at', 'created_by'
        ];
    }

    public function rules(): array
    {
        return [
            'headline' => [self::RULE_REQUIRED],
            'starts_at' => [self::RULE_REQUIRED],
        ];
    }

    public function getAdminEditUrl(): string
    {
        return '/managedm/breaking-news/edit/' . $this->uuid;
    }

    public function getAdminDeleteUrl(): string
    {
        return '/managedm/breaking-news/delete/' . $this->uuid;
    }
}
