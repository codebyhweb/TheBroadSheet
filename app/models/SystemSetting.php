<?php

namespace app\models;

use core\DbModel;

class SystemSetting extends DbModel
{
    public string $setting_group = 'general';
    public string $setting_key = '';
    public string $setting_value = '';
    public string $updated_at = '';

    public function rules(): array
    {
        return [
            'setting_key' => [self::RULE_REQUIRED, [self::RULE_UNIQUE, 'class' => self::class]],
            'setting_value' => [self::RULE_REQUIRED],
        ];
    }

    public static function tableName(): string
    {
        return 'site_settings';
    }

    public function attributes(): array
    {
        return ['setting_group', 'setting_key', 'setting_value'];
    }

    public static function primaryKey(): string
    {
        return 'id';
    }

    public static function get($key, $default = '')
    {
        $setting = self::findOne(['setting_key' => $key]);
        return $setting ? $setting->setting_value : $default;
    }
}
