<?php

namespace Tests\Feature;

use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

class SmokeTest extends TestCase
{
    use RefreshDatabase;

    public function test_landing_page_loads(): void
    {
        $this->get('/')->assertOk();
    }

    public function test_login_page_loads(): void
    {
        $this->get('/login')->assertOk()->assertSee('Login');
    }

    public function test_public_registration_is_disabled(): void
    {
        // Employees are onboarded by HR only — the register route is removed.
        $this->get('/register')->assertNotFound();
        $this->post('/register', [])->assertNotFound();
    }
}
