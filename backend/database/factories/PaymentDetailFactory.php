<?php

namespace Database\Factories;

use App\Models\Donation;
use App\Models\PaymentDetail;
use Illuminate\Database\Eloquent\Factories\Factory;

/** @extends Factory<PaymentDetail> */
class PaymentDetailFactory extends Factory
{
    protected $model = PaymentDetail::class;

    public function definition(): array
    {
        return [
            'donation_id' => Donation::factory(),
            'payment_type' => 'bank_transfer',
            'bank' => 'bsi',
            'va_number' => $this->faker->numerify('##########'),
            'qr_code_url' => null,
            'expiry_time' => now()->addDay(),
            'transaction_status' => 'pending',
        ];
    }

    public function qris(): static
    {
        return $this->state([
            'payment_type' => 'qris',
            'bank' => null,
            'va_number' => null,
            'qr_code_url' => 'https://example.com/sample-qr.png',
        ]);
    }
}
