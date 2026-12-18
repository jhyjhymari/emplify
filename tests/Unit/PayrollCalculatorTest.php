<?php

namespace Tests\Unit;

use App\Services\PayrollCalculator;
use PHPUnit\Framework\TestCase;

class PayrollCalculatorTest extends TestCase
{
    public function test_it_adds_basic_salary_and_earnings_then_subtracts_deductions(): void
    {
        $totals = PayrollCalculator::calculate(20000, [2000, 500], [1000, 500]);

        $this->assertEquals(22500, $totals['GrossPay']);
        $this->assertEquals(1500, $totals['TotalDeductions']);
        $this->assertEquals(21000, $totals['NetPay']);
    }

    public function test_it_can_calculate_without_earnings(): void
    {
        $totals = PayrollCalculator::calculate(20000, [], [1000]);

        $this->assertEquals(20000, $totals['GrossPay']);
        $this->assertEquals(1000, $totals['TotalDeductions']);
        $this->assertEquals(19000, $totals['NetPay']);
    }
}
