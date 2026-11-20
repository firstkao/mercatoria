<?php

namespace Database\Factories;

use App\Models\Order;
use App\Models\User;
use Illuminate\Database\Eloquent\Factories\Factory;

/**
 * @extends Factory<Order>
 */
class OrderFactory extends Factory
{
    public function definition(): array
    {
        return [
            'user_id' => User::factory(),
            // Format baru MER-{4 digit}; range 9xxx supaya tidak tabrakan dengan
            // counter global order_sequences yang mulai dari 0001 di tiap test.
            'no_order' => 'MER-'.str_pad((string) fake()->unique()->numberBetween(9001, 9999), 4, '0', STR_PAD_LEFT),
            'status' => 'menunggu_pembayaran',
            'scheme' => 'fp',
            'platform' => 'toco',
            'payment_method' => 'bca',
            'subtotal' => 255000,
            'discount_type' => null,
            'discount_amount' => 0,
            'coin_spent' => 0,
            'user_voucher_id' => null,
            'total' => 255000,
            'fee_qris' => 0,
            'tagihan_web' => 255000,
            'estimasi_co_marketplace' => null,
            'fee_co_marketplace' => null,
            'customer_note' => null,
            'payment_deadline_at' => now()->addHours(24),
        ];
    }
}
