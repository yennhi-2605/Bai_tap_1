<?php

namespace Tests\Regression;

use App\Services\CreditLoadPolicy;
use PHPUnit\Framework\Attributes\DataProvider;
use PHPUnit\Framework\TestCase;

class Bt1CreditLoadPolicyTest extends TestCase
{
    public static function cases(): array
    {
        return [
            'CL-01 Tổng trong giới hạn' => [12, 3, true, null],
            'CL-02 Cận dưới hợp lệ của 2 đầu vào' => [0, 1, true, null],
            'CL-03 Tổng = 29' => [26, 3, true, null],
            'CL-04 Tổng = 30' => [27, 3, true, null],
            'CL-05 Tổng = 31' => [28, 3, false, 'REG_CREDIT_LIMIT'],
            'CL-06 Vượt xa giới hạn' => [28, 10, false, 'REG_CREDIT_LIMIT'],
            'CL-07 currentCredits = -1' => [-1, 3, false, 'REG_CREDIT_INPUT'],
            'CL-08 requestedCredits = 0' => [12, 0, false, 'REG_CREDIT_INPUT'],
            'CL-09 requestedCredits âm' => [12, -3, false, 'REG_CREDIT_INPUT'],
        ];
    }

    #[DataProvider('cases')]
    public function test_CreditLoadPolicy(int $current, int $requested, bool $allowed, ?string $code): void
    {
        $r = (new CreditLoadPolicy)->evaluate($current, $requested);

        $this->assertSame($allowed, $r['allowed']);
        $this->assertSame($code, $r['code']);
        $this->assertSame($current, $r['current_credits']);
        $this->assertSame($requested, $r['requested_credits']);
        $this->assertSame(30, $r['max_credits']);
        if ($code !== 'REG_CREDIT_INPUT') {
            $this->assertSame($current + $requested, $r['total_credits']);
        }
    }
}
