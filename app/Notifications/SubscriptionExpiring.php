<?php

namespace App\Notifications;

use App\Models\Business;

class SubscriptionExpiring extends AppNotification
{
    public function __construct(
        public readonly Business $business,
        public readonly int $daysRemaining,
    ) {}

    public function title(): string
    {
        return $this->daysRemaining > 0
            ? 'Subscription expires in '.$this->daysRemaining.' days'
            : 'Subscription expired';
    }

    public function message(): string
    {
        return $this->daysRemaining > 0
            ? 'Renew your subscription to keep creating properties, rooms and staff accounts without interruption.'
            : 'Your subscription has expired. Property and room management has been restricted until you renew.';
    }

    public function url(): string
    {
        return route('partner.subscription.index');
    }

    public function icon(): string
    {
        return 'credit-card';
    }

    public function tone(): string
    {
        return $this->daysRemaining > 0 ? 'warning' : 'danger';
    }
}
