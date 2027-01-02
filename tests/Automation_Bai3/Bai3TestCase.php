<?php

namespace Tests\Automation_Bai3;

use App\Models\Course;
use App\Models\CourseSection;
use App\Models\Invoice;
use App\Models\Registration;
use App\Models\Student;
use App\Models\Term;
use App\Models\User;
use App\Services\InvoiceService;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

/** Lớp nền: tạo dữ liệu dùng chung cho các test Bài 3. */
abstract class Bai3TestCase extends TestCase
{
    use RefreshDatabase;

    protected const PASSWORD = 'OldPass1';

    protected Term $term;

    private int $sequence = 0;

    /** Chặn việc xóa nhầm database đang dùng: tên database phải chứa "bai3". */
    protected function beforeRefreshingDatabase(): void
    {
        $name = (string) config('database.connections.'.config('database.default').'.database');
        if (! str_contains($name, 'bai3')) {
            throw new \RuntimeException("Dừng: đổi DB_DATABASE trong .env thành software_testing_lab_bai3 (đang là '{$name}').");
        }
    }

    protected function setUp(): void
    {
        parent::setUp();
        $this->travelTo('2026-12-01 09:00:00');
        $this->term = $this->makeTerm('HK1', 'Học kỳ 1 năm học 2026–2027', true);
    }

    protected function makeTerm(string $code, string $name, bool $active): Term
    {
        return Term::create([
            'code' => $code, 'name' => $name, 'is_active' => $active,
            'open_at' => '2026-10-01 00:00:00', 'close_at' => '2027-02-01 00:00:00',
            'cancel_deadline' => '2027-01-15 00:00:00',
        ]);
    }

    protected function makeStudent(array $overrides = []): Student
    {
        $n = ++$this->sequence;
        $email = $overrides['email'] ?? "sv{$n}@uni.edu.vn";
        $user = User::factory()->create([
            'name' => "Sinh Viên {$n}", 'username' => "svtest{$n}", 'email' => $email,
            'password' => self::PASSWORD, 'role' => 'student',
        ]);

        return Student::create(array_merge([
            'user_id' => $user->id, 'student_code' => sprintf('TEST%04d', $n),
            'full_name' => "Sinh Viên {$n}", 'dob' => '2005-05-15',
            'department' => 'Hệ thống thông tin', 'cohort' => 'K2025',
            'email' => $email, 'phone' => '0991234567', 'address' => 'Địa chỉ cũ',
            'credit_balance' => 100000, 'preferred_contact_method' => 'email',
        ], $overrides))->fresh();
    }

    protected function makeSection(array $overrides = [], string $courseCode = '', string $courseName = ''): CourseSection
    {
        $n = ++$this->sequence;
        $course = Course::create([
            'code' => $courseCode ?: "MH{$n}", 'name' => $courseName ?: "Môn số {$n}", 'credits' => 3,
        ]);

        return CourseSection::create(array_merge([
            'section_code' => "LOP-{$n}", 'course_id' => $course->id, 'term_id' => $this->term->id,
            'capacity' => 30, 'weekday' => 2, 'start_time' => '08:00', 'end_time' => '10:00',
            'room' => 'A101', 'status' => 'published',
        ], $overrides));
    }

    protected function enroll(Student $student, CourseSection $section, string $status = 'active'): Registration
    {
        return Registration::create(['student_id' => $student->id, 'section_id' => $section->id, 'status' => $status]);
    }

    protected function fill(CourseSection $section, int $count): void
    {
        for ($i = 0; $i < $count; $i++) {
            $this->enroll($this->makeStudent(), $section);
        }
    }

    protected function syncInvoice(Student $student): Invoice
    {
        return app(InvoiceService::class)->sync($student, $this->term);
    }

    protected function invoiceAmounts(Student $student): ?array
    {
        return Invoice::where('student_id', $student->id)->first()?->only(['base_amount', 'total_amount', 'status']);
    }
}