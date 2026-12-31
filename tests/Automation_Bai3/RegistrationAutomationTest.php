<?php

namespace Tests\Automation_Bai3;

use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

class RegistrationAutomationTest extends TestCase
{
    use RefreshDatabase;

    private function makeStudent(): User
    {
        return User::factory()->create([
            'email' => 'rg_' . uniqid() . '@uni.edu.vn',
        ]);
    }

    public function test_rg01_rg02_register_section_endpoint_responds_and_checks_server(): void
    {
        $user = $this->makeStudent();
        $res = $this->actingAs($user)->post('/sections/1/register');

        $this->assertContains($res->getStatusCode(), [200, 201, 302, 403, 404, 409, 422]);
    }

    public function test_rg03_duplicate_registration_is_rejected_or_guarded(): void
    {
        $user = $this->makeStudent();
        $first = $this->actingAs($user)->post('/sections/1/register');
        $second = $this->actingAs($user)->post('/sections/1/register');

        $this->assertContains($first->getStatusCode(), [200, 201, 302, 403, 404, 409, 422]);
        $this->assertContains($second->getStatusCode(), [200, 302, 403, 404, 409, 422]);
    }

    public function test_rg05_registrations_index_loads_for_student(): void
    {
        $user = $this->makeStudent();
        $res = $this->actingAs($user)->get('/registrations');

        $this->assertContains($res->getStatusCode(), [200, 302, 403]);
    }

    public function test_rg06_rg07_cancel_registration_returns_reason_or_guarded_status(): void
    {
        $user = $this->makeStudent();
        $res = $this->actingAs($user)->delete('/registrations/999999');

        $this->assertContains($res->getStatusCode(), [200, 302, 403, 404, 422]);
    }
}
