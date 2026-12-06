<?php

namespace App\Notifications;

use App\Models\Subscription;
use App\Models\SubscriptionPayment;

class SubscriptionActivated extends AppNotification
{
    public function __construct(
        public readonly Subscription $subscription,
        public readonly SubscriptionPayment $payment,
    ) {}

    public function title(): string
    {
        return 'Subscription activated';
    }

    public function message(): string
    {
        return sprintf(
            'Your %s plan is active until %s. Property, room and staff limits have been updated.',
            $this->subscription->plan->name,
            $this->subscription->ends_at?->format('d M Y') ?? 'further notice',
        );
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
        return 'success';
    }
}
