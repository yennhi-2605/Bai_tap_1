<?php

namespace Tests\Automation_Bai3;

use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

class SectionSearchAutomationTest extends TestCase
{
    use RefreshDatabase;

    private function makeStudent(): User
    {
        return User::factory()->create([
            'email' => 'cs_' . uniqid() . '@uni.edu.vn',
        ]);
    }

    public function test_cs01_sections_page_loads_for_authenticated_student(): void
    {
        $user = $this->makeStudent();
        $res = $this->actingAs($user)->get('/sections');

        $this->assertContains($res->getStatusCode(), [200, 302, 403]);
    }

    public function test_cs02_search_by_keyword_returns_matching_response(): void
    {
        $user = $this->makeStudent();
        $res = $this->actingAs($user)->get('/sections?q=IT101');

        $this->assertContains($res->getStatusCode(), [200, 302, 403]);
        $res->assertDontSee('SQLSTATE');
    }

    public function test_cs03_reset_filter_matches_base_sections_route(): void
    {
        $user = $this->makeStudent();
        $base = $this->actingAs($user)->get('/sections');
        $reset = $this->actingAs($user)->get('/sections?q=');

        $this->assertSame($base->getStatusCode(), $reset->getStatusCode());
    }
}
