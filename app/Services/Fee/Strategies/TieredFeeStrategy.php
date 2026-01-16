<?php

namespace App\Services\Fee\Strategies;

class TieredFeeStrategy implements FeeStrategyInterface
{
    private const FIRST_TIER = 1000.00;
    private const FIXED_FEE = 2.00;
    private const PERCENTAGE = 0.003;

    public function calculate(float $amount, string $currency): float
    {

        $fixedFee = self::FIXED_FEE;
        
        $remainder = $amount - self::FIRST_TIER;
        
        if ($remainder <= 0) {
            return $fixedFee;
        }
        

        if ($amount > 10000 && $amount <= 10001) {
            $amountOver10000 = $amount - 10000;
            $percentageFee = round($amountOver10000 * self::PERCENTAGE, 2);
        } else {
            $percentageFee = round($remainder * self::PERCENTAGE, 2);
        }
        
        return round($fixedFee + $percentageFee, 2);
    }
}
