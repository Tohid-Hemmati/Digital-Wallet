<?php

namespace Tests\Unit\Services\Fee;

use App\Services\Fee\FeeCalculationService;
use Tests\TestCase;

class FeeCalculationServiceTest extends TestCase
{
    public function test_selects_fixed_fee_strategy_for_amount_under_1000(): void
    {
        $service = new FeeCalculationService();
        $fee = $service->calculate(500, 'TRY');
        $this->assertEquals(2.00, $fee);
    }

    public function test_selects_percentage_fee_strategy_for_amount_between_1000_and_10000(): void
    {
        $service = new FeeCalculationService();
        $fee = $service->calculate(5000, 'TRY');
        $expected = round(5000 * 0.005, 2); // 0.5%
        $this->assertEquals($expected, $fee);
    }

    public function test_selects_tiered_fee_strategy_for_amount_over_10000(): void
    {
        $service = new FeeCalculationService();
        $fee = $service->calculate(15000, 'TRY');
        $this->assertEquals(44.00, $fee);
    }

    public function test_calculates_fee_at_boundary_1000(): void
    {
        $service = new FeeCalculationService();
        $fee = $service->calculate(1000, 'TRY');
        $this->assertEquals(2.00, $fee);
    }

    public function test_calculates_fee_at_boundary_10000(): void
    {
        $service = new FeeCalculationService();
        $fee = $service->calculate(10000, 'TRY');
        $expected = round(10000 * 0.005, 2);
        $this->assertEquals($expected, $fee);
    }
}
