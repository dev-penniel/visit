<?php

namespace App\Notifications;

use App\Models\SubscriptionPayment;

class SubscriptionPaymentRejected extends AppNotification
{
    public function __construct(
        public readonly SubscriptionPayment $payment,
        public readonly string $reason,
    ) {}

    public function title(): string
    {
        return 'Subscription payment rejected';
    }

    public function message(): string
    {
        return sprintf(
            'Payment %s could not be verified: %s. Please upload a new proof of payment.',
            $this->payment->reference,
            $this->reason,
        );
    }

    public function url(): string
    {
        return route('partner.subscription.index');
    }

    public function icon(): string
    {
        return 'alert';
    }

    public function tone(): string
    {
        return 'danger';
    }
}
