<?php

namespace App\Services;

use App\Enums\CurrencyEnum;

class CurrencyConversionService
{
    private const EXCHANGE_RATES = [
        'TRY' => 1.0,
        'USD' => 43.0,
        'EUR' => 50.0,
    ];

    public function convertToTry(float $amount, CurrencyEnum $currency): float
    {
        $rate = self::EXCHANGE_RATES[$currency->value] ?? 1.0;
        return round($amount * $rate, 2);
    }

    public function convertFromTry(float $amountInTry, CurrencyEnum $targetCurrency): float
    {
        $rate = self::EXCHANGE_RATES[$targetCurrency->value] ?? 1.0;
        return round($amountInTry / $rate, 2);
    }

    public function getExchangeRate(CurrencyEnum $currency): float
    {
        return self::EXCHANGE_RATES[$currency->value] ?? 1.0;
    }
}
