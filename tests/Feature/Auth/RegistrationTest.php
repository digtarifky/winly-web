<?php

namespace Tests\Feature\Auth;

use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

class RegistrationTest extends TestCase
{
    use RefreshDatabase;

    public function test_registration_screen_can_be_rendered(): void
    {
        $response = $this->get('/masuk');

        $response->assertStatus(200);
        $response->assertSee('Masuk / Daftar dengan Google');
    }

    public function test_direct_form_registration_is_not_available(): void
    {
        // Direct form registration is not supported, only Google OAuth
        $response = $this->post('/masuk', [
            'name' => 'Test User',
            'email' => 'test@example.com',
            'password' => 'password',
            'password_confirmation' => 'password',
            'role' => 'peserta',
            'register' => '1',
        ]);

        $response->assertStatus(405);
        $this->assertDatabaseMissing('users', ['email' => 'test@example.com']);
    }
}
