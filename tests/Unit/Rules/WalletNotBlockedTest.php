<?php

namespace Tests\Unit\Rules;

use App\Models\Wallet;
use App\Rules\WalletNotBlocked;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\Validator;
use Tests\TestCase;

class WalletNotBlockedTest extends TestCase
{
    use RefreshDatabase;

    public function test_passes_when_wallet_is_active(): void
    {
        $wallet = Wallet::factory()->create(['status' => \App\Enums\WalletStatusEnum::ACTIVE]);
        $rule = new WalletNotBlocked($wallet->id);
        
        $validator = Validator::make(
            ['from_wallet_id' => $wallet->id],
            ['from_wallet_id' => [$rule]]
        );

        $this->assertFalse($validator->fails());
    }

    public function test_fails_when_wallet_is_blocked(): void
    {
        $wallet = Wallet::factory()->blocked('Suspicious activity')->create();
        $rule = new WalletNotBlocked($wallet->id);
        
        $validator = Validator::make(
            ['from_wallet_id' => $wallet->id],
            ['from_wallet_id' => [$rule]]
        );

        $this->assertTrue($validator->fails());
        $this->assertStringContainsString('blocked', $validator->errors()->first('from_wallet_id'));
    }

    public function test_passes_when_wallet_not_found(): void
    {
        $rule = new WalletNotBlocked('non-existent-uuid');
        
        $validator = Validator::make(
            ['from_wallet_id' => 'non-existent-uuid'],
            ['from_wallet_id' => [$rule]]
        );

        $this->assertFalse($validator->fails());
    }
}
