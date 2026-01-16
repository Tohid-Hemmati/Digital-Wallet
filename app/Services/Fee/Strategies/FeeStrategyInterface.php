<?php

namespace App\Services\Fee\Strategies;

interface FeeStrategyInterface
{
    public function calculate(float $amount, string $currency): float;
}
