<?php

namespace Tests\Automation_Bai3;

use App\Models\Student;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Hash;
use PHPUnit\Framework\Attributes\DataProvider;

/** TC_PW_01 đến TC_PW_19 */
class PasswordAutomationTest extends Bai3TestCase
{
    private function change(Student $student, string $current, string $new, ?string $confirm = null)
    {
        return $this->actingAs($student->user)->from('/profile')->put('/profile/password', [
            'current_password' => $current,
            'password' => $new,
            'password_confirmation' => $confirm ?? $new,
        ]);
    }

    private function assertPassword(string $plain, Student $student): void
    {
        $this->assertTrue(Hash::check($plain, $student->user->fresh()->password), 'Mật khẩu đang lưu không đúng');
    }

    public function test_TC_PW_01_sai_mat_khau_hien_tai(): void
    {
        $a = $this->makeStudent();
        $this->change($a, 'Wrong123', 'NewPass1')->assertSessionHasErrors('current_password');
        $this->assertPassword(self::PASSWORD, $a);
    }

    public function test_TC_PW_02_bo_trong_mat_khau_hien_tai(): void
    {
        $a = $this->makeStudent();
        $this->change($a, '', 'NewPass1')->assertSessionHasErrors('current_password');
        $this->assertPassword(self::PASSWORD, $a);
    }

    #[DataProvider('validPasswords')]
    public function test_mat_khau_moi_hop_le(string $new): void
    {
        $a = $this->makeStudent();
        $this->change($a, self::PASSWORD, $new)->assertSessionHasNoErrors();
        $this->assertPassword($new, $a);
    }

    public static function validPasswords(): array
    {
        return [
            'TC_PW_04' => ['Abc12345'],
            'TC_PW_05' => ['Abc123456'],
            'TC_PW_06' => [str_repeat('a', 62).'1'],
            'TC_PW_07' => [str_repeat('a', 63).'1'],
        ];
    }

    #[DataProvider('invalidPasswords')]
    public function test_mat_khau_moi_khong_hop_le(string $new, ?string $confirm = null): void
    {
        $a = $this->makeStudent();
        $this->change($a, self::PASSWORD, $new, $confirm)->assertSessionHasErrors('password');
        $this->assertPassword(self::PASSWORD, $a);
    }

    public static function invalidPasswords(): array
    {
        return [
            'TC_PW_03' => ['Abc1234'],
            'TC_PW_08' => [str_repeat('a', 64).'1'],
            'TC_PW_09' => ['Abcdefgh'],
            'TC_PW_10' => ['12345678'],
            'TC_PW_11' => ['NewPass1', 'NewPass2'],
            'TC_PW_12' => ['NewPass1', 'newPass1'],
            'TC_PW_13' => [self::PASSWORD],
        ];
    }

    public function test_TC_PW_14_o_mat_khau_che_ky_tu(): void
    {
        $html = $this->actingAs($this->makeStudent()->user)->get('/profile')->assertOk()->getContent();
        foreach (['current_password', 'password', 'password_confirmation'] as $name) {
            $this->assertStringContainsString('type="password" name="'.$name.'"', $html);
        }
    }

    public function test_TC_PW_15_luu_dang_bam(): void
    {
        $a = $this->makeStudent();
        $this->change($a, self::PASSWORD, 'NewPass1')->assertSessionHasNoErrors();
        $this->assertNotSame('NewPass1', $a->user->fresh()->password);
        $this->assertPassword('NewPass1', $a);
    }

    public function test_TC_PW_16_giu_phien_hien_tai(): void
    {
        $a = $this->makeStudent();
        $this->change($a, self::PASSWORD, 'NewPass1')->assertSessionHasNoErrors();
        $this->assertAuthenticated();
        $this->get('/profile')->assertOk();
    }

    /** Giả lập phiên thứ hai bằng một dòng trong bảng sessions. */
    public function test_TC_PW_17_ket_thuc_phien_khac(): void
    {
        $a = $this->makeStudent();
        DB::table('sessions')->insert([
            'id' => 'phien-khac', 'user_id' => $a->user_id, 'payload' => '', 'last_activity' => time(),
        ]);
        $this->change($a, self::PASSWORD, 'NewPass1')->assertSessionHasNoErrors();
        $this->assertDatabaseMissing('sessions', ['id' => 'phien-khac']);
    }

    private function loginAfterChange(string $password): void
    {
        $a = $this->makeStudent();
        $this->change($a, self::PASSWORD, 'NewPass1')->assertSessionHasNoErrors();
        $this->app['auth']->guard()->logout();
        $this->post('/login', ['login' => $a->user->username, 'password' => $password]);
    }

    public function test_TC_PW_18_mat_khau_cu_het_hieu_luc(): void
    {
        $this->loginAfterChange(self::PASSWORD);
        $this->assertGuest();
    }

    public function test_TC_PW_19_mat_khau_moi_dung_duoc(): void
    {
        $this->loginAfterChange('NewPass1');
        $this->assertAuthenticated();
    }
}