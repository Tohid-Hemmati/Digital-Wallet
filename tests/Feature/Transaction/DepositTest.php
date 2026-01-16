<?php

namespace Tests\Feature\Transaction;

use App\Models\User;
use App\Models\Wallet;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

class DepositTest extends TestCase
{
    use RefreshDatabase;

    public function test_user_can_deposit_funds(): void
    {
        $user = User::factory()->create();
        $wallet = Wallet::factory()->create([
            'user_id' => $user->id,
            'balance' => 100.00,
        ]);

        $response = $this->actingAs($user, 'sanctum')
            ->postJson('/api/v1/transactions/deposit', [
                'wallet_id' => $wallet->id,
                'amount' => 500.00,
                'currency' => 'TRY',
            ]);

        $response->assertStatus(201)
            ->assertJsonStructure(['success', 'data']);

        $wallet->refresh();
        $this->assertEquals(600.00, (float) $wallet->balance);
    }

    public function test_deposit_fails_with_invalid_wallet(): void
    {
        $user = User::factory()->create();

        $response = $this->actingAs($user, 'sanctum')
            ->postJson('/api/v1/transactions/deposit', [
                'wallet_id' => 'non-existent-uuid',
                'amount' => 500.00,
                'currency' => 'TRY',
            ]);

        $response->assertStatus(422)
            ->assertJsonValidationErrors(['wallet_id']);
    }

    public function test_deposit_requires_authentication(): void
    {
        $wallet = Wallet::factory()->create();

        $response = $this->postJson('/api/v1/transactions/deposit', [
            'wallet_id' => $wallet->id,
            'amount' => 500.00,
            'currency' => 'TRY',
        ]);

        $response->assertStatus(401);
    }
}
