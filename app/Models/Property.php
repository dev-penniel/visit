<?php

namespace App\Models;

use App\Enums\PropertyType;
use Illuminate\Database\Eloquent\Attributes\Fillable;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\HasMany;
use Illuminate\Database\Eloquent\SoftDeletes;
use Illuminate\Support\Facades\Storage;
use Illuminate\Support\Str;

/**
 * @property int $id
 * @property int $business_id
 * @property string $name
 * @property string $slug
 * @property PropertyType $type
 * @property string|null $city
 * @property bool $is_active
 * @property array|null $images
 * @property Business $business
 */
#[Fillable([
    'business_id', 'name', 'slug', 'type', 'description', 'address', 'city', 'country',
    'phone', 'email', 'amenities', 'images', 'house_rules', 'cancellation_policy',
    'check_in_time', 'check_out_time', 'latitude', 'longitude', 'is_active', 'is_featured',
    'rating', 'reviews_count', 'free_cancellation_days',
])]
class Property extends Model
{
    use HasFactory, SoftDeletes;

    protected static function booted(): void
    {
        static::creating(function (Property $property) {
            $property->slug ??= static::uniqueSlug($property->name);
        });
    }

    protected function casts(): array
    {
        return [
            'type' => PropertyType::class,
            'amenities' => 'array',
            'images' => 'array',
            'is_active' => 'boolean',
            'is_featured' => 'boolean',
            'rating' => 'decimal:1',
        ];
    }

    public function getRouteKeyName(): string
    {
        return 'slug';
    }

    public function business(): BelongsTo
    {
        return $this->belongsTo(Business::class);
    }

    public function rooms(): HasMany
    {
        return $this->hasMany(Room::class);
    }

    public function roomCategories(): HasMany
    {
        return $this->hasMany(RoomCategory::class);
    }

    public function bookings(): HasMany
    {
        return $this->hasMany(Booking::class);
    }

    public function scopeActive(Builder $query): Builder
    {
        return $query->where('is_active', true);
    }

    public function scopeVisible(Builder $query): Builder
    {
        return $query->active()->whereHas('business', fn (Builder $business) => $business->approved());
    }

    public static function uniqueSlug(string $name): string
    {
        $base = Str::slug($name);
        $slug = $base;
        $counter = 2;

        while (static::withTrashed()->where('slug', $slug)->exists()) {
            $slug = $base.'-'.$counter++;
        }

        return $slug;
    }

    /**
     * @return array<int, string>
     */
    public function gallery(): array
    {
        $images = array_values(array_filter($this->images ?? []));

        if ($images === []) {
            return [asset('images/property-placeholder.svg')];
        }

        return array_map(fn (string $image) => str_starts_with($image, 'http')
            ? $image
            : Storage::disk('public')->url($image), $images);
    }

    public function coverImage(): string
    {
        return $this->gallery()[0];
    }

    public function nightlyRateFrom(): ?float
    {
        $min = $this->rooms()->where('is_active', true)->min('price_per_night');

        return $min !== null ? (float) $min : null;
    }

    public function locationLabel(): string
    {
        return collect([$this->city, $this->country])->filter()->implode(', ') ?: 'Location to be confirmed';
    }
}
