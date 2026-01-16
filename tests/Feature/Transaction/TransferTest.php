<?php

namespace Tests\Feature\Transaction;

use App\Models\Transaction;
use App\Models\Transfer;
use App\Models\User;
use App\Models\Wallet;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\Redis;
use Tests\TestCase;

class TransferTest extends TestCase
{
    use RefreshDatabase;

    protected function setUp(): void
    {
        parent::setUp();
        Redis::flushdb();
    }

    public function test_user_can_transfer_funds_successfully(): void
    {
        $user = User::factory()->create();
        $fromWallet = Wallet::factory()->create([
            'user_id' => $user->id,
            'balance' => 1000.00,
        ]);
        $toWallet = Wallet::factory()->create(['balance' => 0.00]);

        $response = $this->actingAs($user, 'sanctum')
            ->postJson('/api/v1/transactions/transfer', [
                'from_wallet_id' => $fromWallet->id,
                'to_wallet_id' => $toWallet->id,
                'amount' => 100.00,
                'currency' => 'TRY',
            ]);

        $response->assertStatus(201)
            ->assertJsonStructure(['success', 'data']);

        // Verify balances updated
        $fromWallet->refresh();
        $toWallet->refresh();
        
        $this->assertEquals(898.00, (float) $fromWallet->balance);
        $this->assertEquals(100.00, (float) $toWallet->balance);
    }

    public function test_transfer_fails_with_insufficient_balance(): void
    {
        $user = User::factory()->create();
        $fromWallet = Wallet::factory()->create([
            'user_id' => $user->id,
            'balance' => 50.00,
        ]);

        $response = $this->actingAs($user, 'sanctum')
            ->postJson('/api/v1/transactions/transfer', [
                'from_wallet_id' => $fromWallet->id,
                'to_wallet_id' => Wallet::factory()->create()->id,
                'amount' => 100.00,
                'currency' => 'TRY',
            ]);

        $response->assertStatus(422)
            ->assertJson(['success' => false]);
    }

    public function test_transfer_fails_when_daily_limit_exceeded(): void
    {
        $user = User::factory()->create();
        $fromWallet = Wallet::factory()->create([
            'user_id' => $user->id,
            'balance' => 100000.00,
        ]);

        $today = now()->format('Y-m-d');
        $key = "user:{$user->id}:daily_transfers:{$today}";
        Redis::set($key, 49000.00);

        $response = $this->actingAs($user, 'sanctum')
            ->postJson('/api/v1/transactions/transfer', [
                'from_wallet_id' => $fromWallet->id,
                'to_wallet_id' => Wallet::factory()->create()->id,
                'amount' => 2000.00,
                'currency' => 'TRY',
            ]);

        $response->assertStatus(422)
            ->assertJsonValidationErrors(['amount']);
    }

    public function test_transfer_flagged_for_fraud_detection(): void
    {
        $user = User::factory()->create();
        $fromWallet = Wallet::factory()->create([
            'user_id' => $user->id,
            'balance' => 100000.00,
        ]);

        for ($i = 0; $i < 5; $i++) {
            $toWallet = Wallet::factory()->create();
            $transaction = Transaction::factory()->create([
                'wallet_id' => $fromWallet->id,
                'status' => \App\Enums\TransactionStatusEnum::COMPLETED,
            ]);
            Transfer::factory()->create([
                'from_wallet_id' => $fromWallet->id,
                'to_wallet_id' => $toWallet->id,
                'transaction_id' => $transaction->id,
                'created_at' => now()->subMinutes(30),
            ]);
        }

        $response = $this->actingAs($user, 'sanctum')
            ->postJson('/api/v1/transactions/transfer', [
                'from_wallet_id' => $fromWallet->id,
                'to_wallet_id' => Wallet::factory()->create()->id,
                'amount' => 100.00,
                'currency' => 'TRY',
            ]);

        $response->assertStatus(202);
        
        $transaction = Transaction::where('wallet_id', $fromWallet->id)
            ->where('status', \App\Enums\TransactionStatusEnum::PENDING_REVIEW)
            ->latest()
            ->first();
        
        $this->assertNotNull($transaction);
        $this->assertEquals(\App\Enums\TransactionStatusEnum::PENDING_REVIEW, $transaction->status);
    }

    public function test_transfer_fails_when_wallet_is_blocked(): void
    {
        $user = User::factory()->create();
        $fromWallet = Wallet::factory()->blocked('Suspicious activity')->create([
            'user_id' => $user->id,
            'balance' => 1000.00,
        ]);

        $response = $this->actingAs($user, 'sanctum')
            ->postJson('/api/v1/transactions/transfer', [
                'from_wallet_id' => $fromWallet->id,
                'to_wallet_id' => Wallet::factory()->create()->id,
                'amount' => 100.00,
                'currency' => 'TRY',
            ]);

        $response->assertStatus(422)
            ->assertJsonValidationErrors(['from_wallet_id']);
    }

    public function test_transfer_fails_when_transferring_to_same_wallet(): void
    {
        $user = User::factory()->create();
        $wallet = Wallet::factory()->create([
            'user_id' => $user->id,
            'balance' => 1000.00,
        ]);

        $response = $this->actingAs($user, 'sanctum')
            ->postJson('/api/v1/transactions/transfer', [
                'from_wallet_id' => $wallet->id,
                'to_wallet_id' => $wallet->id,
                'amount' => 100.00,
                'currency' => 'TRY',
            ]);

        $response->assertStatus(422)
            ->assertJsonValidationErrors(['to_wallet_id']);
    }

    public function test_transfer_requires_authentication(): void
    {
        $fromWallet = Wallet::factory()->create(['balance' => 1000.00]);
        $toWallet = Wallet::factory()->create();

        $response = $this->postJson('/api/v1/transactions/transfer', [
            'from_wallet_id' => $fromWallet->id,
            'to_wallet_id' => $toWallet->id,
            'amount' => 100.00,
            'currency' => 'TRY',
        ]);

        $response->assertStatus(401);
    }
}
