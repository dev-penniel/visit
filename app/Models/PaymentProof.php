<?php

namespace App\Models;

use App\Enums\PaymentStatus;
use Illuminate\Database\Eloquent\Attributes\Fillable;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Support\Facades\Storage;

/**
 * @property int $id
 * @property int $booking_id
 * @property PaymentStatus $status
 * @property string $path
 */
#[Fillable([
    'booking_id', 'business_id', 'uploaded_by', 'path', 'original_name', 'mime_type',
    'size', 'amount', 'reference', 'status', 'rejection_reason', 'reviewed_by', 'reviewed_at',
])]
class PaymentProof extends Model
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

    public function booking(): BelongsTo
    {
        return $this->belongsTo(Booking::class);
    }

    public function business(): BelongsTo
    {
        return $this->belongsTo(Business::class);
    }

    public function uploader(): BelongsTo
    {
        return $this->belongsTo(User::class, 'uploaded_by');
    }

    public function reviewer(): BelongsTo
    {
        return $this->belongsTo(User::class, 'reviewed_by');
    }

    public function existsOnDisk(): bool
    {
        return Storage::disk('local')->exists($this->path);
    }

    public function isPreviewableImage(): bool
    {
        return in_array($this->mime_type, ['image/jpeg', 'image/png', 'image/webp'], true);
    }

    public function downloadUrl(): string
    {
        return route('bookings.proof', [$this->booking, $this]);
    }
}
