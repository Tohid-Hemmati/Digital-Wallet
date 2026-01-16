<?php

namespace Tests\Unit\Services\Fee;

use App\Services\Fee\Strategies\TieredFeeStrategy;
use Tests\TestCase;

class TieredFeeStrategyTest extends TestCase
{
    public function test_calculates_tiered_fee_for_amount_over_10000(): void
    {
        $strategy = new TieredFeeStrategy();
        $fee = $strategy->calculate(15000, 'TRY');
        $this->assertEquals(44.00, $fee);
    }

    public function test_calculates_tiered_fee_for_amount_exactly_10001(): void
    {
        $strategy = new TieredFeeStrategy();
        $fee = $strategy->calculate(10001, 'TRY');
        $this->assertEquals(2.00, $fee);
    }

    public function test_calculates_tiered_fee_for_large_amount(): void
    {
        $strategy = new TieredFeeStrategy();
        $fee = $strategy->calculate(50000, 'TRY');
        $this->assertEquals(149.00, $fee);
    }

    public function test_fee_is_rounded_to_two_decimal_places(): void
    {
        $strategy = new TieredFeeStrategy();
        $fee = $strategy->calculate(12345.67, 'TRY');
        $this->assertEquals(36.04, $fee);
    }
}
