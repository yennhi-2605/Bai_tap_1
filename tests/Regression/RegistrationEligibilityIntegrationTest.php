<?php

namespace Tests\Regression;

use App\Services\CreditLoadPolicy;
use App\Services\PrerequisiteChecker;
use App\Services\RegistrationEligibilityService;
use App\Services\ScheduleConflictChecker;
use InvalidArgumentException;
use PHPUnit\Framework\Attributes\DataProvider;
use PHPUnit\Framework\TestCase;
use Tests\Support\Stubs\CourseResultProviderStub;

class RegistrationEligibilityIntegrationTest extends TestCase
{
    public static function duLieuDangKyHocPhan(): array
    {
        $lichDaDangKy = [['weekday' => 2, 'start_time' => '08:00', 'end_time' => '10:00']];
        $lichRong = [];
        $khacNgay = ['weekday' => 5, 'start_time' => '08:00', 'end_time' => '10:00'];
        $tiepGiap = ['weekday' => 2, 'start_time' => '10:00', 'end_time' => '12:00'];
        $giaoMotPhan = ['weekday' => 2, 'start_time' => '09:00', 'end_time' => '11:00'];
        $namBenTrong = ['weekday' => 2, 'start_time' => '08:30', 'end_time' => '09:30'];
        $trungHoanToan = ['weekday' => 2, 'start_time' => '08:00', 'end_time' => '10:00'];
        $giaoMotPhut = ['weekday' => 2, 'start_time' => '09:59', 'end_time' => '11:00'];

        return [
            // Nhóm 1: Đăng ký hợp lệ
            'TC_RE_01: Khác ngày cùng giờ, tín chỉ < 30' => [12, 3, $lichDaDangKy, $khacNgay, [], [], true, null, 15],
            'TC_RE_02: Lịch học tiếp giáp' => [12, 3, $lichDaDangKy, $tiepGiap, [], [], true, null, 15],
            'TC_RE_03: Đạt đủ môn tiên quyết' => [12, 3, $lichDaDangKy, $khacNgay, [101, 102], [101, 102], true, null, 15],
            'TC_RE_04: Đạt đủ tiên quyết, có môn thừa' => [12, 3, $lichDaDangKy, $khacNgay, [101], [101, 202, 303], true, null, 15],
            'TC_RE_05: SV đăng ký môn đầu tiên' => [0, 1, $lichRong, $khacNgay, [], [], true, null, 1],
            'TC_RE_06: Lịch học ban đầu rỗng, có tín chỉ trước' => [6, 3, $lichRong, $khacNgay, [101], [101], true, null, 9],

            // Nhóm 2: Giới hạn tín chỉ
            'TC_RE_07: Tổng tín chỉ dưới biên 30 (29)' => [26, 3, $lichDaDangKy, $khacNgay, [], [], true, null, 29],
            'TC_RE_08: Tổng tín chỉ đúng biên 30 (0 + 30)' => [0, 30, $lichRong, $khacNgay, [101], [101], true, null, 30],
            'TC_RE_09: Tổng tín chỉ vượt biên 30 (31)' => [28, 3, $lichDaDangKy, $khacNgay, [], [], false, 'REG_CREDIT_LIMIT', null],
            'TC_RE_10: Tín chỉ hiện tại âm và tín chỉ thêm vượt biên (-1 + 31)' => [-1, 31, $lichDaDangKy, $khacNgay, [], [], false, 'REG_CREDIT_INPUT', null],
            'TC_RE_11: Tín chỉ hiện tại vượt 30 (31 + 3)' => [31, 3, $lichDaDangKy, $khacNgay, [], [], false, 'REG_CREDIT_LIMIT', null],
            'TC_RE_12: Tín chỉ đăng ký thêm bằng 0' => [12, 0, $lichDaDangKy, $khacNgay, [], [], false, 'REG_CREDIT_INPUT', null],
            'TC_RE_13: Tín chỉ đăng ký thêm âm (-1)' => [12, -1, $lichDaDangKy, $khacNgay, [], [], false, 'REG_CREDIT_INPUT', null],

            // Nhóm 3: Trùng lịch học và không trùng
            'TC_RE_14: Giao nhau một phần' => [12, 3, $lichDaDangKy, $giaoMotPhan, [], [], false, 'REG_SCHEDULE_CONFLICT', null],
            'TC_RE_15: Nằm hoàn toàn bên trong' => [12, 3, $lichDaDangKy, $namBenTrong, [], [], false, 'REG_SCHEDULE_CONFLICT', null],
            'TC_RE_16: Trùng hoàn toàn' => [12, 3, $lichDaDangKy, $trungHoanToan, [], [], false, 'REG_SCHEDULE_CONFLICT', null],
            'TC_RE_17: Giao nhau đúng 1 phút' => [12, 3, $lichDaDangKy, $giaoMotPhut, [], [], false, 'REG_SCHEDULE_CONFLICT', null],
            'TC_RE_35: HH:mm:ss giao nhau 30 giây' => [12, 3, [['weekday' => 2, 'start_time' => '08:00:00', 'end_time' => '09:00:30']], ['weekday' => 2, 'start_time' => '09:00:00', 'end_time' => '10:00:00'], [], [], false, 'REG_SCHEDULE_CONFLICT', null],
            'TC_RE_36: HH:mm:ss tiếp giáp' => [12, 3, [['weekday' => 2, 'start_time' => '08:00:00', 'end_time' => '09:00:00']], ['weekday' => 2, 'start_time' => '09:00:00', 'end_time' => '10:00:00'], [], [], true, null, 15],
            'TC_RE_37: Tiếp giáp, lịch mới dài đúng 30 giây' => [12, 3, [['weekday' => 2, 'start_time' => '06:00:00', 'end_time' => '08:00:00']], ['weekday' => 2, 'start_time' => '08:00:00', 'end_time' => '08:00:30'], [], [], true, null, 15],

            // Nhóm 4: Học phần tiên quyết
            'TC_RE_18: Chưa đạt môn nào' => [12, 3, $lichDaDangKy, $khacNgay, [101, 102], [], false, 'REG_PREREQUISITE', null],
            'TC_RE_19: Đạt một phần' => [12, 3, $lichDaDangKy, $khacNgay, [101, 102], [101], false, 'REG_PREREQUISITE', null],
            'TC_RE_20: Đạt môn không liên quan' => [12, 3, $lichDaDangKy, $khacNgay, [101], [999], false, 'REG_PREREQUISITE', null],
            'TC_RE_21: Mã tiên quyết lặp lại và đã đạt' => [12, 3, $lichDaDangKy, $khacNgay, [101, 101, 102], [101, 102], true, null, 15],
            'TC_RE_22: Đạt 4/5 môn tiên quyết' => [12, 3, $lichDaDangKy, $khacNgay, [101, 102, 103, 104, 105], [101, 102, 103, 104], false, 'REG_PREREQUISITE', null],

            // Nhóm 5: Thứ tự ưu tiên
            'TC_RE_23: Hiện tại âm + trùng lịch + thiếu tiên quyết' => [-1, 3, $lichDaDangKy, $giaoMotPhan, [101], [], false, 'REG_CREDIT_INPUT', null],
            'TC_RE_24: Đăng ký thêm bằng 0 + trùng lịch + thiếu tiên quyết' => [12, 0, $lichDaDangKy, $giaoMotPhan, [101], [], false, 'REG_CREDIT_INPUT', null],
            'TC_RE_25: Vượt TC + trùng lịch + thiếu TQ' => [28, 3, $lichDaDangKy, $giaoMotPhan, [101], [], false, 'REG_CREDIT_LIMIT', null],
            'TC_RE_26: Vượt TC + trùng lịch' => [28, 3, $lichDaDangKy, $giaoMotPhan, [], [], false, 'REG_CREDIT_LIMIT', null],
            'TC_RE_27: Vượt TC + thiếu tiên quyết' => [28, 3, $lichDaDangKy, $khacNgay, [101], [], false, 'REG_CREDIT_LIMIT', null],
            'TC_RE_28: Trùng lịch + thiếu tiên quyết' => [12, 3, $lichDaDangKy, $giaoMotPhan, [101], [], false, 'REG_SCHEDULE_CONFLICT', null],
        ];
    }

    #[DataProvider('duLieuDangKyHocPhan')]
    public function test_kiem_tra_dieu_kien_dang_ky_hoc_phan(
        int $tinChiHienTai,
        int $tinChiDangKyThem,
        array $lichDaDangKy,
        array $lichMoi,
        array $monTienQuyet,
        array $monDaDat,
        bool $duocPhepMongDoi,
        ?string $maLoiMongDoi,
        ?int $tongTinChiMongDoi
    ): void {
        $dichVu = new RegistrationEligibilityService(
            new CreditLoadPolicy,
            new ScheduleConflictChecker,
            new PrerequisiteChecker,
            new CourseResultProviderStub($monDaDat),
        );

        $ketQua = $dichVu->evaluate(1, $tinChiHienTai, $tinChiDangKyThem, $lichDaDangKy, $lichMoi, $monTienQuyet);

        $this->assertSame($duocPhepMongDoi, $ketQua['allowed']);
        $this->assertSame($maLoiMongDoi, $ketQua['code']);
        $this->assertNotEmpty($ketQua['message']);
        $this->assertIsArray($ketQua['details']);

        if ($tongTinChiMongDoi !== null) {
            $this->assertSame($tongTinChiMongDoi, $ketQua['details']['total_credits'] ?? null);
        }
    }

    public static function duLieuThoiGianKhongHopLe(): array
    {
        return [
            // Nhóm 6: Thời gian không hợp lệ / Ngoại lệ
            'TC_RE_29: Giờ kết thúc bằng bắt đầu' => [[
                ['weekday' => 2, 'start_time' => '10:00', 'end_time' => '10:00'],
            ]],
            'TC_RE_30: Giờ kết thúc trước bắt đầu' => [[
                ['weekday' => 2, 'start_time' => '10:00', 'end_time' => '08:00'],
            ]],
            'TC_RE_31: Sai ký tự phân cách (8h00)' => [[
                ['weekday' => 2, 'start_time' => '8h00', 'end_time' => '10:00'],
            ]],
            'TC_RE_32: Thiếu số 0 (8:00)' => [[
                ['weekday' => 2, 'start_time' => '8:00', 'end_time' => '10:00'],
            ]],
            'TC_RE_33: Giờ ngoài miền hợp lệ (25:00)' => [[
                ['weekday' => 2, 'start_time' => '25:00', 'end_time' => '26:00'],
            ]],
            'TC_RE_34: start_time rỗng' => [[
                ['weekday' => 2, 'start_time' => '', 'end_time' => '10:00'],
            ]],
            'TC_RE_38: Giờ sai biên (24:00)' => [[
                ['weekday' => 2, 'start_time' => '24:00', 'end_time' => '25:00'],
            ]],
            'TC_RE_39: Số phút không hợp lệ (08:60)' => [[
                ['weekday' => 2, 'start_time' => '08:60', 'end_time' => '10:00'],
            ]],
            'TC_RE_40: Số giây không hợp lệ (08:00:60)' => [[
                ['weekday' => 2, 'start_time' => '08:00:60', 'end_time' => '09:00:00'],
            ]],
            'TC_RE_41: Có ký tự xuống dòng ở cuối' => [[
                ['weekday' => 2, 'start_time' => "08:00\n", 'end_time' => '10:00'],
            ]],
            'TC_RE_42: Khoảng trắng thừa ở đầu hoặc cuối' => [[
                ['weekday' => 2, 'start_time' => ' 08:00', 'end_time' => '10:00'],
                ['weekday' => 2, 'start_time' => '08:00 ', 'end_time' => '10:00'],
            ]],
            'TC_RE_43: Định dạng 12 giờ kèm AM/PM' => [[
                ['weekday' => 2, 'start_time' => '08:00 AM', 'end_time' => '10:00'],
            ]],
        ];
    }

    #[DataProvider('duLieuThoiGianKhongHopLe')]
    public function test_thoi_gian_khong_hop_le_nem_ngoai_le(array $cacLichKhongHopLe): void
    {
        $dichVu = new RegistrationEligibilityService(
            new CreditLoadPolicy,
            new ScheduleConflictChecker,
            new PrerequisiteChecker,
            new CourseResultProviderStub([]),
        );

        // Mỗi biến thể trong cùng một test case đều phải ném ngoại lệ
        foreach ($cacLichKhongHopLe as $lich) {
            try {
                $dichVu->evaluate(1, 12, 3, [], $lich, []);
                $this->fail('Không ném ngoại lệ với lịch: '.json_encode($lich));
            } catch (InvalidArgumentException) {
                $this->addToAssertionCount(1);
            }
        }
    }
}