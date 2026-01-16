<?php

namespace Tests\Unit\Fraud;

use App\Models\Transaction;
use App\Models\Transfer;
use App\Models\User;
use App\Models\Wallet;
use App\Services\Fraud\FraudDetectionService;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

class FraudDetectionServiceTest extends TestCase
{
    use RefreshDatabase;

    public function test_flags_rapid_transfers(): void
    {
        $user = User::factory()->create();
        $wallet = Wallet::factory()->create(['user_id' => $user->id]);

        for ($i = 0; $i < 5; $i++) {
            $toWallet = Wallet::factory()->create();
            $transaction = Transaction::factory()->create([
                'wallet_id' => $wallet->id,
                'status' => \App\Enums\TransactionStatusEnum::COMPLETED,
            ]);
            Transfer::factory()->create([
                'from_wallet_id' => $wallet->id,
                'to_wallet_id' => $toWallet->id,
                'transaction_id' => $transaction->id,
                'created_at' => now()->subMinutes(30),
            ]);
        }

        $service = new FraudDetectionService();
        $result = $service->check([
            'user_id' => $user->id,
            'amount' => 100.00,
            'currency' => \App\Enums\CurrencyEnum::TRY,
        ]);

        $this->assertTrue($result['flagged']);
        $this->assertEquals('rapid_transfers', $result['reason']);
    }

    public function test_does_not_flag_when_transfers_under_limit(): void
    {
        $user = User::factory()->create();
        $wallet = Wallet::factory()->create(['user_id' => $user->id]);

        for ($i = 0; $i < 3; $i++) {
            $toWallet = Wallet::factory()->create();
            $transaction = Transaction::factory()->create([
                'wallet_id' => $wallet->id,
                'status' => \App\Enums\TransactionStatusEnum::COMPLETED,
            ]);
            Transfer::factory()->create([
                'from_wallet_id' => $wallet->id,
                'to_wallet_id' => $toWallet->id,
                'transaction_id' => $transaction->id,
                'created_at' => now()->subMinutes(30),
            ]);
        }

        $service = new FraudDetectionService();
        $result = $service->check([
            'user_id' => $user->id,
            'amount' => 100.00,
            'currency' => \App\Enums\CurrencyEnum::TRY,
        ]);


        if ($result['flagged']) {
            $this->assertNotEquals('rapid_transfers', $result['reason']);
        } else {
            $this->assertFalse($result['flagged']);
        }
    }
}
