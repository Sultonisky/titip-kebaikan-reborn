<?php

namespace App\Models;

use Database\Factories\PaymentDetailFactory;
use Illuminate\Database\Eloquent\Attributes\Fillable;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

#[Fillable([
    'donation_id',
    'payment_type',
    'bank',
    'va_number',
    'qr_code_url',
    'expiry_time',
    'transaction_status',
])]
class PaymentDetail extends Model
{
    /** @use HasFactory<PaymentDetailFactory> */
    use HasFactory;

    public function donation(): BelongsTo
    {
        return $this->belongsTo(Donation::class);
    }

    protected function casts(): array
    {
        return [
            'expiry_time' => 'datetime',
        ];
    }
}
