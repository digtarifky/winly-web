<?php

namespace Tests\Feature\Auth;

use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

class RoleBasedAccessControlTest extends TestCase
{
    use RefreshDatabase;

    public function test_peserta_can_access_dashboard(): void
    {
        $user = User::factory()->create(['role' => 'peserta']);

        $response = $this->actingAs($user)->get('/home');

        $response->assertStatus(200);
    }

    public function test_penyelenggara_cannot_access_peserta_dashboard(): void
    {
        $user = User::factory()->create(['role' => 'penyelenggara']);

        $response = $this->actingAs($user)->get('/home');

        $response->assertStatus(403);
    }

    public function test_penyelenggara_can_access_organizer_dashboard(): void
    {
        $user = User::factory()->create(['role' => 'penyelenggara']);

        $response = $this->actingAs($user)->get('/penyelenggara/dashboard');

        $response->assertStatus(200);
    }

    public function test_peserta_cannot_access_organizer_dashboard(): void
    {
        $user = User::factory()->create(['role' => 'peserta']);

        $response = $this->actingAs($user)->get('/penyelenggara/dashboard');

        $response->assertStatus(403);
    }

    public function test_admin_can_access_admin_dashboard(): void
    {
        $user = User::factory()->create(['role' => 'admin']);

        $response = $this->actingAs($user)->get('/admin/dashboard');

        $response->assertStatus(200);
    }

    public function test_peserta_cannot_access_admin_dashboard(): void
    {
        $user = User::factory()->create(['role' => 'peserta']);

        $response = $this->actingAs($user)->get('/admin/dashboard');

        $response->assertStatus(403);
    }

    public function test_unauthenticated_user_cannot_access_protected_routes(): void
    {
        $response = $this->get('/home');

        $response->assertRedirect('/login');
    }

    public function test_unauthenticated_user_cannot_access_organizer_routes(): void
    {
        $response = $this->get('/penyelenggara/dashboard');

        $response->assertRedirect('/login');
    }

    public function test_unauthenticated_user_cannot_access_admin_routes(): void
    {
        $response = $this->get('/admin/dashboard');

        $response->assertRedirect('/login');
    }
}
