<?php

namespace Tests\Automation_Bai3;

use PHPUnit\Framework\Attributes\DataProvider;

/** TC_CS_01 đến TC_CS_11 */
class SectionSearchAutomationTest extends Bai3TestCase
{
    private function page(string $url = '/sections'): string
    {
        return $this->actingAs($this->makeStudent()->user)->get($url)->assertOk()->getContent();
    }

    private function twoSections(): void
    {
        $this->makeSection(['section_code' => 'ALPHA-01'], 'ALG111', 'Toán rời rạc');
        $this->makeSection(['section_code' => 'BETA-01', 'weekday' => 3], 'NET222', 'Mạng máy tính');
    }

    public function test_TC_CS_01_chi_liet_ke_lop_cong_bo_hoc_ky_hien_tai(): void
    {
        $old = $this->makeTerm('HK-CU', 'Học kỳ cũ', false);
        $this->makeSection(['section_code' => 'LOP-PUB']);
        $this->makeSection(['section_code' => 'LOP-DRAFT', 'status' => 'draft']);
        $this->makeSection(['section_code' => 'LOP-OLD', 'term_id' => $old->id]);

        $html = $this->page();
        $this->assertStringContainsString('LOP-PUB', $html);
        $this->assertStringNotContainsString('LOP-DRAFT', $html);
        $this->assertStringNotContainsString('LOP-OLD', $html);
    }

    public function test_TC_CS_02_ten_hoc_ky_mot_lan_va_du_thong_tin(): void
    {
        $this->makeSection(['section_code' => 'ALPHA-01'], 'ALG111', 'Toán rời rạc');

        $html = $this->page();
        $this->assertSame(1, substr_count($html, $this->term->name));
        foreach (['ALPHA-01', 'ALG111', 'Toán rời rạc', 'Thứ 3', '08:00–10:00', '<strong>3</strong>', '0/30', 'badge green">Còn chỗ'] as $text) {
            $this->assertStringContainsString($text, $html);
        }
    }

    public function test_TC_CS_03_si_so_khong_tinh_dang_ky_da_huy(): void
    {
        $section = $this->makeSection();
        $this->fill($section, 2);
        $this->enroll($this->makeStudent(), $section, 'cancelled');

        $this->assertStringContainsString('<strong>2/30</strong>', $this->page());
    }

    #[DataProvider('keywords')]
    public function test_tim_kiem(string $keyword): void
    {
        $this->twoSections();

        $html = $this->page('/sections?q='.urlencode($keyword));
        // Kiểm tra trong bảng kết quả, vì từ khóa cũng nằm sẵn trong ô tìm kiếm.
        $this->assertStringContainsString('<span class="course-code">ALPHA-01', $html);
        $this->assertStringNotContainsString('BETA-01', $html);
    }

    public static function keywords(): array
    {
        return ['TC_CS_04' => ['ALPHA-01'], 'TC_CS_05' => ['ALG111'], 'TC_CS_06' => ['Toán rời rạc']];
    }

    public function test_TC_CS_07_tu_khoa_khong_khop(): void
    {
        $this->twoSections();

        $html = $this->page('/sections?q=ZZZ999');
        $this->assertStringContainsString('Không tìm thấy lớp phù hợp.', $html);
        $this->assertStringNotContainsString('ALPHA-01', $html);
        $this->assertStringNotContainsString('BETA-01', $html);
    }

    public function test_TC_CS_08_xoa_loc(): void
    {
        $this->twoSections();

        $filtered = $this->page('/sections?q=ALPHA');
        $this->assertStringContainsString('href="'.route('sections.index').'">Xóa lọc', $filtered);
        $reset = $this->page();
        $this->assertStringContainsString('ALPHA-01', $reset);
        $this->assertStringContainsString('BETA-01', $reset);
    }

    #[DataProvider('capacities')]
    public function test_si_so_va_nut_dang_ky(int $enrolled, bool $full): void
    {
        $this->fill($this->makeSection(), $enrolled);

        $html = $this->page();
        $this->assertStringContainsString($full ? 'badge red">Đã đầy' : 'badge green">Còn chỗ', $html);
        $this->assertSame(1, preg_match('/<button[^>]*btn-outline-primary[^>]*>Đăng ký<\/button>/u', $html, $button));
        $this->assertSame($full, str_contains($button[0], 'disabled'));
    }

    public static function capacities(): array
    {
        return ['TC_CS_09' => [28, false], 'TC_CS_10' => [29, false], 'TC_CS_11' => [30, true]];
    }
}