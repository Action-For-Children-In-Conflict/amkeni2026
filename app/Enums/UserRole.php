<?php

namespace App\Enums;

enum UserRole: string
{
    case User = 'user';
    case Staff = 'staff';
    case Admin = 'admin';
    case SuperAdmin = 'super_admin';

    public function label(): string
    {
        return match ($this) {
            self::User => __('User'),
            self::Staff => __('Staff'),
            self::Admin => __('Admin'),
            self::SuperAdmin => __('Super Admin'),
        };
    }

    public function canManageContent(): bool
    {
        return in_array($this, [self::Admin, self::SuperAdmin], true);
    }

    public function canDeleteContent(): bool
    {
        return $this === self::SuperAdmin;
    }

    public function canManageUsers(): bool
    {
        return $this === self::SuperAdmin;
    }
}
