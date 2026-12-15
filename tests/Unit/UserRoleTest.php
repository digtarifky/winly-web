<?php

namespace Tests\Unit;

use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

class UserRoleTest extends TestCase
{
    use RefreshDatabase;

    public function test_is_peserta_returns_true_for_peserta_role(): void
    {
        $user = new User;
        $user->role = 'peserta';

        $this->assertTrue($user->isPeserta());
        $this->assertFalse($user->isPenyelenggara());
        $this->assertFalse($user->isAdmin());
    }

    public function test_is_penyelenggara_returns_true_for_penyelenggara_role(): void
    {
        $user = new User;
        $user->role = 'penyelenggara';

        $this->assertFalse($user->isPeserta());
        $this->assertTrue($user->isPenyelenggara());
        $this->assertFalse($user->isAdmin());
    }

    public function test_is_admin_returns_true_for_admin_role(): void
    {
        $user = new User;
        $user->role = 'admin';

        $this->assertFalse($user->isPeserta());
        $this->assertFalse($user->isPenyelenggara());
        $this->assertTrue($user->isAdmin());
    }

    public function test_is_verified_returns_true_when_status_is_verified(): void
    {
        $user = new User;
        $user->status_verifikasi = 'verified';

        $this->assertTrue($user->isVerified());
    }

    public function test_is_pending_verification_returns_true_when_status_is_pending(): void
    {
        $user = new User;
        $user->status_verifikasi = 'pending';

        $this->assertTrue($user->isPendingVerification());
    }

    public function test_is_rejected_returns_true_when_status_is_rejected(): void
    {
        $user = new User;
        $user->status_verifikasi = 'rejected';

        $this->assertTrue($user->isRejected());
    }

    public function test_default_role_is_peserta(): void
    {
        $user = User::factory()->create();

        $this->assertSame('peserta', $user->role);
    }
}
