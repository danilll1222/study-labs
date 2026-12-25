<?php
namespace Tests\Unit;

use App\Services\FinanceMath;
use PHPUnit\Framework\TestCase;

class FinanceMathTest extends TestCase
{
    public function test_examples(): void
    {
        $house = FinanceMath::calculate('home', 2000000, 500000, 20, 9.6);
        $this->assertSame(14080.07, $house['Платёж']);
        $this->assertSame(35200.16, $house['Доход по условию']);
        $this->assertSame(17581.25, FinanceMath::calculate('car', 800000, 200000, 3, 3.5)['Платёж']);
        $this->assertSame(9002.25, FinanceMath::calculate('loan', 100000, 0, 1, 14.5)['Платёж']);
        $this->assertSame(910366.57, FinanceMath::calculate('pension', 50000, 5000, 10, 6)['Итог']);
    }

    public function test_zero_rate(): void
    {
        $this->assertSame(6250.0, FinanceMath::calculate('home', 2000000, 500000, 20, 0)['Платёж']);
        $this->assertSame(650000.0, FinanceMath::calculate('pension', 50000, 5000, 10, 0)['Итог']);
    }

    public function test_invalid_first_payment(): void
    {
        $this->expectException(\InvalidArgumentException::class);
        FinanceMath::calculate('car', 500000, 500000, 3, 3.5);
    }
}
