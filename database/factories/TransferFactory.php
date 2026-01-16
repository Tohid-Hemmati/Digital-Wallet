<?php

namespace Database\Factories;

use App\Models\Transfer;
use App\Models\Wallet;
use App\Models\Transaction;
use Illuminate\Database\Eloquent\Factories\Factory;

/**
 * @extends \Illuminate\Database\Eloquent\Factories\Factory<\App\Models\Transfer>
 */
class TransferFactory extends Factory
{
    protected $model = Transfer::class;

    /**
     * Define the model's default state.
     *
     * @return array<string, mixed>
     */
    public function definition(): array
    {
        return [
            'from_wallet_id' => Wallet::factory(),
            'to_wallet_id' => Wallet::factory(),
            'transaction_id' => Transaction::factory(),
            'amount' => fake()->randomFloat(2, 10, 1000),
            'fee' => fake()->randomFloat(2, 0, 50),
            'status' => 'completed',
        ];
    }
}
