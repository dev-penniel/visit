<?php

namespace App\Models;

use App\Enums\BusinessStatus;
use App\Enums\SubscriptionStatus;
use Illuminate\Database\Eloquent\Attributes\Fillable;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\BelongsToMany;
use Illuminate\Database\Eloquent\Relations\HasMany;
use Illuminate\Database\Eloquent\SoftDeletes;
use Illuminate\Support\Carbon;
use Illuminate\Support\Facades\Storage;
use Illuminate\Support\Str;

/**
 * @property int $id
 * @property string $name
 * @property string $slug
 * @property BusinessStatus $status
 * @property string|null $city
 * @property Carbon|null $created_at
 */
#[Fillable([
    'owner_id', 'name', 'slug', 'type', 'description', 'email', 'phone', 'logo_path', 'cover_path',
    'address', 'city', 'country', 'website', 'amenities', 'bank_name', 'bank_account_name',
    'bank_account_number', 'payment_instructions', 'currency', 'check_in_time', 'check_out_time', 'status',
    'rejection_reason', 'approved_at', 'approved_by',
])]
class Business extends Model
{
    use HasFactory, SoftDeletes;

    protected function casts(): array
    {
        return [
            'status' => BusinessStatus::class,
            'amenities' => 'array',
            'approved_at' => 'datetime',
        ];
    }

    public function getRouteKeyName(): string
    {
        return 'slug';
    }

    public function owner(): BelongsTo
    {
        return $this->belongsTo(User::class, 'owner_id');
    }

    public function users(): BelongsToMany
    {
        return $this->belongsToMany(User::class)->withPivot('role')->withTimestamps();
    }

    public function properties(): HasMany
    {
        return $this->hasMany(Property::class);
    }

    public function rooms(): HasMany
    {
        return $this->hasMany(Room::class);
    }

    public function bookings(): HasMany
    {
        return $this->hasMany(Booking::class);
    }

    public function subscriptions(): HasMany
    {
        return $this->hasMany(Subscription::class);
    }

    public function activeSubscription(): ?Subscription
    {
        return $this->subscriptions()
            ->where('status', SubscriptionStatus::Active)
            ->where(fn (Builder $query) => $query->whereNull('ends_at')->orWhere('ends_at', '>=', now()))
            ->with('plan')
            ->latest()
            ->first();
    }

    public function latestSubscription(): ?Subscription
    {
        return $this->subscriptions()->with('plan')->latest()->first();
    }

    public function subscriptionPayments(): HasMany
    {
        return $this->hasMany(SubscriptionPayment::class);
    }

    public function staffCount(): int
    {
        return $this->users()->count();
    }

    public function hasReachedLimit(string $resource, int $additional = 1): bool
    {
        $plan = $this->activeSubscription()?->plan;

        if (! $plan) {
            return true;
        }

        $limit = match ($resource) {
            'properties' => $plan->property_limit,
            'rooms' => $plan->room_limit,
            'staff' => $plan->staff_limit,
            default => null,
        };

        if ($limit === null) {
            return false;
        }

        $current = match ($resource) {
            'properties' => $this->properties()->count(),
            'rooms' => $this->rooms()->count(),
            'staff' => $this->users()->count(),
        };

        return ($current + $additional) > $limit;
    }

    public function scopeApproved(Builder $query): Builder
    {
        return $query->where('status', BusinessStatus::Approved);
    }

    public function isApproved(): bool
    {
        return $this->status === BusinessStatus::Approved;
    }

    public function isSuspended(): bool
    {
        return $this->status === BusinessStatus::Suspended;
    }

    public function coverUrl(): ?string
    {
        return $this->cover_path
            ? Storage::disk('public')->url($this->cover_path)
            : null;
    }

    public function logoUrl(): ?string
    {
        return $this->logo_path
            ? Storage::disk('public')->url($this->logo_path)
            : null;
    }

    public function bankDetails(): array
    {
        return [
            'bank_name' => $this->bank_name ?: PlatformSetting::get('bank_name', 'First National Bank'),
            'account_name' => $this->bank_account_name ?: PlatformSetting::get('bank_account_name', 'BookStay Escrow'),
            'account_number' => $this->bank_account_number ?: PlatformSetting::get('bank_account_number', '6201 4455 8890'),
            'instructions' => $this->payment_instructions ?: PlatformSetting::get(
                'payment_instructions',
                'Use your booking reference as the payment reference. Upload proof of payment after transferring.'
            ),
        ];
    }

    public function initials(): string
    {
        return Str::upper(Str::substr($this->name, 0, 2));
    }
}
