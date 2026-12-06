<?php

namespace App\Enums;

enum UserRole: string
{
    case PlatformAdmin = 'platform_admin';
    case BusinessAdmin = 'business_admin';
    case Customer = 'customer';

    public function label(): string
    {
        return match ($this) {
            self::PlatformAdmin => 'Platform administrator',
            self::BusinessAdmin => 'Business administrator',
            self::Customer => 'Customer',
        };
    }

    public function dashboardRoute(): string
    {
        return match ($this) {
            self::PlatformAdmin => 'admin.dashboard',
            self::BusinessAdmin => 'partner.dashboard',
            self::Customer => 'account.dashboard',
        };
    }
}
