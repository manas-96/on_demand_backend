<?php

namespace Database\Factories;

use App\Enums\PayoutMethod;
use App\Enums\PayoutStatus;
use App\Models\Payout;
use App\Models\User;
use Illuminate\Database\Eloquent\Factories\Factory;

/**
 * @extends Factory<Payout>
 */
class PayoutFactory extends Factory
{
    public function definition(): array
    {
        return [
            'payee_id' => User::factory(),
            'amount' => fake()->randomFloat(2, 25, 500),
            'status' => PayoutStatus::Requested,
            'method' => PayoutMethod::Paypal,
            'destination' => ['email' => fake()->safeEmail()],
            'requested_at' => now(),
        ];
    }
}
