<?php

namespace App\Rules;

use App\Models\Wallet;
use App\Services\CurrencyConversionService;
use Illuminate\Support\Facades\Redis;
use Closure;
use Illuminate\Contracts\Validation\ValidationRule;

class DailyLimitNotExceeded implements ValidationRule
{
    private const DAILY_LIMIT = 50000.00;

    public function __construct(
        private ?CurrencyConversionService $conversionService = null
    ) {
        $this->conversionService = $conversionService ?? app(CurrencyConversionService::class);
    }

    public function validate(string $attribute, mixed $value, Closure $fail): void
    {
        $wallet = Wallet::find(request()->input('from_wallet_id'));
        
        if (!$wallet) {
            return;
        }

        $userId = $wallet->user_id;
        $today = now()->format('Y-m-d');
        $key = "user:{$userId}:daily_transfers:{$today}";

        $todayTotal = (float) (Redis::get($key) ?? 0);
        $amount = (float) $value;

        $amountInTry = $this->conversionService->convertToTry($amount, $wallet->currency);

        if (($todayTotal + $amountInTry) > self::DAILY_LIMIT) {
            $remaining = self::DAILY_LIMIT - $todayTotal;
            $remainingInCurrency = $this->conversionService->convertFromTry($remaining, $wallet->currency);
            $fail("Daily transfer limit exceeded. Remaining: {$remainingInCurrency} {$wallet->currency->value} (equivalent to {$remaining} TRY).");
        }
    }
}
