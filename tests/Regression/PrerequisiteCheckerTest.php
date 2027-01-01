<?php

namespace Tests\Unit;

use App\Services\PrerequisiteChecker;
use PHPUnit\Framework\Attributes\DataProvider;
use PHPUnit\Framework\TestCase;

class PrerequisiteCheckerTest extends TestCase
{
    public static function prerequisiteCases(): array
    {
                return [
            'Mẫu: đạt đủ' => [[101, 205], [101, 205, 310], []],
            'Mẫu: thiếu một môn' => [[101, 205], [101], [205]],
            'PR_01 Không có tiên quyết' => [[], [], []],
            'PR_02 Đạt đủ' => [[101, 102], [101, 102], []],
            'PR_03 Đạt dư môn' => [[101], [101, 999], []],
            'PR_04 Thiếu đúng 1 môn' => [[101, 102], [101], [102]],
            'PR_05 Chưa đạt môn nào' => [[101, 102], [], [101, 102]],
            'PR_06 Mã lặp, đã đạt' => [[101, 101], [101], []],
            'PR_07 Mã lặp, chưa đạt' => [[101, 101], [], [101]],
        ];
    }

    #[DataProvider('prerequisiteCases')]
    public function test_it_checks_prerequisites(array $required, array $passed, array $missing): void
    {
        $checker = new PrerequisiteChecker;

        $this->assertSame($missing === [], $checker->isSatisfied($required, $passed));
        $this->assertEqualsCanonicalizing($missing, $checker->missingCourseIds($required, $passed));
    }
}