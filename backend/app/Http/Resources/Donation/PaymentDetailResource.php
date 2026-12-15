<?php

namespace App\Http\Resources\Donation;

use App\Models\PaymentDetail;
use Illuminate\Http\Request;
use Illuminate\Http\Resources\Json\JsonResource;

/** @mixin PaymentDetail */
class PaymentDetailResource extends JsonResource
{
    /** @return array<string, mixed> */
    public function toArray(Request $request): array
    {
        return [
            'payment_type' => $this->payment_type,
            'bank' => $this->bank,
            'va_number' => $this->va_number,
            'qr_code_url' => $this->qr_code_url,
            'expiry_time' => $this->expiry_time,
            'transaction_status' => $this->transaction_status,
        ];
    }
}
