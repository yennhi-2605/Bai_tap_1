<?php

namespace Tests\Automation_Bai3;

use App\Models\CourseSection;
use App\Models\Registration;
use App\Models\Student;

/** TC_RG_01 đến TC_RG_15 */
class RegistrationAutomationTest extends Bai3TestCase
{
    /** Gửi đúng request_id mà nút "Đăng ký" trên giao diện gửi đi. */
    private function register(Student $student, CourseSection $section)
    {
        return $this->actingAs($student->user)->from('/sections')->post("/sections/{$section->id}/register", [
            'request_id' => "reg-{$student->user_id}-{$section->id}",
        ]);
    }

    private function cancel(Student $student, Registration $registration)
    {
        return $this->actingAs($student->user)->from('/registrations')->delete("/registrations/{$registration->id}");
    }

    private function activeCount(CourseSection $section): int
    {
        return $section->activeRegistrations()->count();
    }

    private function assertRejected(Student $student, CourseSection $section, string $code): void
    {
        $rows = Registration::count();
        $invoice = $this->invoiceAmounts($student);

        $this->register($student, $section)->assertSessionHasErrors('registration');

        $this->assertStringContainsString($code, session('errors')->first('registration'));
        $this->assertSame($rows, Registration::count());
        $this->assertSame($invoice, $this->invoiceAmounts($student));
    }

    public function test_TC_RG_01_chua_dang_nhap_khong_dang_ky_duoc(): void
    {
        $section = $this->makeSection();
        $this->post("/sections/{$section->id}/register")->assertRedirect(route('login'));
        $this->assertSame(0, Registration::count());
    }

    public function test_TC_RG_02_chua_dang_nhap_khong_huy_duoc(): void
    {
        $registration = $this->enroll($this->makeStudent(), $this->makeSection());
        $this->delete("/registrations/{$registration->id}")->assertRedirect(route('login'));
        $this->assertSame('active', $registration->fresh()->status);
    }

    public function test_TC_RG_03_lop_chua_cong_bo(): void
    {
        $this->assertRejected($this->makeStudent(), $this->makeSection(['status' => 'draft']), 'REG_NOT_PUBLISHED');
    }

    public function test_TC_RG_04_lop_hoc_ky_khac(): void
    {
        $old = $this->makeTerm('HK-CU', 'Học kỳ cũ', false);
        $this->assertRejected($this->makeStudent(), $this->makeSection(['term_id' => $old->id]), 'REG_TERM_INACTIVE');
    }

    public function test_TC_RG_05_dot_dang_ky_da_dong(): void
    {
        $student = $this->makeStudent();
        $section = $this->makeSection();
        $this->travelTo('2027-03-01 09:00:00');
        $this->assertRejected($student, $section, 'REG_TERM_CLOSED');
    }

    public function test_TC_RG_06_dang_ky_cho_cuoi_cung(): void
    {
        $section = $this->makeSection();
        $this->fill($section, 29);
        $this->register($this->makeStudent(), $section)->assertSessionHasNoErrors();
        $this->assertSame(30, $this->activeCount($section));
    }

    public function test_TC_RG_07_lop_day(): void
    {
        $section = $this->makeSection();
        $this->fill($section, 30);
        $this->assertRejected($this->makeStudent(), $section, 'REG_CAPACITY_FULL');
    }

    public function test_TC_RG_08_lop_day_sau_khi_da_mo_trang(): void
    {
        $section = $this->makeSection();
        $this->fill($section, 29);
        $student = $this->makeStudent();
        $this->actingAs($student->user)->get('/sections')->assertOk();
        $this->enroll($this->makeStudent(), $section);

        $this->assertRejected($student, $section, 'REG_CAPACITY_FULL');
    }

    public function test_TC_RG_09_dang_ky_trung(): void
    {
        $student = $this->makeStudent();
        $section = $this->makeSection();
        $this->register($student, $section)->assertSessionHasNoErrors();

        $this->assertRejected($student, $section, 'REG_DUPLICATE');
    }

    public function test_TC_RG_10_dang_ky_hop_le(): void
    {
        $student = $this->makeStudent();
        $section = $this->makeSection();
        $before = $this->syncInvoice($student)->base_amount;

        $this->register($student, $section)->assertSessionHasNoErrors();

        $this->assertSame(1, $this->activeCount($section));
        $this->assertGreaterThan($before, $this->invoiceAmounts($student)['base_amount']);
        $this->get('/registrations')->assertOk()->assertSee($section->section_code);
    }

    public function test_TC_RG_11_chi_hien_hoc_ky_hien_tai(): void
    {
        $student = $this->makeStudent();
        $old = $this->makeTerm('HK-CU', 'Học kỳ cũ', false);
        $this->enroll($student, $this->makeSection(['section_code' => 'LOP-NOW']));
        $this->enroll($student, $this->makeSection(['section_code' => 'LOP-OLD', 'term_id' => $old->id]));

        $html = $this->actingAs($student->user)->get('/registrations')->assertOk()->getContent();
        $this->assertSame(1, substr_count($html, $this->term->name));
        $this->assertStringContainsString('LOP-NOW', $html);
        $this->assertStringNotContainsString('LOP-OLD', $html);
    }

    public function test_TC_RG_12_huy_dang_ky(): void
    {
        $student = $this->makeStudent();
        $section = $this->makeSection();
        $registration = $this->enroll($student, $section);
        $before = $this->syncInvoice($student)->base_amount;

        $this->cancel($student, $registration)->assertSessionHasNoErrors();

        $this->assertSame('cancelled', $registration->fresh()->status);
        $this->assertSame(0, $this->activeCount($section));
        $this->assertLessThan($before, $this->invoiceAmounts($student)['base_amount']);
    }

    public function test_TC_RG_13_huy_lan_hai(): void
    {
        $student = $this->makeStudent();
        $registration = $this->enroll($student, $this->makeSection());
        $this->cancel($student, $registration)->assertSessionHasNoErrors();
        $invoice = $this->invoiceAmounts($student);

        $this->cancel($student, $registration)->assertSessionHasErrors('registration');
        $this->assertStringContainsString('REG_ALREADY_CANCELLED', session('errors')->first('registration'));
        $this->assertSame($invoice, $this->invoiceAmounts($student));
    }

    public function test_TC_RG_14_dang_ky_lai_lop_da_huy(): void
    {
        $student = $this->makeStudent();
        $section = $this->makeSection();
        $this->register($student, $section)->assertSessionHasNoErrors();
        $this->cancel($student, Registration::firstOrFail())->assertSessionHasNoErrors();

        $this->register($student, $section)->assertRedirect()->assertSessionHasNoErrors();
        $this->assertSame(1, $this->activeCount($section));
    }

    public function test_TC_RG_15_thong_bao_dung_nguyen_nhan(): void
    {
        $student = $this->makeStudent();
        $url = fn (CourseSection $s) => "/sections/{$s->id}/register";
        $this->actingAs($student->user);

        $full = $this->makeSection(['capacity' => 1]);
        $this->enroll($this->makeStudent(), $full);
        $this->from('/sections')->followingRedirects()->post($url($full))->assertSee('Lớp học phần đã đủ sĩ số.');

        $draft = $this->makeSection(['status' => 'draft']);
        $this->from('/sections')->followingRedirects()->post($url($draft))->assertSee('Lớp học phần chưa được công bố.');

        $mine = $this->makeSection();
        $registration = $this->enroll($student, $mine);
        $this->from('/sections')->followingRedirects()->post($url($mine))->assertSee('Bạn đã đăng ký lớp học phần này.');

        $registration->update(['status' => 'cancelled']);
        $this->from('/registrations')->followingRedirects()->delete("/registrations/{$registration->id}")
            ->assertSee('Đăng ký đã được hủy trước đó.');
    }
}