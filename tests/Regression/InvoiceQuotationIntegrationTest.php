<?php

namespace Tests\Regression;

use App\Services\InstallmentCalculator;
use App\Services\InvoiceQuotationService;
use App\Services\TuitionCalculator;
use InvalidArgumentException;
use PHPUnit\Framework\Attributes\DataProvider;
use PHPUnit\Framework\TestCase;

class InvoiceQuotationIntegrationTest extends TestCase
{
    public static function duLieuBaoGiaHocPhi(): array
    {
        return [
            // 1. Giá trị mặc định & báo giá hợp lệ
            'TC_IQ_01: Tín chỉ hợp lệ, 1 đợt' => [10, 0, 1, 4_500_000, 0, 4_500_000, [4_500_000]],
            'TC_IQ_02: Tín chỉ hợp lệ, 3 đợt chia hết' => [15, 0, 3, 6_750_000, 0, 6_750_000, [2_250_000, 2_250_000, 2_250_000]],
            'TC_IQ_03: Tín chỉ hợp lệ, biên trên 12 đợt' => [15, 0, 12, 6_750_000, 0, 6_750_000, array_fill(0, 12, 562_500)],
            'TC_IQ_04: Số tín chỉ tối đa 30, 12 đợt' => [30, 0, 12, 13_500_000, 0, 13_500_000, array_fill(0, 12, 1_125_000)],

            // 2. Chuẩn hóa đầu vào âm & giá trị 0
            'TC_IQ_05: Tất cả bằng 0' => [0, 0, 1, 0, 0, 0, [0]],
            'TC_IQ_06: Tín chỉ âm, số dư bằng 0' => [-5, 0, 2, 0, 0, 0, [0, 0]],
            'TC_IQ_07: 0 tín chỉ nhưng còn số dư dương' => [0, 500_000, 4, 0, 500_000, 0, [0, 0, 0, 0]],
            'TC_IQ_08: Tín chỉ dương, số dư âm' => [10, -500_000, 2, 4_500_000, 0, 4_500_000, [2_250_000, 2_250_000]],
            'TC_IQ_09: Cả tín chỉ và số dư đều âm' => [-5, -5, 1, 0, 0, 0, [0]],
            'TC_IQ_10: Tín chỉ âm nhưng có số dư dương' => [-5, 100_000, 1, 0, 100_000, 0, [0]],

            // 3. Biên khấu trừ số dư
            'TC_IQ_11: Số dư nhỏ hơn học phí bình thường' => [4, 300_000, 3, 1_800_000, 300_000, 1_500_000, [500_000, 500_000, 500_000]],
            'TC_IQ_12: Số dư kém học phí đúng 1 đồng' => [10, 4_499_999, 1, 4_500_000, 4_499_999, 1, [1]],
            'TC_IQ_13: Số dư đúng bằng học phí' => [10, 4_500_000, 3, 4_500_000, 4_500_000, 0, [0, 0, 0]],
            'TC_IQ_14: Số dư hơn học phí đúng 1 đồng' => [10, 4_500_001, 3, 4_500_000, 4_500_001, 0, [0, 0, 0]],
            'TC_IQ_15: Số dư lớn hơn học phí nhiều lần' => [10, 9_000_000, 1, 4_500_000, 9_000_000, 0, [0]],

            // 4. Chia không hết & số dư lẻ
            'TC_IQ_16: Chia không hết dư 1 đồng' => [2, 2, 3, 900_000, 2, 899_998, [300_000, 299_999, 299_999]],
            'TC_IQ_17: Chia không hết dư 2 đồng' => [2, 1, 3, 900_000, 1, 899_999, [300_000, 300_000, 299_999]],
            'TC_IQ_18: Chia không hết dư 5 đồng' => [1, 0, 7, 450_000, 0, 450_000, [64_286, 64_286, 64_286, 64_286, 64_286, 64_285, 64_285]],
            'TC_IQ_19: Số dư lẻ không tròn mệnh giá' => [20, 123_457, 11, 9_000_000, 123_457, 8_876_543, [806_959, 806_959, 806_959, 806_959, 806_959, 806_958, 806_958, 806_958, 806_958, 806_958, 806_958]],
            'TC_IQ_20: Tổng tiền nhỏ hơn số đợt chia' => [10, 4_499_999, 12, 4_500_000, 4_499_999, 1, [1, 0, 0, 0, 0, 0, 0, 0, 0, 0, 0, 0]],
        ];
    }

    #[DataProvider('duLieuBaoGiaHocPhi')]
    public function test_tinh_bao_gia_hoc_phi_chinh_xac(
        int $soTinChi,
        int $soDu,
        int $soDot,
        int $hocPhiCoBanMongDoi,
        int $soDuMongDoi,
        int $tongPhaiDongMongDoi,
        array $cacDotMongDoi
    ): void {
        $dichVu = new InvoiceQuotationService(new TuitionCalculator, new InstallmentCalculator);
        $ketQua = $dichVu->quote($soTinChi, $soDu, $soDot);

        $this->assertSame($hocPhiCoBanMongDoi, $ketQua['base']);
        $this->assertSame($soDuMongDoi, $ketQua['creditBalance']);
        $this->assertSame($tongPhaiDongMongDoi, $ketQua['total']);
        $this->assertSame($cacDotMongDoi, $ketQua['installments']);
        $this->assertSame($tongPhaiDongMongDoi, array_sum($ketQua['installments']));
    }

    public function test_tc_iq_21_kiem_tra_tham_so_mac_dinh(): void
    {
        $dichVu = new InvoiceQuotationService(new TuitionCalculator, new InstallmentCalculator);
        $ketQua = $dichVu->quote(3);

        $this->assertSame([
            'base' => 1_350_000,
            'creditBalance' => 0,
            'total' => 1_350_000,
            'installments' => [1_350_000],
        ], $ketQua);
    }

    public static function duLieuSoDotKhongHopLe(): array
    {
        return [
            'TC_IQ_22: Số đợt bằng 0' => [15, 0, 0],
            'TC_IQ_23: Số đợt âm' => [15, 0, -1],
            'TC_IQ_24: Số đợt bằng 13' => [15, 0, 13],
            'TC_IQ_25: Tổng bằng 0 nhưng số đợt sai (0)' => [0, 0, 0],
            'TC_IQ_26: Số dư đủ trả hết nhưng số đợt sai (13)' => [10, 9_000_000, 13],
        ];
    }

    #[DataProvider('duLieuSoDotKhongHopLe')]
    public function test_so_dot_khong_hop_le_nem_ngoai_le(int $soTinChi, int $soDu, int $soDot): void
    {
        $this->expectException(InvalidArgumentException::class);

        (new InvoiceQuotationService(new TuitionCalculator, new InstallmentCalculator))
            ->quote($soTinChi, $soDu, $soDot);
    }
}