<?php

namespace Tests\Feature\Auth;

use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Http\UploadedFile;
use Tests\TestCase;

class OrganizerProfileVerificationTest extends TestCase
{
    use RefreshDatabase;

    public function test_organizer_can_access_profile_page(): void
    {
        $user = User::factory()->create(['role' => 'penyelenggara']);

        $response = $this->actingAs($user)->get('/profile');

        $response->assertStatus(200);
    }

    public function test_peserta_can_access_profile_page(): void
    {
        $user = User::factory()->create(['role' => 'peserta']);

        $response = $this->actingAs($user)->get('/profile');

        $response->assertStatus(200);
    }

    public function test_organizer_can_update_profile_with_documents(): void
    {
        $user = User::factory()->create(['role' => 'penyelenggara']);

        $ktp = UploadedFile::fake()->image('ktp.jpg')->size(100);
        $legalitas = UploadedFile::fake()->image('legalitas.jpg')->size(100);

        $response = $this->actingAs($user)->put('/profile', [
            'nama_lengkap' => 'Test Organizer',
            'no_wa' => '08123456789',
            'asal_instansi' => 'SMAN 1 Test',
            'tingkat_pendidikan' => 'Sekolah',
            'dokumen_ktp' => $ktp,
            'dokumen_legalitas' => $legalitas,
        ]);

        $response->assertSessionHas('success');

        $user->refresh();
        $this->assertNotNull($user->dokumen_ktp_media_id);
        $this->assertNotNull($user->dokumen_legalitas_media_id);
        $this->assertNull($user->dokumen_ktp);
        $this->assertNull($user->dokumen_legalitas);
        $this->assertSame('pending', $user->status_verifikasi);
    }

    public function test_profile_update_rejects_invalid_file_type(): void
    {
        $user = User::factory()->create(['role' => 'penyelenggara']);

        $invalidFile = UploadedFile::fake()->create('document.exe', 100);

        $response = $this->actingAs($user)->put('/profile', [
            'nama_lengkap' => 'Test Organizer',
            'no_wa' => '08123456789',
            'asal_instansi' => 'SMAN 1 Test',
            'tingkat_pendidikan' => 'Sekolah',
            'dokumen_ktp' => $invalidFile,
        ]);

        $response->assertSessionHasErrors('dokumen_ktp');
    }

    public function test_profile_update_rejects_file_over_2mb(): void
    {
        $user = User::factory()->create(['role' => 'penyelenggara']);

        $largeFile = UploadedFile::fake()->image('large.jpg')->size(3000);

        $response = $this->actingAs($user)->put('/profile', [
            'nama_lengkap' => 'Test Organizer',
            'no_wa' => '08123456789',
            'asal_instansi' => 'SMAN 1 Test',
            'tingkat_pendidikan' => 'Sekolah',
            'dokumen_ktp' => $largeFile,
        ]);

        $response->assertSessionHasErrors('dokumen_ktp');
    }

    public function test_peserta_cannot_upload_verification_documents(): void
    {
        $user = User::factory()->create(['role' => 'peserta']);

        $response = $this->actingAs($user)->put('/profile', [
            'nama_lengkap' => 'Test Peserta',
            'no_wa' => '08123456789',
            'asal_instansi' => 'SMAN 1 Test',
            'tingkat_pendidikan' => 'SMA',
        ]);

        $response->assertSessionHasNoErrors();

        $user->refresh();
        $this->assertNull($user->dokumen_ktp);
        $this->assertNull($user->dokumen_legalitas);
    }
}
