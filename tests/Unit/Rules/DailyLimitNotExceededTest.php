<?php

namespace Tests\Unit\Rules;

use App\Models\User;
use App\Models\Wallet;
use App\Rules\DailyLimitNotExceeded;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\Redis;
use Illuminate\Support\Facades\Validator;
use Tests\TestCase;

class DailyLimitNotExceededTest extends TestCase
{
    use RefreshDatabase;

    protected function setUp(): void
    {
        parent::setUp();
        Redis::flushdb();
    }

    public function test_passes_when_daily_limit_not_exceeded(): void
    {
        $user = User::factory()->create();
        $wallet = Wallet::factory()->create([
            'user_id' => $user->id,
            'balance' => 10000.00,
        ]);

        $rule = new DailyLimitNotExceeded();
        
        request()->merge(['from_wallet_id' => $wallet->id]);
        
        $validator = Validator::make(
            ['amount' => 1000.00],
            ['amount' => [$rule]]
        );

        $this->assertFalse($validator->fails());
    }

    public function test_fails_when_daily_limit_exceeded(): void
    {
        $user = User::factory()->create();
        $wallet = Wallet::factory()->create([
            'user_id' => $user->id,
            'balance' => 100000.00,
        ]);

        $today = now()->format('Y-m-d');
        $key = "user:{$user->id}:daily_transfers:{$today}";
        Redis::set($key, 49000.00);

        $rule = new DailyLimitNotExceeded();
        
        request()->merge(['from_wallet_id' => $wallet->id]);
        
        $validator = Validator::make(
            ['amount' => 2000.00],
            ['amount' => [$rule]]
        );

        $this->assertTrue($validator->fails());
        $this->assertStringContainsString('Daily transfer limit exceeded', $validator->errors()->first('amount'));
    }

    public function test_passes_when_exactly_at_limit(): void
    {
        $user = User::factory()->create();
        $wallet = Wallet::factory()->create([
            'user_id' => $user->id,
            'balance' => 100000.00,
        ]);

        $today = now()->format('Y-m-d');
        $key = "user:{$user->id}:daily_transfers:{$today}";
        Redis::set($key, 49900.00);

        $rule = new DailyLimitNotExceeded();
        
        request()->merge(['from_wallet_id' => $wallet->id]);
        
        $validator = Validator::make(
            ['amount' => 100.00],
            ['amount' => [$rule]]
        );

        $this->assertFalse($validator->fails());
    }
}
