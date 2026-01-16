<?php

namespace Database\Seeders;

use App\Models\User;
use App\Models\Wallet;
use App\Enums\CurrencyEnum;
use App\Enums\WalletStatusEnum;
use Illuminate\Database\Seeder;

class WalletSeeder extends Seeder
{
    public function run(): void
    {
        $users = User::all();

        foreach ($users as $user) {
            foreach (CurrencyEnum::cases() as $currency) {
                Wallet::create([
                    'user_id' => $user->id,
                    'currency' => $currency,
                    'balance' => fake()->randomFloat(2, 0, 10000),
                    'status' => WalletStatusEnum::ACTIVE,
                ]);
            }
        }

        Wallet::whereIn('user_id', $users->take(2)->pluck('id'))
            ->where('currency', CurrencyEnum::TRY)
            ->update([
                'status' => WalletStatusEnum::BLOCKED,
                'block_reason' => 'Demo: Suspicious activity detected',
            ]);
    }
}
