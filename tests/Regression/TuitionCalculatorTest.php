<?php

namespace Tests\Unit;

use App\Services\TuitionCalculator;
use PHPUnit\Framework\Attributes\DataProvider;
use PHPUnit\Framework\TestCase;

class TuitionCalculatorTest extends TestCase
{
    public static function tuitionCases(): array
    {
                return [
            'Mẫu: học phí thường' => [4, 0, 1800000, 0, 1800000],
            'Mẫu: có số dư' => [4, 100000, 1800000, 100000, 1700000],
            'TC_01 Không có số dư' => [10, 0, 4500000, 0, 4500000],
            'TC_02 Tín chỉ âm' => [-1, 0, 0, 0, 0],
            'TC_03 Tín chỉ bằng 0' => [0, 0, 0, 0, 0],
            'TC_04 Một tín chỉ' => [1, 0, 450000, 0, 450000],
            'TC_05 Số dư âm' => [10, -1, 4500000, 0, 4500000],
            'TC_06 Số dư 1 đồng' => [10, 1, 4500000, 1, 4499999],
            'TC_07 Số dư kém học phí 1 đồng' => [10, 4499999, 4500000, 4499999, 1],
            'TC_08 Số dư bằng học phí' => [10, 4500000, 4500000, 4500000, 0],
            'TC_09 Số dư hơn học phí 1 đồng' => [10, 4500001, 4500000, 4500001, 0],
        ];
    }

    #[DataProvider('tuitionCases')]
    public function test_it_matches_sample_cases(int $credits, int $creditBalance, int $base, int $balance, int $expected): void
    {
        $result = (new TuitionCalculator)->calculate($credits, $creditBalance);

        $this->assertSame($base, $result['base']);
        $this->assertSame($balance, $result['creditBalance']);
        $this->assertSame($expected, $result['total']);
    }
}