<?php

namespace Database\Factories;

use App\Enums\CurrencyEnum;
use App\Enums\WalletStatusEnum;
use App\Models\Wallet;
use App\Models\User;
use Illuminate\Database\Eloquent\Factories\Factory;

/**
 * @extends \Illuminate\Database\Eloquent\Factories\Factory<\App\Models\Wallet>
 */
class WalletFactory extends Factory
{
    protected $model = Wallet::class;

    /**
     * Define the model's default state.
     *
     * @return array<string, mixed>
     */
    public function definition(): array
    {
        return [
            'user_id' => User::factory(),
            'currency' => CurrencyEnum::TRY,
            'balance' => fake()->randomFloat(2, 0, 100000),
            'status' => WalletStatusEnum::ACTIVE,
            'block_reason' => null,
        ];
    }

    /**
     * Indicate that the wallet is blocked.
     */
    public function blocked(string $reason = 'Suspicious activity'): static
    {
        return $this->state(fn (array $attributes) => [
            'status' => WalletStatusEnum::BLOCKED,
            'block_reason' => $reason,
        ]);
    }

    /**
     * Indicate that the wallet has a specific balance.
     */
    public function withBalance(float $balance): static
    {
        return $this->state(fn (array $attributes) => [
            'balance' => $balance,
        ]);
    }
}
