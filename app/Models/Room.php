<?php

namespace App\Models;

use Carbon\CarbonInterface;
use Illuminate\Database\Eloquent\Attributes\Fillable;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\HasMany;
use Illuminate\Database\Eloquent\SoftDeletes;
use Illuminate\Support\Facades\Storage;

/**
 * @property int $id
 * @property int $business_id
 * @property int $property_id
 * @property string $name
 * @property int $max_adults
 * @property int $max_children
 * @property string $price_per_night
 * @property bool $is_active
 */
#[Fillable([
    'business_id', 'property_id', 'room_category_id', 'name', 'room_number', 'description',
    'max_adults', 'max_children', 'beds', 'price_per_night', 'images', 'facilities', 'is_active',
])]
class Room extends Model
{
    use HasFactory, SoftDeletes;

    protected function casts(): array
    {
        return [
            'images' => 'array',
            'facilities' => 'array',
            'is_active' => 'boolean',
            'price_per_night' => 'decimal:2',
        ];
    }

    public function business(): BelongsTo
    {
        return $this->belongsTo(Business::class);
    }

    public function property(): BelongsTo
    {
        return $this->belongsTo(Property::class);
    }

    public function category(): BelongsTo
    {
        return $this->belongsTo(RoomCategory::class, 'room_category_id');
    }

    public function rates(): HasMany
    {
        return $this->hasMany(RoomRate::class);
    }

    public function blocks(): HasMany
    {
        return $this->hasMany(RoomBlock::class);
    }

    public function bookings(): HasMany
    {
        return $this->hasMany(Booking::class);
    }

    public function scopeActive(Builder $query): Builder
    {
        return $query->where('is_active', true);
    }

    public function totalCapacity(): int
    {
        return $this->max_adults + $this->max_children;
    }

    public function coverImage(): ?string
    {
        $images = array_values(array_filter($this->images ?? []));
        $image = $images[0] ?? null;

        if ($image === null) {
            return null;
        }

        return str_starts_with($image, 'http') ? $image : Storage::disk('public')->url($image);
    }

    public function priceForDate(CarbonInterface $date): float
    {
        $rate = $this->rates
            ->first(fn (RoomRate $rate) => $date->betweenIncluded($rate->starts_on, $rate->ends_on));

        return (float) ($rate?->price_per_night ?? $this->price_per_night);
    }
}
