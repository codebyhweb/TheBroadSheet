<?php

namespace app\models;

use core\DbModel;

class Media extends DbModel
{
    public int $id = 0;
    public ?string $uuid = '';
    public string $filename = '';
    public string $file_path = '';
    public string $file_url = '';
    public string $file_type = '';
    public int $file_size = 0;
    public ?int $width = null;
    public ?int $height = null;
    public ?string $alt_text = '';
    public ?string $caption = '';
    public ?string $credit = '';
    public ?string $source_url = '';
    public ?int $uploaded_by = null;
    public ?string $created_at = '';
    public ?string $updated_at = '';
    public ?string $deleted_at = null;

    public static function tableName(): string
    {
        return 'media';
    }

    public static function primaryKey(): string
    {
        return 'id';
    }

    public function attributes(): array
    {
        return [
            'uuid', 'filename', 'file_path', 'file_url', 'file_type',
            'file_size', 'width', 'height', 'alt_text', 'caption',
            'credit', 'source_url', 'uploaded_by'
        ];
    }

    public function rules(): array
    {
        return [
            'filename' => [self::RULE_REQUIRED],
            'file_path' => [self::RULE_REQUIRED],
            'file_url' => [self::RULE_REQUIRED],
        ];
    }

    public function getAdminEditUrl(): string
    {
        return '/managedm/media/edit/' . $this->uuid;
    }

    public function getAdminDeleteUrl(): string
    {
        return '/managedm/media/delete/' . $this->uuid;
    }
}
