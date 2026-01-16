<?php

namespace App\Services\Fee\Strategies;

class FixedFeeStrategy implements FeeStrategyInterface
{
    private const FIXED_FEE = 2.00;

    public function calculate(float $amount, string $currency): float
    {
        return self::FIXED_FEE;
    }
}
