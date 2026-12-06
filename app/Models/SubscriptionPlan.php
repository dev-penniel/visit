<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Attributes\Fillable;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\HasMany;

/**
 * @property int $id
 * @property string $name
 * @property string $slug
 * @property string $monthly_price
 * @property string $annual_price
 * @property int|null $property_limit
 * @property int|null $room_limit
 * @property int|null $staff_limit
 * @property array|null $features
 */
#[Fillable([
    'name', 'slug', 'description', 'monthly_price', 'annual_price', 'property_limit',
    'room_limit', 'staff_limit', 'features', 'is_active', 'is_featured', 'sort_order',
])]
class SubscriptionPlan extends Model
{
    use HasFactory;

    protected function casts(): array
    {
        return [
            'features' => 'array',
            'is_active' => 'boolean',
            'is_featured' => 'boolean',
            'monthly_price' => 'decimal:2',
            'annual_price' => 'decimal:2',
        ];
    }

    public function subscriptions(): HasMany
    {
        return $this->hasMany(Subscription::class);
    }

    public function priceFor(string $cycle): float
    {
        return (float) ($cycle === 'annual' ? $this->annual_price : $this->monthly_price);
    }

    public function limitLabel(?int $limit): string
    {
        return $limit === null ? 'Unlimited' : (string) $limit;
    }

    public function savingsPercentage(): int
    {
        $monthlyYearly = (float) $this->monthly_price * 12;

        if ($monthlyYearly <= 0 || (float) $this->annual_price >= $monthlyYearly) {
            return 0;
        }

        return (int) round((($monthlyYearly - (float) $this->annual_price) / $monthlyYearly) * 100);
    }
}
