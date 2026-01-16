<?php

namespace Database\Factories;

use App\Enums\CurrencyEnum;
use App\Enums\TransactionStatusEnum;
use App\Enums\TransactionTypeEnum;
use App\Models\Transaction;
use App\Models\Wallet;
use Illuminate\Database\Eloquent\Factories\Factory;

/**
 * @extends \Illuminate\Database\Eloquent\Factories\Factory<\App\Models\Transaction>
 */
class TransactionFactory extends Factory
{
    protected $model = Transaction::class;

    /**
     * Define the model's default state.
     *
     * @return array<string, mixed>
     */
    public function definition(): array
    {
        return [
            'wallet_id' => Wallet::factory(),
            'transaction_type' => fake()->randomElement(TransactionTypeEnum::cases()),
            'amount' => fake()->randomFloat(2, 10, 10000),
            'fee' => fake()->randomFloat(2, 0, 100),
            'currency' => fake()->randomElement(CurrencyEnum::cases()),
            'status' => fake()->randomElement(TransactionStatusEnum::cases()),
            'related_transaction_id' => null,
            'description' => fake()->optional()->sentence(),
            'metadata' => null,
            'idempotency_key' => fake()->optional()->uuid(),
            'reviewed_by' => null,
            'reviewed_at' => null,
        ];
    }
}
