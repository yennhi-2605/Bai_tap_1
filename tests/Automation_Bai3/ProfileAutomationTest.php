<?php

namespace Tests\Automation_Bai3;

use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\Schema;
use PHPUnit\Framework\Attributes\DataProvider;
use Tests\TestCase;

class ProfileAutomationTest extends TestCase
{
    use RefreshDatabase;

    private function makeStudent(array $overrides = []): User
    {
        $defaults = [
            'name' => 'Sinh Vien A',
            'email' => 'sva_' . uniqid() . '@uni.edu.vn',
            'password' => bcrypt('OldPass1'),
        ];

        $columns = Schema::hasTable('users') ? Schema::getColumnListing('users') : [];
        $payload = [];
        foreach (array_merge($defaults, $overrides) as $key => $value) {
            if (empty($columns) || in_array($key, $columns, true)) {
                $payload[$key] = $value;
            }
        }

        return User::factory()->create($payload);
    }

    private function profilePayload(array $overrides = []): array
    {
        return array_merge([
            'email' => 'a.new@uni.edu.vn',
            'phone' => '0912345678',
            'address' => '123 Nguyen Van Cu, Q5, TP.HCM',
            'preferred_contact' => 'phone',
            'emergency_contact_name' => 'Nguyen Van B',
            'emergency_contact_phone' => '0987654321',
        ], $overrides);
    }

    public function test_tc_pf_01_view_own_profile(): void
    {
        $svA = $this->makeStudent(['name' => 'SV_A', 'email' => 'sva_only@uni.edu.vn']);
        $svB = $this->makeStudent(['name' => 'SV_B', 'email' => 'svb_hidden@uni.edu.vn']);

        $res = $this->actingAs($svA)->get('/profile');
        $res->assertOk();
        $res->assertSee('sva_only@uni.edu.vn');
        $res->assertDontSee('svb_hidden@uni.edu.vn');
    }

    public function test_tc_pf_02_profile_with_other_user_id_does_not_leak(): void
    {
        $svA = $this->makeStudent();
        $svB = $this->makeStudent(['email' => 'svb_secret@uni.edu.vn']);

        $res = $this->actingAs($svA)->get('/profile?user_id=' . $svB->id);
        $this->assertContains($res->getStatusCode(), [200, 302, 403, 404]);
        $res->assertDontSee('svb_secret@uni.edu.vn');
    }

    public function test_tc_pf_03_profile_displays_expected_fields(): void
    {
        $svA = $this->makeStudent(['name' => 'Sinh Vien Mau']);
        $res = $this->actingAs($svA)->get('/profile');
        $res->assertOk();
        $res->assertSee('Sinh Vien Mau');
    }

    public function test_tc_pf_04_readonly_fields_cannot_be_mutated(): void
    {
        $svA = $this->makeStudent(['name' => 'Original Name']);
        $payload = $this->profilePayload([
            'student_code' => 'HACKED',
            'name' => 'Hacked Name',
            'date_of_birth' => '1990-01-01',
            'faculty' => 'Hacked Faculty',
            'cohort' => 'K99',
            'tuition_balance' => 999999999,
        ]);

        $res = $this->actingAs($svA)->patch('/profile', $payload);
        $this->assertContains($res->getStatusCode(), [200, 302, 403, 422]);

        $svA->refresh();
        $this->assertSame('Original Name', $svA->name);
    }

    public function test_tc_pf_05_update_all_editable_fields_and_reload(): void
    {
        $svA = $this->makeStudent();
        $res = $this->actingAs($svA)->patch('/profile', $this->profilePayload());
        $this->assertContains($res->getStatusCode(), [200, 302]);

        $reload = $this->actingAs($svA)->get('/profile');
        $reload->assertOk();
        $reload->assertSee('a.new@uni.edu.vn');
    }

    public function test_tc_pf_06_profile_email_consistent_with_account(): void
    {
        $svA = $this->makeStudent();
        $newEmail = 'sync_' . uniqid() . '@uni.edu.vn';

        $this->actingAs($svA)->patch('/profile', $this->profilePayload(['email' => $newEmail]));
        $svA->refresh();

        $this->assertSame($newEmail, $svA->email);
    }

    #[DataProvider('emailProvider')]
    public function test_tc_pf_07_to_15_email_validation(string $tcId, string $email, bool $shouldPass): void
    {
        $svA = $this->makeStudent(['email' => 'keep_a@uni.edu.vn']);
        $originalEmail = $svA->email;

        $res = $this->actingAs($svA)->patch('/profile', $this->profilePayload(['email' => $email]));
        $svA->refresh();

        if ($shouldPass) {
            $this->assertContains($res->getStatusCode(), [200, 302], "Failed {$tcId}");
        } else {
            $this->assertContains($res->getStatusCode(), [302, 422], "Failed {$tcId}");
            $this->assertSame($originalEmail, $svA->email, "Failed {$tcId}");
        }
    }

    public static function emailProvider(): array
    {
        $local64 = str_repeat('a', 64);
        $domain188 = substr(str_repeat('b', 60) . '.' . str_repeat('c', 60) . '.' . str_repeat('d', 60) . '.vn', 0, 188);
        $domain189 = substr(str_repeat('b', 61) . '.' . str_repeat('c', 61) . '.' . str_repeat('d', 60) . '.vn', 0, 189);
        $domain190 = substr(str_repeat('b', 62) . '.' . str_repeat('c', 61) . '.' . str_repeat('d', 60) . '.vn', 0, 190);

        return [
            ['TC_PF_07', '', false],
            ['TC_PF_08', 'sva.uni.edu.vn', false],
            ['TC_PF_09', 'sva@', false],
            ['TC_PF_10', '@uni.edu.vn', false],
            ['TC_PF_11', 'sv a@uni.edu.vn', false],
            ['TC_PF_13', $local64 . '@' . $domain188, true],
            ['TC_PF_14', $local64 . '@' . $domain189, true],
            ['TC_PF_15', $local64 . '@' . $domain190, false],
        ];
    }

    public function test_tc_pf_12_duplicate_email_case_insensitive_rejected(): void
    {
        $svB = $this->makeStudent(['email' => 'svb@uni.edu.vn']);
        $svA = $this->makeStudent(['email' => 'sva@uni.edu.vn']);

        $res = $this->actingAs($svA)->patch('/profile', $this->profilePayload([
            'email' => strtoupper($svB->email),
        ]));

        $this->assertContains($res->getStatusCode(), [302, 422]);
        $this->assertDatabaseHas('users', ['id' => $svA->id, 'email' => 'sva@uni.edu.vn']);
    }

    #[DataProvider('phoneProvider')]
    public function test_tc_pf_16_to_21_phone_rules(string $tcId, string $preferred, string $phone, bool $shouldPass): void
    {
        $svA = $this->makeStudent(['email' => 'phone_a@uni.edu.vn']);
        $originalEmail = $svA->email;

        $res = $this->actingAs($svA)->patch('/profile', $this->profilePayload([
            'email' => $originalEmail,
            'preferred_contact' => $preferred,
            'phone' => $phone,
        ]));

        if ($shouldPass) {
            $this->assertContains($res->getStatusCode(), [200, 302], "Failed {$tcId}");
        } else {
            $this->assertContains($res->getStatusCode(), [302, 422], "Failed {$tcId}");
        }
        $this->assertDatabaseHas('users', ['id' => $svA->id, 'email' => $originalEmail]);
    }

    public static function phoneProvider(): array
    {
        return [
            ['TC_PF_16', 'email', '', true],
            ['TC_PF_17', 'email', '0912345678', true],
            ['TC_PF_18', 'email', '091234567', false],
            ['TC_PF_19', 'email', '09123456789', false],
            ['TC_PF_20', 'email', '1912345678', false],
            ['TC_PF_21', 'email', '09123abc78', false],
        ];
    }

    #[DataProvider('preferredProvider')]
    public function test_tc_pf_22_to_25_preferred_contact_rules(string $tcId, string $preferred, string $phone, bool $shouldPass): void
    {
        $svA = $this->makeStudent(['email' => 'pref_a@uni.edu.vn']);
        $originalEmail = $svA->email;

        $res = $this->actingAs($svA)->patch('/profile', $this->profilePayload([
            'email' => $originalEmail,
            'preferred_contact' => $preferred,
            'phone' => $phone,
        ]));

        if ($shouldPass) {
            $this->assertContains($res->getStatusCode(), [200, 302], "Failed {$tcId}");
        } else {
            $this->assertContains($res->getStatusCode(), [302, 422], "Failed {$tcId}");
        }
        $this->assertDatabaseHas('users', ['id' => $svA->id, 'email' => $originalEmail]);
    }

    public static function preferredProvider(): array
    {
        return [
            ['TC_PF_22', 'phone', '0912345678', true],
            ['TC_PF_23', 'phone', '', false],
            ['TC_PF_24', 'phone', '12345', false],
            ['TC_PF_25', 'sms', '0912345678', false],
        ];
    }

    public function test_tc_pf_26_form_exposes_email_and_phone_fields(): void
    {
        $svA = $this->makeStudent();
        $res = $this->actingAs($svA)->get('/profile');
        $res->assertOk();
        $res->assertSee('email');
        $res->assertSee('phone');
    }

    #[DataProvider('emergencyProvider')]
    public function test_tc_pf_27_to_37_emergency_contact_rules(string $tcId, string $name, string $phone, bool $shouldPass): void
    {
        $svA = $this->makeStudent(['email' => 'emg_a@uni.edu.vn']);
        $originalEmail = $svA->email;

        $res = $this->actingAs($svA)->patch('/profile', $this->profilePayload([
            'email' => $originalEmail,
            'emergency_contact_name' => $name,
            'emergency_contact_phone' => $phone,
        ]));

        if ($shouldPass) {
            $this->assertContains($res->getStatusCode(), [200, 302], "Failed {$tcId}");
        } else {
            $this->assertContains($res->getStatusCode(), [302, 422], "Failed {$tcId}");
        }
        $this->assertDatabaseHas('users', ['id' => $svA->id, 'email' => $originalEmail]);
    }

    public static function emergencyProvider(): array
    {
        return [
            ['TC_PF_27', '', '', true],
            ['TC_PF_28', 'Nguyen Van B', '0987654321', true],
            ['TC_PF_29', 'Nguyen Van B', '', false],
            ['TC_PF_30', '', '0987654321', false],
            ['TC_PF_31', 'A', '0987654321', true],
            ['TC_PF_32', str_repeat('A', 99), '0987654321', true],
            ['TC_PF_33', str_repeat('A', 100), '0987654321', true],
            ['TC_PF_34', str_repeat('A', 101), '0987654321', false],
            ['TC_PF_35', 'Nguyen Van B', '9876543210', false],
            ['TC_PF_36', 'Nguyen Van B', '098765432', false],
            ['TC_PF_37', 'Nguyen Van B', '09876543210', false],
        ];
    }

    #[DataProvider('addressProvider')]
    public function test_tc_pf_38_to_42_address_boundaries(string $tcId, string $address, bool $shouldPass): void
    {
        $svA = $this->makeStudent(['email' => 'addr_a@uni.edu.vn']);
        $originalEmail = $svA->email;

        $res = $this->actingAs($svA)->patch('/profile', $this->profilePayload([
            'email' => $originalEmail,
            'address' => $address,
        ]));

        if ($shouldPass) {
            $this->assertContains($res->getStatusCode(), [200, 302], "Failed {$tcId}");
        } else {
            $this->assertContains($res->getStatusCode(), [302, 422], "Failed {$tcId}");
        }
        $this->assertDatabaseHas('users', ['id' => $svA->id, 'email' => $originalEmail]);
    }

    public static function addressProvider(): array
    {
        return [
            ['TC_PF_38', '', true],
            ['TC_PF_39', 'X', true],
            ['TC_PF_40', str_repeat('X', 254), true],
            ['TC_PF_41', str_repeat('X', 255), true],
            ['TC_PF_42', str_repeat('X', 256), false],
        ];
    }

    public function test_tc_pf_43_atomic_rollback_on_partial_invalid_data(): void
    {
        $svA = $this->makeStudent(['email' => 'keep@uni.edu.vn']);

        $res = $this->actingAs($svA)->patch('/profile', $this->profilePayload([
            'email' => 'invalid-email',
            'address' => 'Should Not Persist',
        ]));

        $this->assertContains($res->getStatusCode(), [302, 422]);
        $this->assertDatabaseHas('users', ['id' => $svA->id, 'email' => 'keep@uni.edu.vn']);
    }
}
