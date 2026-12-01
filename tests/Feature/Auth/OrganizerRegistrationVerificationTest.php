<?php

namespace Tests\Feature\Auth;

use App\Models\Competition;
use App\Models\CompetitionField;
use App\Models\Registration;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

class OrganizerRegistrationVerificationTest extends TestCase
{
    use RefreshDatabase;

    public function test_organizer_can_verify_registration_for_their_competition(): void
    {
        $organizer = User::factory()->create(['role' => 'penyelenggara']);
        $registration = $this->createRegistrationFor($organizer);

        $this->actingAs($organizer)
            ->post(route('penyelenggara.pendaftaran.verify', $registration), ['status' => 'sukses'])
            ->assertRedirect();

        $this->assertDatabaseHas('registrations', [
            'id' => $registration->id,
            'status_pembayaran' => 'sukses',
        ]);
    }

    public function test_organizer_cannot_change_registration_for_another_organizers_competition(): void
    {
        $owner = User::factory()->create(['role' => 'penyelenggara']);
        $otherOrganizer = User::factory()->create(['role' => 'penyelenggara']);
        $registration = $this->createRegistrationFor($owner);

        foreach (['sukses', 'gagal'] as $status) {
            $this->actingAs($otherOrganizer)
                ->post(route('penyelenggara.pendaftaran.verify', $registration), ['status' => $status])
                ->assertNotFound();

            $this->assertDatabaseHas('registrations', [
                'id' => $registration->id,
                'status_pembayaran' => 'menunggu',
            ]);
        }
    }

    private function createRegistrationFor(User $organizer): Registration
    {
        $participant = User::factory()->create(['role' => 'peserta']);
        $competition = Competition::create([
            'user_id' => $organizer->id,
            'judul_lomba' => 'Test Competition',
            'kategori' => 'Akademik',
            'tingkat_sekolah' => 'SMA',
        ]);
        $field = CompetitionField::create([
            'competition_id' => $competition->id,
            'nama_bidang' => 'Matematika',
        ]);

        return Registration::create([
            'user_id' => $participant->id,
            'competition_field_id' => $field->id,
            'jalur_pendaftaran' => 'gratis',
        ]);
    }
}
