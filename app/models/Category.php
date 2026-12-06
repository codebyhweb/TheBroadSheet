<?php

namespace app\models;

use core\DbModel;

class Category extends DbModel
{
    public int $id = 0;
    public ?string $uuid = '';
    public string $name = '';
    public string $slug = '';
    public ?string $description = '';
    public ?string $image_url = '';
    public int $display_order = 0;
    public ?int $parent_id = null;
    public ?string $seo_title = '';
    public ?string $seo_description = '';
    public string $status = 'active';
    public ?string $created_at = '';
    public ?string $updated_at = '';
    public ?string $deleted_at = null;

    public static function tableName(): string
    {
        return 'categories';
    }

    public static function primaryKey(): string
    {
        return 'id';
    }

    public function attributes(): array
    {
        return [
            'uuid', 'name', 'slug', 'description', 'image_url',
            'display_order', 'parent_id', 'seo_title', 'seo_description', 'status'
        ];
    }

    public function rules(): array
    {
        return [
            'name' => [self::RULE_REQUIRED],
            'slug' => [self::RULE_REQUIRED],
        ];
    }

    public function getUrl(): string
    {
        return '/' . $this->slug;
    }

    public function getAdminUrl(): string
    {
        return '/managedm/categories';
    }
}
