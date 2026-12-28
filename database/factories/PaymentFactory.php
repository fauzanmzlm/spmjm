<?php

namespace Database\Factories;

use App\Models\Payment;
use App\Models\TpcCertificateApplication;
use Illuminate\Database\Eloquent\Factories\Factory;

/**
 * An unpaid RM50 bill.
 *
 * @extends Factory<Payment>
 */
class PaymentFactory extends Factory
{
    /**
     * @return array<string, mixed>
     */
    public function definition(): array
    {
        return [
            'payable_type' => TpcCertificateApplication::class,
            'payable_id' => TpcCertificateApplication::factory(),
            'code' => 'TPC-PROSES',
            'description' => 'Yuran pemprosesan permohonan TPC',
            'amount_sen' => 5000,
            'bill_no' => fake()->unique()->numerify('BIL-2025-####'),
        ];
    }

    public function paid(): static
    {
        return $this->state(fn (): array => [
            'receipt_no' => fake()->unique()->numerify('RST-2025-####'),
            'channel' => Payment::CHANNEL_SIMULATION,
            'paid_at' => now(),
        ]);
    }
}
