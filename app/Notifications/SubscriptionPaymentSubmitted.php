<?php

namespace App\Notifications;

use App\Models\SubscriptionPayment;

class SubscriptionPaymentSubmitted extends AppNotification
{
    public function __construct(public readonly SubscriptionPayment $payment) {}

    public function title(): string
    {
        return 'Subscription payment submitted';
    }

    public function message(): string
    {
        return sprintf(
            '%s submitted %s for their %s plan (%s).',
            $this->payment->business->name,
            money($this->payment->amount),
            $this->payment->subscription->plan->name,
            $this->payment->reference,
        );
    }

    public function url(): string
    {
        return route('admin.subscription-payments.index');
    }

    public function icon(): string
    {
        return 'credit-card';
    }

    public function tone(): string
    {
        return 'warning';
    }
}
