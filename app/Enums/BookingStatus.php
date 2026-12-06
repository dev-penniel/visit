<?php

namespace App\Enums;

enum BookingStatus: string
{
    case PendingPayment = 'pending_payment';
    case AwaitingVerification = 'awaiting_verification';
    case Confirmed = 'confirmed';
    case CheckedIn = 'checked_in';
    case Completed = 'completed';
    case Rejected = 'rejected';
    case Cancelled = 'cancelled';
    case Expired = 'expired';

    public function label(): string
    {
        return match ($this) {
            self::PendingPayment => 'Awaiting payment',
            self::AwaitingVerification => 'Awaiting verification',
            self::Confirmed => 'Confirmed',
            self::CheckedIn => 'Checked in',
            self::Completed => 'Completed',
            self::Rejected => 'Payment rejected',
            self::Cancelled => 'Cancelled',
            self::Expired => 'Expired',
        };
    }

    public function tone(): string
    {
        return match ($this) {
            self::PendingPayment, self::AwaitingVerification => 'warning',
            self::Confirmed, self::CheckedIn, self::Completed => 'success',
            self::Rejected => 'danger',
            self::Cancelled, self::Expired => 'neutral',
        };
    }

    /**
     * Statuses that reserve a room's inventory.
     */
    public function holdsInventory(): bool
    {
        return in_array($this, [self::PendingPayment, self::AwaitingVerification, self::Confirmed, self::CheckedIn], true);
    }

    /**
     * Statuses that block dates in the availability engine.
     */
    public static function blockingStatuses(): array
    {
        return [
            self::PendingPayment->value,
            self::AwaitingVerification->value,
            self::Confirmed->value,
            self::CheckedIn->value,
            self::Completed->value,
        ];
    }
}
