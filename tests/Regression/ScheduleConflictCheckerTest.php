<?php

namespace Tests\Unit;

use App\Services\ScheduleConflictChecker;
use InvalidArgumentException;
use PHPUnit\Framework\Attributes\DataProvider;
use PHPUnit\Framework\TestCase;

class ScheduleConflictCheckerTest extends TestCase
{
    private static function slot(int $day, string $start, string $end): array
    {
        return ['weekday' => $day, 'start_time' => $start, 'end_time' => $end];
    }

        public static function scheduleCases(): array
    {
        $old = [self::slot(2, '08:00', '10:00')];

        return [
            'Mẫu: khác ngày' => [$old, self::slot(3, '13:00', '15:00'), false],
            'Mẫu: cùng ngày, cách xa' => [$old, self::slot(2, '13:00', '15:00'), false],
            'Mẫu: trùng rõ ràng' => [$old, self::slot(2, '09:00', '11:00'), true],
            'SC_01 Danh sách rỗng' => [[], self::slot(2, '08:00', '10:00'), false],
            'SC_02 Khác ngày' => [$old, self::slot(3, '08:00', '10:00'), false],
            'SC_03 Giao một phần' => [$old, self::slot(2, '09:00', '11:00'), true],
            'SC_04 Nằm hoàn toàn bên trong' => [$old, self::slot(2, '08:30', '09:30'), true],
            'SC_05 Trùng hoàn toàn' => [$old, self::slot(2, '08:00', '10:00'), true],
            'SC_06 Giao 1 phút cuối' => [$old, self::slot(2, '09:59', '11:00'), true],
            'SC_07 Tiếp giáp phía sau' => [$old, self::slot(2, '10:00', '11:00'), false],
            'SC_08 Cách 1 phút phía sau' => [$old, self::slot(2, '10:01', '11:00'), false],
            'SC_09 Giao 1 phút đầu' => [$old, self::slot(2, '07:00', '08:01'), true],
            'SC_10 Tiếp giáp phía trước' => [$old, self::slot(2, '07:00', '08:00'), false],
            'SC_11 Cách 1 phút phía trước' => [$old, self::slot(2, '07:00', '07:59'), false],
            'SC_12 Kết thúc trước bắt đầu' => [$old, self::slot(2, '10:00', '09:59'), null],
            'SC_13 Kết thúc bằng bắt đầu' => [$old, self::slot(2, '10:00', '10:00'), null],
            'SC_14 Lớp dài 1 phút sau lớp cũ' => [$old, self::slot(2, '10:00', '10:01'), false],
            'SC_15 Sai định dạng giờ' => [$old, self::slot(2, '8:00', '10:00'), null],
            'SC_16 Giờ không tồn tại' => [$old, self::slot(2, '25:00', '26:00'), null],
        ];
    }

    #[DataProvider('scheduleCases')]
    public function test_it_detects_schedule_conflicts(array $existing, array $candidate, ?bool $expected): void
    {
        if ($expected === null) {
            $this->expectException(InvalidArgumentException::class);
        }

        $this->assertSame($expected, (new ScheduleConflictChecker)->hasConflict($existing, $candidate));
    }
}