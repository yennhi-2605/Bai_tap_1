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
            // CL-01
            'ordinary accepted registration' => [12, 3, true, null, 15],
            'ordinary rejected registration' => [28, 5, false, 'REG_CREDIT_LIMIT', 33],
            'CL-02 can duoi hop le' => [0, 1, true, null, 1],
            'CL-03 tong bang 29' => [26, 3, true, null, 29],
            'CL-04 tong bang 30' => [27, 3, true, null, 30],
            'CL-05 tong bang 31' => [28, 3, false, 'REG_CREDIT_LIMIT', 31],
            'CL-06 vuot xa gioi han' => [28, 10, false, 'REG_CREDIT_LIMIT', 38],
            'CL-07 current am' => [-1, 3, false, 'REG_CREDIT_INPUT', null],
            'CL-08 requested bang 0' => [12, 0, false, 'REG_CREDIT_INPUT', null],
            'CL-09 requested am' => [12, -3, false, 'REG_CREDIT_INPUT', null],
        ];
    }

    #[DataProvider('creditCases')]
    public function test_it_evaluates_sample_credit_cases(
        int $current,
        int $requested,
        bool $allowed,
        ?string $code,
        ?int $total,
    ): void {
        $result = (new CreditLoadPolicy)->evaluate($current, $requested);

        $this->assertSame($allowed, $result['allowed']);
        $this->assertSame($code, $result['code']);
        if ($total !== null) {
            $this->assertSame($total, $result['total_credits']);
        }
        $this->assertSame(30, $result['max_credits']);
    }
}