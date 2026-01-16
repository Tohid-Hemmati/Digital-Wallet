<?php

namespace Tests\Unit\Rules;

use App\Models\User;
use App\Models\Wallet;
use App\Rules\MaxTransfersPerHour;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\Redis;
use Illuminate\Support\Facades\Validator;
use Tests\TestCase;

class MaxTransfersPerHourTest extends TestCase
{
    use RefreshDatabase;

    protected function setUp(): void
    {
        parent::setUp();
        Redis::flushdb();
    }

    public function test_passes_when_under_max_transfers(): void
    {
        $user = User::factory()->create();
        $fromWallet = Wallet::factory()->create(['user_id' => $user->id]);
        $toWallet = Wallet::factory()->create();

        $rule = new MaxTransfersPerHour();
        
        request()->merge([
            'from_wallet_id' => $fromWallet->id,
            'to_wallet_id' => $toWallet->id,
        ]);
        
        $validator = Validator::make(
            ['amount' => 100.00],
            ['amount' => [$rule]]
        );

        $this->assertFalse($validator->fails());
    }

    public function test_fails_when_max_transfers_exceeded(): void
    {
        $user = User::factory()->create();
        $fromWallet = Wallet::factory()->create(['user_id' => $user->id]);
        $toWallet = Wallet::factory()->create();

        // Simulate 3 transfers in the last hour
        $oneHourAgo = now()->subHour()->timestamp;
        $now = now()->timestamp;
        $key = "user:{$user->id}:transfers:hourly:{$toWallet->user_id}";
        
        for ($i = 0; $i < 3; $i++) {
            Redis::zadd($key, $now - (60 * (3 - $i)), "transfer_{$i}");
        }

        $rule = new MaxTransfersPerHour();
        
        request()->merge([
            'from_wallet_id' => $fromWallet->id,
            'to_wallet_id' => $toWallet->id,
        ]);
        
        $validator = Validator::make(
            ['amount' => 100.00],
            ['amount' => [$rule]]
        );

        $this->assertTrue($validator->fails());
        $this->assertStringContainsString('Maximum 3 transfers', $validator->errors()->first('amount'));
    }
}
