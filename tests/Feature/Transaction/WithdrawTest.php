<?php

namespace Tests\Feature\Transaction;

use App\Models\User;
use App\Models\Wallet;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

class WithdrawTest extends TestCase
{
    use RefreshDatabase;

    public function test_user_can_withdraw_funds(): void
    {
        $user = User::factory()->create();
        $wallet = Wallet::factory()->create([
            'user_id' => $user->id,
            'balance' => 1000.00,
        ]);

        $response = $this->actingAs($user, 'sanctum')
            ->postJson('/api/v1/transactions/withdraw', [
                'wallet_id' => $wallet->id,
                'amount' => 500.00,
                'currency' => 'TRY',
            ]);

        $response->assertStatus(201)
            ->assertJsonStructure(['success', 'data']);

        $wallet->refresh();
        $this->assertEquals(498.00, (float) $wallet->balance);
    }

    public function test_withdraw_fails_with_insufficient_balance(): void
    {
        $user = User::factory()->create();
        $wallet = Wallet::factory()->create([
            'user_id' => $user->id,
            'balance' => 100.00,
        ]);

        $response = $this->actingAs($user, 'sanctum')
            ->postJson('/api/v1/transactions/withdraw', [
                'wallet_id' => $wallet->id,
                'amount' => 500.00,
                'currency' => 'TRY',
            ]);

        $response->assertStatus(422)
            ->assertJson(['success' => false]);
    }

    public function test_withdraw_fails_when_wallet_is_blocked(): void
    {
        $user = User::factory()->create();
        $wallet = Wallet::factory()->blocked('Suspicious activity')->create([
            'user_id' => $user->id,
            'balance' => 1000.00,
        ]);

        $response = $this->actingAs($user, 'sanctum')
            ->postJson('/api/v1/transactions/withdraw', [
                'wallet_id' => $wallet->id,
                'amount' => 500.00,
                'currency' => 'TRY',
            ]);

        $response->assertStatus(422)
            ->assertJsonValidationErrors(['wallet_id']);
    }

    public function test_withdraw_requires_authentication(): void
    {
        $wallet = Wallet::factory()->create(['balance' => 1000.00]);

        $response = $this->postJson('/api/v1/transactions/withdraw', [
            'wallet_id' => $wallet->id,
            'amount' => 500.00,
            'currency' => 'TRY',
        ]);

        $response->assertStatus(401);
    }
}
