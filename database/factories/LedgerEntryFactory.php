<?php

namespace Database\Factories;

use App\Enums\LedgerEntryType;
use App\Models\LedgerEntry;
use App\Models\User;
use Illuminate\Database\Eloquent\Factories\Factory;

/**
 * @extends Factory<LedgerEntry>
 */
class LedgerEntryFactory extends Factory
{
    public function definition(): array
    {
        return [
            'payee_id' => User::factory(),
            'type' => LedgerEntryType::JobEarning,
            'amount' => fake()->randomFloat(2, 20, 300),
            'description' => 'Job payment',
            'available_at' => now()->subDay(),
        ];
    }

    /**
     * Still in its holding period.
     */
    public function pending(): static
    {
        return $this->state(fn () => ['available_at' => now()->addDays(3)]);
    }
}
