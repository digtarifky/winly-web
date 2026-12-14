<?php

namespace Tests\Feature\Auth;

use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Laravel\Socialite\Facades\Socialite;
use Laravel\Socialite\Two\User as SocialiteUser;
use Tests\TestCase;

class AuthenticationTest extends TestCase
{
    use RefreshDatabase;

    public function test_login_screen_can_be_rendered(): void
    {
        $response = $this->get('/masuk');

        $response->assertStatus(200);
        $response->assertSee('Masuk / Daftar dengan Google');
    }

    public function test_users_cannot_authenticate_with_invalid_google_state(): void
    {
        $response = $this->get('/auth/google/callback');

        $response->assertStatus(302);
        $this->assertGuest();
    }

    public function test_users_can_logout(): void
    {
        $user = User::factory()->create();

        $response = $this->actingAs($user)->post('/logout');

        $this->assertGuest();
        $response->assertRedirect('/');
    }

    public function test_google_callback_rejects_unverified_email(): void
    {
        $socialiteUser = new SocialiteUser();
        $socialiteUser->id = 'google-123';
        $socialiteUser->name = 'Unverified User';
        $socialiteUser->email = 'unverified@example.com';
        $socialiteUser->user = ['email_verified' => false];

        Socialite::shouldReceive('driver->user')->once()->andReturn($socialiteUser);

        $response = $this->get('/auth/google/callback');

        $response->assertRedirect(route('auth'));
        $response->assertSessionHasErrors('google');
        $this->assertGuest();
    }

    public function test_google_callback_blocks_auto_link_for_admin_account(): void
    {
        User::factory()->create([
            'email' => 'admin@winly.test',
            'role' => 'admin',
            'google_id' => null,
        ]);

        $socialiteUser = new SocialiteUser();
        $socialiteUser->id = 'google-admin-999';
        $socialiteUser->name = 'Admin';
        $socialiteUser->email = 'admin@winly.test';
        $socialiteUser->user = ['email_verified' => true];

        Socialite::shouldReceive('driver->user')->once()->andReturn($socialiteUser);

        $response = $this->get('/auth/google/callback');

        $response->assertRedirect(route('auth'));
        $response->assertSessionHasErrors('google');
        $this->assertGuest();
    }

    public function test_google_callback_blocks_auto_link_when_different_google_id_exists(): void
    {
        User::factory()->create([
            'email' => 'peserta@winly.test',
            'role' => 'peserta',
            'google_id' => 'google-original-111',
        ]);

        $socialiteUser = new SocialiteUser();
        $socialiteUser->id = 'google-attacker-222';
        $socialiteUser->name = 'Peserta';
        $socialiteUser->email = 'peserta@winly.test';
        $socialiteUser->user = ['email_verified' => true];

        Socialite::shouldReceive('driver->user')->once()->andReturn($socialiteUser);

        $response = $this->get('/auth/google/callback');

        $response->assertRedirect(route('auth'));
        $response->assertSessionHasErrors('google');
        $this->assertGuest();
    }

    public function test_login_rate_limiter_blocks_after_five_attempts(): void
    {
        for ($i = 0; $i < 5; $i++) {
            $this->get('/auth/google/callback');
        }

        $response = $this->get('/auth/google/callback');
        $response->assertStatus(429);
    }

    public function test_logout_requires_authentication(): void
    {
        $response = $this->post('/logout');

        $response->assertRedirect(route('login'));
        $this->assertGuest();
    }

    public function test_logout_invalidates_session_and_regenerates_token(): void
    {
        $user = User::factory()->create();

        $this->actingAs($user);
        $oldToken = session()->token();

        $response = $this->post('/logout');

        $this->assertGuest();
        $response->assertRedirect('/');
        $this->assertNotEquals($oldToken, session()->token());
    }

    public function test_admin_login_disables_remember_me_cookie(): void
    {
        $admin = User::factory()->create([
            'email' => 'admin.session@winly.test',
            'role' => 'admin',
            'google_id' => 'google-admin-session',
        ]);

        $socialiteUser = new SocialiteUser();
        $socialiteUser->id = 'google-admin-session';
        $socialiteUser->name = 'Admin Session';
        $socialiteUser->email = 'admin.session@winly.test';
        $socialiteUser->user = ['email_verified' => true];

        Socialite::shouldReceive('driver->user')->once()->andReturn($socialiteUser);

        $response = $this->get('/auth/google/callback');

        $response->assertRedirect(route('admin.dashboard'));
        $this->assertAuthenticatedAs($admin);
        $this->assertNull($admin->fresh()->remember_token);
    }

    public function test_session_security_config_defaults(): void
    {
        $this->assertEquals(60, config('session.lifetime'));
        $this->assertTrue(config('session.encrypt'));
        $this->assertTrue(config('session.http_only'));
        $this->assertEquals('lax', config('session.same_site'));
    }
}
