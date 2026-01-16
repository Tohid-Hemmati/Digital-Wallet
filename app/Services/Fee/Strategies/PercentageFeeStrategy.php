<?php

namespace App\Services\Fee\Strategies;

class PercentageFeeStrategy implements FeeStrategyInterface
{
    private const PERCENTAGE = 0.005;

    public function calculate(float $amount, string $currency): float
    {
        return round($amount * self::PERCENTAGE, 2);
    }
}
