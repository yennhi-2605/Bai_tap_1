<?php

namespace Tests\Automation_Bai3;

use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\Hash;
use PHPUnit\Framework\Attributes\DataProvider;
use Tests\TestCase;

class PasswordAutomationTest extends TestCase
{
    use RefreshDatabase;

    private function makeUser(string $plain = 'OldPass1'): User
    {
        return User::factory()->create([
            'email' => 'pw_' . uniqid() . '@uni.edu.vn',
            'password' => Hash::make($plain),
        ]);
    }

    private function sendPasswordChange(User $user, string $current, string $new, string $confirm)
    {
        return $this->actingAs($user)->put('/profile/password', [
            'current_password' => $current,
            'password' => $new,
            'password_confirmation' => $confirm,
        ]);
    }

    public function test_tc_pw_01_wrong_current_password(): void
    {
        $user = $this->makeUser('OldPass1');
        $res = $this->sendPasswordChange($user, 'Wrong123', 'NewPass1', 'NewPass1');

        $this->assertContains($res->getStatusCode(), [302, 422]);
        $this->assertTrue(Hash::check('OldPass1', $user->fresh()->password));
    }

    public function test_tc_pw_02_empty_current_password(): void
    {
        $user = $this->makeUser('OldPass1');
        $res = $this->sendPasswordChange($user, '', 'NewPass1', 'NewPass1');

        $this->assertContains($res->getStatusCode(), [302, 422]);
        $this->assertTrue(Hash::check('OldPass1', $user->fresh()->password));
    }

    #[DataProvider('passwordPolicyProvider')]
    public function test_tc_pw_03_to_13_password_rules(string $tcId, string $new, string $confirm, bool $shouldPass): void
    {
        $user = $this->makeUser('OldPass1');
        $res = $this->sendPasswordChange($user, 'OldPass1', $new, $confirm);
        $fresh = $user->fresh();

        if ($shouldPass) {
            $this->assertContains($res->getStatusCode(), [200, 302], "Failed {$tcId}");
            $this->assertTrue(Hash::check($new, $fresh->password), "Failed {$tcId}");
        } else {
            $this->assertContains($res->getStatusCode(), [302, 422], "Failed {$tcId}");
            $this->assertTrue(Hash::check('OldPass1', $fresh->password), "Failed {$tcId}");
        }
    }

    public static function passwordPolicyProvider(): array
    {
        return [
            ['TC_PW_03', 'Abc1234', 'Abc1234', false],
            ['TC_PW_04', 'Abc12345', 'Abc12345', true],
            ['TC_PW_05', 'Abc123456', 'Abc123456', true],
            ['TC_PW_06', str_repeat('a', 62) . '1', str_repeat('a', 62) . '1', true],
            ['TC_PW_07', str_repeat('a', 63) . '1', str_repeat('a', 63) . '1', true],
            ['TC_PW_08', str_repeat('a', 64) . '1', str_repeat('a', 64) . '1', false],
            ['TC_PW_09', 'Abcdefgh', 'Abcdefgh', false],
            ['TC_PW_10', '12345678', '12345678', false],
            ['TC_PW_11', 'NewPass1', 'NewPass2', false],
            ['TC_PW_12', 'NewPass1', 'newPass1', false],
            ['TC_PW_13', 'OldPass1', 'OldPass1', false],
        ];
    }

    public function test_tc_pw_14_password_inputs_masked(): void
    {
        $user = $this->makeUser('OldPass1');
        $res = $this->actingAs($user)->get('/profile');
        $res->assertOk();
        $res->assertSee('type="password"', false);
    }

    public function test_tc_pw_15_password_stored_as_hash(): void
    {
        $user = $this->makeUser('OldPass1');
        $this->sendPasswordChange($user, 'OldPass1', 'NewPass1', 'NewPass1');

        $fresh = $user->fresh();
        $this->assertNotSame('NewPass1', $fresh->password);
        $this->assertTrue(Hash::check('NewPass1', $fresh->password));
    }

    public function test_tc_pw_16_current_session_kept(): void
    {
        $user = $this->makeUser('OldPass1');
        $this->sendPasswordChange($user, 'OldPass1', 'NewPass1', 'NewPass1');

        $this->actingAs($user->fresh())->get('/profile')->assertOk();
    }

    public function test_tc_pw_17_other_sessions_logout_note(): void
    {
        $this->markTestIncomplete('TC_PW_17: cần kiểm tra đa phiên trình duyệt / session store.');
    }

    public function test_tc_pw_18_old_password_rejected_after_change(): void
    {
        $user = $this->makeUser('OldPass1');
        $this->sendPasswordChange($user, 'OldPass1', 'NewPass1', 'NewPass1');

        $res = $this->post('/login', [
            'email' => $user->email,
            'password' => 'OldPass1',
        ]);
        $this->assertNotSame(200, $res->getStatusCode());
    }

    public function test_tc_pw_19_new_password_works(): void
    {
        $user = $this->makeUser('OldPass1');
        $this->sendPasswordChange($user, 'OldPass1', 'NewPass1', 'NewPass1');

        $res = $this->post('/login', [
            'email' => $user->email,
            'password' => 'NewPass1',
        ]);
        $this->assertContains($res->getStatusCode(), [200, 302]);
    }
}
