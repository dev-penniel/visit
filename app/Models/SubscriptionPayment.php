<?php

namespace App\Models;

use App\Enums\PaymentStatus;
use Illuminate\Database\Eloquent\Attributes\Fillable;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Support\Facades\Storage;
use Illuminate\Support\Str;

/**
 * @property int $id
 * @property string $reference
 * @property PaymentStatus $status
 * @property string $proof_path
 */
#[Fillable([
    'subscription_id', 'business_id', 'reference', 'amount', 'method', 'proof_path',
    'original_name', 'mime_type', 'size', 'status', 'rejection_reason', 'reviewed_by', 'reviewed_at',
])]
class SubscriptionPayment extends Model
{
    use HasFactory;

    protected function casts(): array
    {
        return [
            'status' => PaymentStatus::class,
            'reviewed_at' => 'datetime',
            'amount' => 'decimal:2',
        ];
    }

    public function subscription(): BelongsTo
    {
        return $this->belongsTo(Subscription::class);
    }

    public function business(): BelongsTo
    {
        return $this->belongsTo(Business::class);
    }

    public function reviewer(): BelongsTo
    {
        return $this->belongsTo(User::class, 'reviewed_by');
    }

    public static function generateReference(): string
    {
        do {
            $reference = 'SUB-'.now()->format('y').'-'.Str::upper(Str::random(6));
        } while (static::where('reference', $reference)->exists());

        return $reference;
    }

    public function downloadUrl(): string
    {
        return route('partner.subscription.payments.proof', $this);
    }

    public function fileExists(): bool
    {
        return Storage::disk('local')->exists($this->proof_path);
    }
}
