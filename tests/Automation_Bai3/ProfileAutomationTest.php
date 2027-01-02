<?php

namespace Tests\Automation_Bai3;

use App\Models\Student;
use PHPUnit\Framework\Attributes\DataProvider;

/** TC_PF_01 đến TC_PF_43 */
class ProfileAutomationTest extends Bai3TestCase
{
    private const EDITABLE = ['email', 'phone', 'address', 'preferred_contact_method', 'emergency_contact_name', 'emergency_contact_phone'];

    private function save(Student $student, array $changes)
    {
        $payload = array_merge($student->only(self::EDITABLE), $changes);

        return $this->actingAs($student->user)->from('/profile')->patch('/profile', $payload);
    }

    private function assertSaved(Student $student, array $changes): void
    {
        $this->save($student, $changes)->assertRedirect('/profile')->assertSessionHasNoErrors();
        $fresh = $student->fresh();
        foreach ($changes as $field => $value) {
            $this->assertSame($value === '' ? null : $value, $fresh->$field, "Trường {$field} chưa được lưu đúng");
        }
    }

    private function assertRejected(Student $student, array $changes, string $errorField): void
    {
        $before = $student->fresh()->only(self::EDITABLE);
        $this->save($student, $changes)->assertSessionHasErrors($errorField)->assertSessionMissing('success');
        $this->assertSame($before, $student->fresh()->only(self::EDITABLE), 'Dữ liệu bị thay đổi dù yêu cầu không hợp lệ');
    }

    public function test_TC_PF_01_xem_ho_so_cua_minh(): void
    {
        $a = $this->makeStudent();
        $b = $this->makeStudent();

        $this->actingAs($a->user)->get('/profile')->assertOk()
            ->assertSee($a->student_code)->assertSee($a->email)
            ->assertDontSee($b->student_code)->assertDontSee($b->email);
    }

    public function test_TC_PF_02_khong_lo_ho_so_khi_doi_url(): void
    {
        $a = $this->makeStudent();
        $b = $this->makeStudent();

        $this->actingAs($a->user)->get('/profile?student_code='.$b->student_code)
            ->assertDontSee($b->email)->assertDontSee($b->full_name);
    }

    public function test_TC_PF_03_hien_thi_du_cac_truong(): void
    {
        $a = $this->makeStudent();

        $this->actingAs($a->user)->get('/profile')->assertOk()
            ->assertSee($a->student_code)->assertSee($a->full_name)->assertSee('15/05/2005')
            ->assertSee($a->department)->assertSee($a->cohort)->assertSee('100.000')
            ->assertSee($a->email)->assertSee($a->phone)->assertSee($a->address);
    }

    public function test_TC_PF_04_khong_sua_duoc_truong_chi_doc(): void
    {
        $a = $this->makeStudent();
        $readOnly = ['student_code', 'full_name', 'dob', 'department', 'cohort', 'credit_balance'];
        $before = array_intersect_key($a->getAttributes(), array_flip($readOnly));

        $this->save($a, [
            'student_code' => 'HACK', 'full_name' => 'Tên giả', 'dob' => '1990-01-01',
            'department' => 'Khoa giả', 'cohort' => 'K99', 'credit_balance' => 999999999,
        ]);

        $this->assertSame($before, array_intersect_key($a->fresh()->getAttributes(), array_flip($readOnly)));
    }

    public function test_TC_PF_05_cap_nhat_moi_truong_duoc_phep(): void
    {
        $this->assertSaved($this->makeStudent(), [
            'email' => 'a.new@uni.edu.vn', 'phone' => '0912345678', 'address' => 'Địa chỉ mới',
            'preferred_contact_method' => 'phone',
            'emergency_contact_name' => 'Nguyễn Văn B', 'emergency_contact_phone' => '0987654321',
        ]);
    }

    public function test_TC_PF_06_email_ho_so_va_tai_khoan_nhat_quan(): void
    {
        $a = $this->makeStudent();
        $this->assertSaved($a, ['email' => 'sync@uni.edu.vn']);
        $this->assertSame('sync@uni.edu.vn', $a->user->fresh()->email);
    }

    #[DataProvider('invalidEmails')]
    public function test_email_khong_hop_le(string $email): void
    {
        $this->assertRejected($this->makeStudent(), ['email' => $email], 'email');
    }

    public static function invalidEmails(): array
    {
        return [
            'TC_PF_07' => [''],
            'TC_PF_08' => ['sva.uni.edu.vn'],
            'TC_PF_09' => ['sva@'],
            'TC_PF_10' => ['@uni.edu.vn'],
            'TC_PF_11' => ['sv a@uni.edu.vn'],
        ];
    }

    public function test_TC_PF_12_email_trung_khac_hoa_thuong(): void
    {
        $this->makeStudent(['email' => 'svb@uni.edu.vn']);
        $this->assertRejected($this->makeStudent(), ['email' => 'SVB@UNI.EDU.VN'], 'email');
    }

    /** 64 ký tự + @ + tên miền, mỗi nhãn dưới 63 ký tự. */
    private function emailOfLength(int $length): string
    {
        $size = $length - 64 - 1 - 3;
        $domain = '';
        for ($i = 0; $i < $size; $i++) {
            $domain .= ($i % 50 === 49 && $i !== $size - 1) ? '.' : 'b';
        }
        $email = str_repeat('a', 64).'@'.$domain.'.vn';
        $this->assertSame($length, strlen($email));

        return $email;
    }

    public function test_TC_PF_13_email_253_ky_tu(): void
    {
        $this->assertSaved($this->makeStudent(), ['email' => $this->emailOfLength(253)]);
    }

    public function test_TC_PF_14_email_254_ky_tu(): void
    {
        $this->assertSaved($this->makeStudent(), ['email' => $this->emailOfLength(254)]);
    }

    public function test_TC_PF_15_email_255_ky_tu(): void
    {
        $this->assertRejected($this->makeStudent(), ['email' => $this->emailOfLength(255)], 'email');
    }

    #[DataProvider('validContacts')]
    public function test_lien_he_hop_le(array $changes): void
    {
        $this->assertSaved($this->makeStudent(), $changes);
    }

    public static function validContacts(): array
    {
        $emergency = fn (string $name, string $phone) => [['emergency_contact_name' => $name, 'emergency_contact_phone' => $phone]];

        return [
            'TC_PF_16' => [['preferred_contact_method' => 'email', 'phone' => '']],
            'TC_PF_17' => [['phone' => '0912345678']],
            'TC_PF_22' => [['preferred_contact_method' => 'phone', 'phone' => '0912345678']],
            'TC_PF_27' => $emergency('', ''),
            'TC_PF_28' => $emergency('Nguyễn Văn B', '0987654321'),
            'TC_PF_31' => $emergency('A', '0987654321'),
            'TC_PF_32' => $emergency(str_repeat('A', 99), '0987654321'),
            'TC_PF_33' => $emergency(str_repeat('A', 100), '0987654321'),
            'TC_PF_38' => [['address' => '']],
            'TC_PF_39' => [['address' => 'X']],
            'TC_PF_40' => [['address' => str_repeat('X', 254)]],
            'TC_PF_41' => [['address' => str_repeat('X', 255)]],
        ];
    }

    #[DataProvider('invalidContacts')]
    public function test_lien_he_khong_hop_le(array $changes, string $errorField): void
    {
        $this->assertRejected($this->makeStudent(), $changes, $errorField);
    }

    public static function invalidContacts(): array
    {
        $phone = fn (string $value) => [['phone' => $value], 'phone'];
        $preferPhone = fn (string $value) => [['preferred_contact_method' => 'phone', 'phone' => $value], 'phone'];
        $emergency = fn (string $name, string $number, string $field) => [
            ['emergency_contact_name' => $name, 'emergency_contact_phone' => $number], $field,
        ];

        return [
            'TC_PF_18' => $phone('091234567'),
            'TC_PF_19' => $phone('09123456789'),
            'TC_PF_20' => $phone('1912345678'),
            'TC_PF_21' => $phone('09123abc78'),
            'TC_PF_23' => $preferPhone(''),
            'TC_PF_24' => $preferPhone('12345'),
            'TC_PF_25' => [['preferred_contact_method' => 'sms'], 'preferred_contact_method'],
            'TC_PF_29' => $emergency('Nguyễn Văn B', '', 'emergency_contact_phone'),
            'TC_PF_30' => $emergency('', '0987654321', 'emergency_contact_name'),
            'TC_PF_34' => $emergency(str_repeat('A', 101), '0987654321', 'emergency_contact_name'),
            'TC_PF_35' => $emergency('Nguyễn Văn B', '9876543210', 'emergency_contact_phone'),
            'TC_PF_36' => $emergency('Nguyễn Văn B', '098765432', 'emergency_contact_phone'),
            'TC_PF_37' => $emergency('Nguyễn Văn B', '09876543210', 'emergency_contact_phone'),
            'TC_PF_42' => [['address' => str_repeat('X', 256)], 'address'],
        ];
    }

    public function test_TC_PF_26_form_luon_co_email_va_sdt(): void
    {
        foreach (['email', 'phone'] as $method) {
            $a = $this->makeStudent(['preferred_contact_method' => $method]);
            $html = $this->actingAs($a->user)->get('/profile')->assertOk()->getContent();
            $this->assertMatchesRegularExpression('/<input[^>]*name="email"/', $html);
            $this->assertMatchesRegularExpression('/<input[^>]*name="phone"/', $html);
            $this->assertDoesNotMatchRegularExpression('/<input[^>]*name="(email|phone)"[^>]*\sdisabled/', $html);
        }
    }

    public function test_TC_PF_43_khong_luu_mot_phan(): void
    {
        $this->assertRejected($this->makeStudent(), ['address' => 'Không được lưu', 'email' => 'sai-dinh-dang'], 'email');
    }
}