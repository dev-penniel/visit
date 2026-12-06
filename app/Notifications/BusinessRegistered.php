<?php

namespace App\Notifications;

use App\Enums\BusinessStatus;
use App\Models\Business;

class BusinessRegistered extends AppNotification
{
    public function __construct(public readonly Business $business) {}

    public function title(): string
    {
        return 'New business awaiting approval';
    }

    public function message(): string
    {
        return sprintf('%s (%s) registered on the platform and needs review.', $this->business->name, $this->business->city ?: 'location pending');
    }

    public function url(): string
    {
        return route('admin.businesses.show', $this->business);
    }

    public function icon(): string
    {
        return 'building';
    }

    public function tone(): string
    {
        return 'warning';
    }
}
