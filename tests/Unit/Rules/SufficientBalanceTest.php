<?php

namespace Tests\Unit\Rules;

use App\Models\Wallet;
use App\Rules\SufficientBalance;
use App\Services\Fee\FeeCalculationService;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\Validator;
use Tests\TestCase;

class SufficientBalanceTest extends TestCase
{
    use RefreshDatabase;

    public function test_fails_when_balance_insufficient(): void
    {
        $wallet = Wallet::factory()->create(['balance' => 100.00]);
        $rule = new SufficientBalance($wallet->id);
        
        $validator = Validator::make(
            ['amount' => 150.00],
            ['amount' => [$rule]]
        );

        $this->assertTrue($validator->fails());
        $this->assertStringContainsString('Insufficient balance', $validator->errors()->first('amount'));
    }

    public function test_passes_when_balance_sufficient(): void
    {
        $wallet = Wallet::factory()->create(['balance' => 1000.00]);
        $rule = new SufficientBalance($wallet->id);
        
        $validator = Validator::make(
            ['amount' => 500.00],
            ['amount' => [$rule]]
        );

        $this->assertFalse($validator->fails());
    }

    public function test_includes_fee_in_balance_check(): void
    {
        $wallet = Wallet::factory()->create(['balance' => 502.00]);
        $rule = new SufficientBalance($wallet->id);
        
        $validator = Validator::make(
            ['amount' => 500.00],
            ['amount' => [$rule]]
        );

        $this->assertFalse($validator->fails());
    }

    public function test_fails_when_balance_exactly_insufficient_with_fee(): void
    {
        $wallet = Wallet::factory()->create(['balance' => 501.00]);
        $rule = new SufficientBalance($wallet->id);
        
        $validator = Validator::make(
            ['amount' => 500.00],
            ['amount' => [$rule]]
        );

        $this->assertTrue($validator->fails());
    }

    public function test_passes_when_balance_exactly_sufficient_with_fee(): void
    {
        $wallet = Wallet::factory()->create(['balance' => 502.00]);
        $rule = new SufficientBalance($wallet->id);
        
        $validator = Validator::make(
            ['amount' => 500.00],
            ['amount' => [$rule]]
        );

        $this->assertFalse($validator->fails());
    }

    public function test_fails_when_wallet_not_found(): void
    {
        $rule = new SufficientBalance('non-existent-uuid');
        
        $validator = Validator::make(
            ['amount' => 100.00],
            ['amount' => [$rule]]
        );

        $this->assertTrue($validator->fails());
        $this->assertStringContainsString('Wallet not found', $validator->errors()->first('amount'));
    }
}
