<?php

namespace Tests\Unit\Services\Fee;

use App\Services\Fee\Strategies\PercentageFeeStrategy;
use Tests\TestCase;

class PercentageFeeStrategyTest extends TestCase
{
    public function test_calculates_percentage_fee_for_amount_over_1000(): void
    {
        $strategy = new PercentageFeeStrategy();
        $fee = $strategy->calculate(5000, 'TRY');
        $expected = round(5000 * 0.005, 2);
        $this->assertEquals($expected, $fee);
    }

    public function test_calculates_percentage_fee_for_amount_exactly_10000(): void
    {
        $strategy = new PercentageFeeStrategy();
        $fee = $strategy->calculate(10000, 'TRY');
        $expected = round(10000 * 0.005, 2);
        $this->assertEquals($expected, $fee);
    }

    public function test_calculates_percentage_fee_for_amount_just_over_1000(): void
    {
        $strategy = new PercentageFeeStrategy();
        $fee = $strategy->calculate(1001, 'TRY');
        $expected = round(1001 * 0.005, 2);
        $this->assertEquals($expected, $fee);
    }

    public function test_fee_is_rounded_to_two_decimal_places(): void
    {
        $strategy = new PercentageFeeStrategy();
        $fee = $strategy->calculate(3333.33, 'TRY');
        $this->assertEquals(16.67, $fee);
    }
}
