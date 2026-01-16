<?php

namespace Tests\Unit\Services\Fee;

use App\Services\Fee\Strategies\FixedFeeStrategy;
use Tests\TestCase;

class FixedFeeStrategyTest extends TestCase
{
    public function test_calculates_fixed_fee_for_amount_under_1000(): void
    {
        $strategy = new FixedFeeStrategy();
        $fee = $strategy->calculate(500, 'TRY');
        $this->assertEquals(2.00, $fee);
    }

    public function test_calculates_fixed_fee_for_amount_exactly_1000(): void
    {
        $strategy = new FixedFeeStrategy();
        $fee = $strategy->calculate(1000, 'TRY');
        $this->assertEquals(2.00, $fee);
    }

    public function test_calculates_fixed_fee_for_small_amounts(): void
    {
        $strategy = new FixedFeeStrategy();
        $fee = $strategy->calculate(0.01, 'TRY');
        $this->assertEquals(2.00, $fee);
    }

    public function test_fee_is_currency_independent(): void
    {
        $strategy = new FixedFeeStrategy();
        $feeTry = $strategy->calculate(500, 'TRY');
        $feeUsd = $strategy->calculate(500, 'USD');
        $feeEur = $strategy->calculate(500, 'EUR');
        
        $this->assertEquals(2.00, $feeTry);
        $this->assertEquals(2.00, $feeUsd);
        $this->assertEquals(2.00, $feeEur);
    }
}
