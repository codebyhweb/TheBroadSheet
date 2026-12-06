<?php

namespace app\models;

use core\DbModel;

class User extends DbModel
{
    public int $id = 0;
    public ?string $uuid = '';
    public string $email = '';
    public string $username = '';
    public string $password = '';
    public ?string $first_name = '';
    public ?string $last_name = '';
    public ?string $avatar = '';
    public ?string $bio = '';
    public int $status = 1;
    public ?string $created_at = '';
    public ?string $updated_at = '';
    public ?string $deleted_at = null;

    public static function tableName(): string
    {
        return 'users';
    }

    public static function primaryKey(): string
    {
        return 'id';
    }

    public function attributes(): array
    {
        return [
            'uuid', 'email', 'username', 'password', 'first_name',
            'last_name', 'avatar', 'bio', 'status'
        ];
    }

    public function rules(): array
    {
        return [
            'email' => [self::RULE_REQUIRED, self::RULE_EMAIL],
            'username' => [self::RULE_REQUIRED],
            'password' => [self::RULE_REQUIRED],
        ];
    }

    public function getDisplayName(): string
    {
        $name = trim(($this->first_name ?? '') . ' ' . ($this->last_name ?? ''));
        return $name ?: $this->username;
    }

    public function getAdminEditUrl(): string
    {
        return '/managedm/users/edit/' . $this->uuid;
    }

    public function getAdminDeleteUrl(): string
    {
        return '/managedm/users/delete/' . $this->uuid;
    }

    public function getProfileUrl(): string
    {
        return '/author/' . $this->uuid;
    }
}
