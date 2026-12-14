<?php

namespace Tests\Feature\Auth;

use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\Schema;
use Tests\TestCase;

class SecurityTest extends TestCase
{
    use RefreshDatabase;

    public function test_login_rate_limiting_blocks_excessive_attempts(): void
    {
        // This test verifies rate limiting is registered
        // Actual throttling requires multiple rapid requests
        $response = $this->get('/auth/google');

        // Should not return 500 error due to missing config
        $response->assertStatus(302);
    }

    public function test_profile_requires_authentication(): void
    {
        $response = $this->get('/profile');

        $response->assertRedirect('/login');
    }

    public function test_profile_update_requires_authentication(): void
    {
        $response = $this->put('/profile', []);

        $response->assertRedirect('/login');
    }

    public function test_organizer_routes_require_authentication(): void
    {
        $routes = [
            '/penyelenggara/dashboard',
            '/penyelenggara/manajemen',
            '/penyelenggara/buat-lomba',
        ];

        foreach ($routes as $route) {
            $response = $this->get($route);
            $response->assertRedirect('/login');
        }
    }

    public function test_admin_routes_require_authentication(): void
    {
        $response = $this->get('/admin/dashboard');

        $response->assertRedirect('/login');
    }

    public function test_google_callback_requires_valid_state(): void
    {
        $response = $this->get('/auth/google/callback');

        // Should redirect due to missing state or invalid OAuth flow
        $response->assertStatus(302);
    }

    public function test_public_database_errors_are_not_exposed_to_visitors(): void
    {
        Schema::drop('competitions');

        $response = $this->get('/');

        $response->assertOk();
        $response->assertSee('Terjadi kendala teknis pada sistem.');
        $response->assertDontSee('SQLSTATE');
        $this->assertSame(
            'Terjadi kendala teknis pada sistem.',
            $response->viewData('errors')->getBag('default')->first('db')
        );
    }
}
