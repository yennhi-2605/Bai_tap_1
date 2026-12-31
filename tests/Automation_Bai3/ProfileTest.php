<?php
namespace Tests\Automation_Bai3;
use Tests\TestCase;
class ProfileTest extends TestCase { public function test_guest_cannot_access_profile(): void { $r = $this->get('/profile'); $this->assertTrue(in_array($r->status(), [302, 401, 403])); } }
