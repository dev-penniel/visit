<?php

namespace App\Notifications;

use App\Enums\BusinessStatus;
use App\Models\Business;

class BusinessStatusChanged extends AppNotification
{
    public function __construct(
        public readonly Business $business,
        public readonly BusinessStatus $status,
    ) {}

    public function title(): string
    {
        return 'Your business application was '.$this->status->label();
    }

    public function message(): string
    {
        return match ($this->status) {
            BusinessStatus::Approved => 'Your workspace is live. Add your properties and start receiving bookings.',
            BusinessStatus::Rejected => 'Your application was not approved. Reason: '.($this->business->rejection_reason ?: 'Not provided'),
            BusinessStatus::Suspended => 'Your workspace has been suspended. Contact platform support for assistance.',
            default => 'Your business status changed to '.$this->status->label().'.',
        };
    }

    public function url(): string
    {
        return route('partner.dashboard');
    }

    public function icon(): string
    {
        return 'building';
    }

    public function tone(): string
    {
        return match ($this->status) {
            BusinessStatus::Approved => 'success',
            BusinessStatus::Rejected => 'danger',
            default => 'warning',
        };
    }
}
