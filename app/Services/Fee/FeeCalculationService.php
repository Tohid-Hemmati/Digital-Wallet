<?php

namespace App\Services\Fee;

use App\Services\Fee\Strategies\FeeStrategyInterface;
use App\Services\Fee\Strategies\FixedFeeStrategy;
use App\Services\Fee\Strategies\PercentageFeeStrategy;
use App\Services\Fee\Strategies\TieredFeeStrategy;

class FeeCalculationService
{
    public function calculate(float $amount, string $currency): float
    {
        $strategy = $this->getStrategy($amount);
        return $strategy->calculate($amount, $currency);
    }

    private function getStrategy(float $amount): FeeStrategyInterface
    {
        if ($amount <= 1000) {
            return new FixedFeeStrategy();
        } elseif ($amount <= 10000) {
            return new PercentageFeeStrategy();
        } else {
            return new TieredFeeStrategy();
        }
    }
}
