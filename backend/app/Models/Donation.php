<?php

namespace App\Models;

use App\Enums\DonationStatus;
use App\Enums\DonationType;
use Database\Factories\DonationFactory;
use Illuminate\Database\Eloquent\Attributes\Fillable;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\HasOne;
use Illuminate\Support\Str;

#[Fillable([
    'campaign_id',
    'donor_id',
    'order_id',
    'no_ref',
    'amount',
    'type',
    'message',
    'status',
    'is_anonymous',
    'agreement_accepted',
    'agreement_accepted_at',
])]
class Donation extends Model
{
    /** @use HasFactory<DonationFactory> */
    use HasFactory;

    public function campaign(): BelongsTo
    {
        return $this->belongsTo(Campaign::class);
    }

    public function donor(): BelongsTo
    {
        return $this->belongsTo(Donor::class);
    }

    public function paymentDetail(): HasOne
    {
        return $this->hasOne(PaymentDetail::class);
    }

    /**
     * Generate a unique order ID.
     * Format: TKAT-{PREFIX}-YYYYMMDD-RANDOM10
     */
    public static function generateOrderId(?string $categorySlug = null): string
    {
        $prefix = match ($categorySlug) {
            'santunan' => 'TKAT-S',
            'pembangunan' => 'TKAT-P',
            default => 'TKAT',
        };

        do {
            $orderId = $prefix.'-'.now()->format('Ymd').'-'.strtoupper(Str::random(10));
        } while (self::where('order_id', $orderId)->exists());

        return $orderId;
    }

    /**
     * Generate a unique internal reference number.
     * Format: ymdHis + 3 random digits
     */
    public static function generateNoRef(): string
    {
        do {
            $noRef = now()->format('ymdHis').random_int(100, 999);
        } while (self::where('no_ref', $noRef)->exists());

        return $noRef;
    }

    protected function casts(): array
    {
        return [
            'amount' => 'decimal:2',
            'type' => DonationType::class,
            'status' => DonationStatus::class,
            'is_anonymous' => 'boolean',
            'agreement_accepted' => 'boolean',
            'agreement_accepted_at' => 'datetime',
        ];
    }
}
