<?php

namespace Tests\Feature\Authorization;

use App\Enums\UserRoleEnum;
use App\Models\Transaction;
use App\Models\User;
use App\Models\Wallet;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

class AuthorizationTest extends TestCase
{
    use RefreshDatabase;

    public function test_user_can_view_own_wallet(): void
    {
        $user = User::factory()->create();
        $wallet = Wallet::factory()->create(['user_id' => $user->id]);

        $response = $this->actingAs($user, 'sanctum')
            ->getJson("/api/v1/wallets/{$wallet->id}");

        $response->assertStatus(200);
    }

    public function test_user_cannot_view_other_users_wallet(): void
    {
        $user = User::factory()->create();
        $otherUser = User::factory()->create();
        $wallet = Wallet::factory()->create(['user_id' => $otherUser->id]);

        $response = $this->actingAs($user, 'sanctum')
            ->getJson("/api/v1/wallets/{$wallet->id}");

        $response->assertStatus(403);
    }

    public function test_admin_can_view_any_wallet(): void
    {
        $admin = User::factory()->admin()->create();
        $user = User::factory()->create();
        $wallet = Wallet::factory()->create(['user_id' => $user->id]);

        $response = $this->actingAs($admin, 'sanctum')
            ->getJson("/api/v1/wallets/{$wallet->id}");

        $response->assertStatus(200);
    }

    public function test_user_can_view_own_transaction(): void
    {
        $user = User::factory()->create();
        $wallet = Wallet::factory()->create(['user_id' => $user->id]);
        $transaction = Transaction::factory()->create(['wallet_id' => $wallet->id]);

        $response = $this->actingAs($user, 'sanctum')
            ->getJson("/api/v1/transactions/{$transaction->id}");

        $response->assertStatus(200);
    }

    public function test_user_cannot_view_other_users_transaction(): void
    {
        $user = User::factory()->create();
        $otherUser = User::factory()->create();
        $wallet = Wallet::factory()->create(['user_id' => $otherUser->id]);
        $transaction = Transaction::factory()->create(['wallet_id' => $wallet->id]);

        $response = $this->actingAs($user, 'sanctum')
            ->getJson("/api/v1/transactions/{$transaction->id}");

        $response->assertStatus(403);
    }

    public function test_admin_can_view_any_transaction(): void
    {
        $admin = User::factory()->admin()->create();
        $user = User::factory()->create();
        $wallet = Wallet::factory()->create(['user_id' => $user->id]);
        $transaction = Transaction::factory()->create(['wallet_id' => $wallet->id]);

        $response = $this->actingAs($admin, 'sanctum')
            ->getJson("/api/v1/transactions/{$transaction->id}");

        $response->assertStatus(200);
    }

    public function test_admin_can_access_admin_panel(): void
    {
        $admin = User::factory()->admin()->create();

        $response = $this->actingAs($admin, 'sanctum')
            ->getJson('/api/v1/admin/transactions');

        $response->assertStatus(200);
    }

    public function test_regular_user_cannot_access_admin_panel(): void
    {
        $user = User::factory()->create();

        $response = $this->actingAs($user, 'sanctum')
            ->getJson('/api/v1/admin/transactions');

        $response->assertStatus(403);
    }

    public function test_admin_can_approve_transaction(): void
    {
        $admin = User::factory()->admin()->create();
        $user = User::factory()->create();
        $wallet = Wallet::factory()->create(['user_id' => $user->id]);
        $transaction = Transaction::factory()->create([
            'wallet_id' => $wallet->id,
            'status' => \App\Enums\TransactionStatusEnum::PENDING_REVIEW,
        ]);

        $response = $this->actingAs($admin, 'sanctum')
            ->postJson("/api/v1/admin/transactions/{$transaction->id}/approve");

        $response->assertStatus(200);
    }

    public function test_regular_user_cannot_approve_transaction(): void
    {
        $user = User::factory()->create();
        $wallet = Wallet::factory()->create(['user_id' => $user->id]);
        $transaction = Transaction::factory()->create([
            'wallet_id' => $wallet->id,
            'status' => \App\Enums\TransactionStatusEnum::PENDING_REVIEW,
        ]);

        $response = $this->actingAs($user, 'sanctum')
            ->postJson("/api/v1/admin/transactions/{$transaction->id}/approve");

        $response->assertStatus(403);
    }
}
