<?php

namespace App\Models;

use App\Enums\BookingStatus;
use Illuminate\Database\Eloquent\Attributes\Fillable;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\HasMany;
use Illuminate\Database\Eloquent\Relations\HasOne;
use Illuminate\Database\Eloquent\SoftDeletes;
use Illuminate\Support\Carbon;
use Illuminate\Support\Str;

/**
 * @property int $id
 * @property int $business_id
 * @property int $property_id
 * @property int $room_id
 * @property int|null $customer_id
 * @property string $reference
 * @property BookingStatus $status
 * @property Carbon $check_in
 * @property Carbon $check_out
 * @property int $nights
 * @property string $total
 * @property Carbon|null $hold_expires_at
 */
#[Fillable([
    'business_id', 'property_id', 'room_id', 'customer_id', 'reference', 'guest_name',
    'guest_email', 'guest_phone', 'adults', 'children', 'check_in', 'check_out', 'nights',
    'nightly_rate', 'subtotal', 'total', 'status', 'special_requests', 'hold_expires_at',
    'confirmed_at', 'cancelled_at', 'cancellation_reason',
])]
class Booking extends Model
{
    use HasFactory, SoftDeletes;

    protected function casts(): array
    {
        return [
            'check_in' => 'date',
            'check_out' => 'date',
            'status' => BookingStatus::class,
            'hold_expires_at' => 'datetime',
            'confirmed_at' => 'datetime',
            'cancelled_at' => 'datetime',
            'nightly_rate' => 'decimal:2',
            'subtotal' => 'decimal:2',
            'total' => 'decimal:2',
        ];
    }

    protected static function booted(): void
    {
        static::creating(function (Booking $booking) {
            $booking->reference ??= static::generateReference();
        });
    }

    public function getRouteKeyName(): string
    {
        return 'reference';
    }

    public function business(): BelongsTo
    {
        return $this->belongsTo(Business::class);
    }

    public function property(): BelongsTo
    {
        return $this->belongsTo(Property::class);
    }

    public function room(): BelongsTo
    {
        return $this->belongsTo(Room::class);
    }

    public function customer(): BelongsTo
    {
        return $this->belongsTo(User::class, 'customer_id');
    }

    public function paymentProofs(): HasMany
    {
        return $this->hasMany(PaymentProof::class)->latest();
    }

    public function latestProof(): HasOne
    {
        return $this->hasOne(PaymentProof::class)->latestOfMany();
    }

    public function guests(): int
    {
        return $this->adults + $this->children;
    }

    public static function generateReference(): string
    {
        do {
            $reference = 'BK-'.Str::upper(Str::random(8));
        } while (static::withTrashed()->where('reference', $reference)->exists());

        return $reference;
    }

    public function scopeBlocking(Builder $query): Builder
    {
        return $query->whereIn('status', BookingStatus::blockingStatuses());
    }

    public function scopeOverlapping(Builder $query, Carbon|string $checkIn, Carbon|string $checkOut): Builder
    {
        return $query->where('check_in', '<', $checkOut)
            ->where('check_out', '>', $checkIn);
    }

    public function scopeForRoom(Builder $query, int $roomId): Builder
    {
        return $query->where('room_id', $roomId);
    }

    public function scopeStaleHolds(Builder $query): Builder
    {
        return $query->whereIn('status', [
            BookingStatus::PendingPayment->value,
            BookingStatus::AwaitingVerification->value,
        ])->whereNotNull('hold_expires_at')->where('hold_expires_at', '<', now());
    }

    public function isConfirmed(): bool
    {
        return in_array($this->status, [BookingStatus::Confirmed, BookingStatus::CheckedIn, BookingStatus::Completed], true);
    }

    public function canUploadProof(): bool
    {
        return in_array($this->status, [BookingStatus::PendingPayment, BookingStatus::Rejected], true);
    }

    public function canBeCancelled(): bool
    {
        return in_array($this->status, [
            BookingStatus::PendingPayment,
            BookingStatus::AwaitingVerification,
            BookingStatus::Confirmed,
        ], true) && $this->check_in->isFuture();
    }

    public function isWithinFreeCancellationWindow(): bool
    {
        $days = $this->property?->free_cancellation_days ?? 3;

        return now()->addDays($days)->lte($this->check_in);
    }

    public function holdExpired(): bool
    {
        return $this->hold_expires_at !== null && $this->hold_expires_at->isPast();
    }

    public function statusPageUrl(): string
    {
        return route('bookings.show', $this);
    }

    public function confirmationUrl(): string
    {
        return route('bookings.confirmation', $this);
    }

    public function nightsLabel(): string
    {
        return $this->nights.' '.Str::plural('night', $this->nights);
    }
}
