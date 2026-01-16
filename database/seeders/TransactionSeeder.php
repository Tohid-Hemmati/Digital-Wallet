<?php

namespace Database\Seeders;

use App\Models\Transaction;
use App\Models\Transfer;
use App\Models\Wallet;
use App\Enums\TransactionTypeEnum;
use App\Enums\TransactionStatusEnum;
use Illuminate\Database\Seeder;

class TransactionSeeder extends Seeder
{
    public function run(): void
    {
        $wallets = Wallet::all();

        foreach ($wallets->take(20) as $wallet) {
            Transaction::factory()->create([
                'wallet_id' => $wallet->id,
                'transaction_type' => TransactionTypeEnum::DEPOSIT,
                'amount' => fake()->randomFloat(2, 100, 5000),
                'currency' => $wallet->currency,
                'status' => TransactionStatusEnum::COMPLETED,
            ]);
        }

        foreach ($wallets->take(10) as $wallet) {
            Transaction::factory()->create([
                'wallet_id' => $wallet->id,
                'transaction_type' => TransactionTypeEnum::WITHDRAWAL,
                'amount' => fake()->randomFloat(2, 50, 2000),
                'currency' => $wallet->currency,
                'status' => TransactionStatusEnum::COMPLETED,
            ]);
        }

        for ($i = 0; $i < 15; $i++) {
            $fromWallet = $wallets->random();
            $toWallet = $wallets->where('id', '!=', $fromWallet->id)
                ->where('currency', $fromWallet->currency)
                ->random();

            $amount = fake()->randomFloat(2, 10, 1000);
            $fee = $this->calculateFee($amount);

            $transaction = Transaction::factory()->create([
                'wallet_id' => $fromWallet->id,
                'transaction_type' => TransactionTypeEnum::TRANSFER,
                'amount' => $amount,
                'fee' => $fee,
                'currency' => $fromWallet->currency,
                'status' => TransactionStatusEnum::COMPLETED,
            ]);

            Transfer::create([
                'from_wallet_id' => $fromWallet->id,
                'to_wallet_id' => $toWallet->id,
                'transaction_id' => $transaction->id,
                'amount' => $amount,
                'fee' => $fee,
                'status' => 'completed',
            ]);
        }

        foreach ($wallets->take(3) as $wallet) {
            Transaction::factory()->create([
                'wallet_id' => $wallet->id,
                'transaction_type' => TransactionTypeEnum::TRANSFER,
                'amount' => fake()->randomFloat(2, 5000, 10000),
                'currency' => $wallet->currency,
                'status' => TransactionStatusEnum::PENDING_REVIEW,
            ]);
        }
    }

    private function calculateFee(float $amount): float
    {
        if ($amount <= 1000) {
            return 2.00;
        } elseif ($amount <= 10000) {
            return round($amount * 0.005, 2);
        } else {
            $remainder = $amount - 1000;
            return round(2.00 + ($remainder * 0.003), 2);
        }
    }
}
