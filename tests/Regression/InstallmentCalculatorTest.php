<?php

namespace Tests\Unit;

use App\Services\InstallmentCalculator;
use InvalidArgumentException;
use PHPUnit\Framework\Attributes\DataProvider;
use PHPUnit\Framework\TestCase;

class InstallmentCalculatorTest extends TestCase
{
        public static function installmentCases(): array
    {
        return [
            'Mẫu: chia đều' => [1200000, 3, [400000, 400000, 400000]],
            'IN_01 Chia hết' => [1200, 3, [400, 400, 400]],
            'IN_02 Chia dư 1' => [10, 3, [4, 3, 3]],
            'IN_03 Dư nhiều, 12 đợt' => [23, 12, [2, 2, 2, 2, 2, 2, 2, 2, 2, 2, 2, 1]],
            'IN_04 Tiền ít hơn số đợt' => [5, 12, [1, 1, 1, 1, 1, 0, 0, 0, 0, 0, 0, 0]],
            'IN_05 Tổng tiền âm' => [-1, 3, null],
            'IN_06 Tổng tiền bằng 0' => [0, 3, [0, 0, 0]],
            'IN_07 Một đồng, một đợt' => [1, 1, [1]],
            'IN_08 Số đợt bằng 0' => [100, 0, null],
            'IN_09 Một đợt' => [100, 1, [100]],
            'IN_10 Hai đợt' => [100, 2, [50, 50]],
            'IN_11 Mười một đợt' => [100, 11, [10, 9, 9, 9, 9, 9, 9, 9, 9, 9, 9]],
            'IN_12 Mười hai đợt' => [100, 12, [9, 9, 9, 9, 8, 8, 8, 8, 8, 8, 8, 8]],
            'IN_13 Số đợt bằng 13' => [100, 13, null],
        ];
    }

    #[DataProvider('installmentCases')]
    public function test_it_splits_the_total_exactly(int $total, int $parts, ?array $expected): void
    {
        if ($expected === null) {
            $this->expectException(InvalidArgumentException::class);
        }

        $result = (new InstallmentCalculator)->split($total, $parts);

        $this->assertSame($expected, $result);
        $this->assertSame($total, array_sum($result));
    }
}