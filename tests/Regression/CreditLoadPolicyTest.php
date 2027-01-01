<?php

namespace Tests\Unit;

use App\Services\CreditLoadPolicy;
use PHPUnit\Framework\Attributes\DataProvider;
use PHPUnit\Framework\TestCase;

class CreditLoadPolicyTest extends TestCase
{
    public static function creditCases(): array
    {
                return [
            'Mẫu: được đăng ký' => [12, 3, null],
            'Mẫu: bị từ chối' => [28, 5, 'REG_CREDIT_LIMIT'],
            'CL_01 Tổng trong giới hạn' => [12, 3, null],
            'CL_02 Tổng bằng 29' => [26, 3, null],
            'CL_03 Tổng bằng 30' => [27, 3, null],
            'CL_04 Tổng bằng 31' => [28, 3, 'REG_CREDIT_LIMIT'],
            'CL_05 Tín chỉ hiện tại âm' => [-1, 3, 'REG_CREDIT_INPUT'],
            'CL_06 Tín chỉ hiện tại bằng 0' => [0, 3, null],
            'CL_07 Tín chỉ hiện tại bằng 1' => [1, 3, null],
            'CL_08 Tín chỉ thêm âm' => [12, -1, 'REG_CREDIT_INPUT'],
            'CL_09 Tín chỉ thêm bằng 0' => [12, 0, 'REG_CREDIT_INPUT'],
            'CL_10 Tín chỉ thêm bằng 1' => [12, 1, null],
            'CL_11 Đầu vào sai và vượt giới hạn' => [-1, 40, 'REG_CREDIT_INPUT'],
        ];
    }

    #[DataProvider('creditCases')]
    public function test_it_evaluates_sample_credit_cases(int $current, int $requested, ?string $code): void
    {
        $result = (new CreditLoadPolicy)->evaluate($current, $requested);

        $this->assertSame($code === null, $result['allowed']);
        $this->assertSame($code, $result['code']);
        $this->assertSame($current + $requested, $result['total_credits']);
        $this->assertSame(30, $result['max_credits']);
    }
}