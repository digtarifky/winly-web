<?php

namespace Tests\Feature\Auth;

use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Laravel\Socialite\Facades\Socialite;
use Tests\TestCase;

class GoogleAuthenticationTest extends TestCase
{
    use RefreshDatabase;

    public function test_auth_page_is_displayed(): void
    {
        $response = $this->get('/masuk');

        $response->assertStatus(200);
        $response->assertSee('Masuk / Daftar dengan Google');
    }

    public function test_google_redirect_requires_credentials_configured(): void
    {
        $response = $this->get('/auth/google');

        $response->assertStatus(302);
    }

    public function test_existing_google_user_can_login(): void
    {
        $user = User::factory()->create([
            'google_id' => 'google_123',
            'email' => 'test@example.com',
            'role' => 'peserta',
        ]);

        $googleUser = new \Laravel\Socialite\Two\User;
        $googleUser->id = 'google_123';
        $googleUser->name = 'Test User';
        $googleUser->email = 'test@example.com';
        $googleUser->user = ['email_verified' => true];

        Socialite::fake('google', $googleUser);

        $this->get('/auth/google/callback');

        $this->assertAuthenticated();
        $this->assertEquals($user->id, auth()->id());
    }

    public function test_new_google_user_redirects_to_role_selection(): void
    {
        $googleUser = new \Laravel\Socialite\Two\User;
        $googleUser->id = 'google_new';
        $googleUser->name = 'New User';
        $googleUser->email = 'new@example.com';
        $googleUser->user = ['email_verified' => true];

        Socialite::fake('google', $googleUser);

        $response = $this->get('/auth/google/callback');

        $response->assertRedirect(route('google.role.select'));
        $this->assertDatabaseMissing('users', ['google_id' => 'google_new']);
    }

    public function test_google_user_cannot_select_invalid_role(): void
    {
        $this->withSession(['google_user_data' => [
            'google_id' => 'google_test',
            'name' => 'Test User',
            'email' => 'test@example.com',
        ]])->post('/auth/google/role', [
            'role' => 'admin',
        ])->assertSessionHasErrors('role');
    }

    public function test_new_google_user_role_is_assigned_explicitly(): void
    {
        $this->withSession(['google_user_data' => [
            'google_id' => 'google_new_role',
            'name' => 'New Organizer',
            'email' => 'organizer@example.com',
        ]])->post('/auth/google/role', [
            'role' => 'penyelenggara',
        ])->assertRedirect(route('profile.index'));

        $this->assertDatabaseHas('users', [
            'google_id' => 'google_new_role',
            'role' => 'penyelenggara',
        ]);
    }

    public function test_logout_redirects_to_home(): void
    {
        $user = User::factory()->create();

        $response = $this->actingAs($user)->post('/logout');

        $this->assertGuest();
        $response->assertRedirect('/');
    }
}
