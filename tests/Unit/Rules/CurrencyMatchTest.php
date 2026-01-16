<?php

namespace Tests\Unit\Rules;

use App\Enums\CurrencyEnum;
use App\Models\Wallet;
use App\Rules\CurrencyMatch;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\Validator;
use Tests\TestCase;

class CurrencyMatchTest extends TestCase
{
    use RefreshDatabase;

    public function test_passes_when_currencies_match(): void
    {
        $fromWallet = Wallet::factory()->create(['currency' => CurrencyEnum::TRY]);
        $toWallet = Wallet::factory()->create(['currency' => CurrencyEnum::TRY]);
        
        $rule = new CurrencyMatch($fromWallet->id, $toWallet->id);
        
        $validator = Validator::make(
            ['amount' => 100.00],
            ['amount' => [$rule]]
        );

        $this->assertFalse($validator->fails());
    }

    public function test_fails_when_currencies_do_not_match(): void
    {
        $fromWallet = Wallet::factory()->create(['currency' => CurrencyEnum::TRY]);
        $toWallet = Wallet::factory()->create(['currency' => CurrencyEnum::USD]);
        
        $rule = new CurrencyMatch($fromWallet->id, $toWallet->id);
        
        $validator = Validator::make(
            ['amount' => 100.00],
            ['amount' => [$rule]]
        );

        $this->assertTrue($validator->fails());
        $this->assertStringContainsString('currency', strtolower($validator->errors()->first('amount')));
    }
}
