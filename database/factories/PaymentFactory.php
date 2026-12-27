<?php

namespace Database\Factories;

use App\Models\Order;
use App\Models\Payment;
use Illuminate\Database\Eloquent\Factories\Factory;

/**
 * @extends Factory<Payment>
 */
class PaymentFactory extends Factory
{
    public function definition(): array
    {
        return [
            'order_id' => Order::factory(),
            'type' => Payment::TYPE_FULL,
            'method' => 'bca',
            'amount' => 0,
            'file_path' => 'payment-proofs/test.jpg',
            'status' => Payment::STATUS_PENDING,
            'verified_by' => null,
            'verified_at' => null,
            'reject_reason' => null,
            'uploaded_at' => now(),
        ];
    }

    public function configure(): static
    {
        return $this->afterCreating(function (Payment $payment) {
            if ($payment->amount == 0 && $payment->order) {
                $payment->update(['amount' => $payment->order->tagihan_web ?? 0]);
            }
        });
    }
}
