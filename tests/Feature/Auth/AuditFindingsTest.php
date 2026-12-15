<?php

namespace Tests\Feature\Auth;

use App\Models\Competition;
use App\Models\CompetitionField;
use App\Models\Registration;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Http\UploadedFile;
use Illuminate\Support\Facades\Storage;
use Tests\TestCase;

class AuditFindingsTest extends TestCase
{
    use RefreshDatabase;

    public function test_admin_cannot_verify_a_user_who_is_not_an_organizer(): void
    {
        $admin = User::factory()->create(['role' => 'admin']);
        $participant = User::factory()->create(['role' => 'peserta']);

        $this->actingAs($admin)
            ->post(route('admin.verifikasi.proses', $participant), ['status' => 'verified'])
            ->assertNotFound();

        $this->assertNotSame('verified', $participant->fresh()->status_verifikasi);
    }

    public function test_admin_can_update_an_organizers_verification_status_explicitly(): void
    {
        $admin = User::factory()->create(['role' => 'admin']);
        $organizer = User::factory()->create([
            'role' => 'penyelenggara',
            'status_verifikasi' => 'pending',
        ]);

        $this->actingAs($admin)
            ->post(route('admin.verifikasi.proses', $organizer), ['status' => 'verified'])
            ->assertRedirect();

        $this->assertSame('verified', $organizer->fresh()->status_verifikasi);
    }

    public function test_participant_can_bookmark_only_active_competitions(): void
    {
        $participant = User::factory()->create(['role' => 'peserta']);
        $organizer = User::factory()->create(['role' => 'penyelenggara']);
        $activeCompetition = $this->createCompetition($organizer);
        $inactiveCompetition = $this->createCompetition($organizer, ['status' => 'draf']);

        $this->actingAs($participant)
            ->post(route('bookmark.toggle', $inactiveCompetition), [])
            ->assertNotFound();

        $this->assertDatabaseMissing('bookmarks', [
            'user_id' => $participant->id,
            'competition_id' => $inactiveCompetition->id,
        ]);

        $this->post(route('bookmark.toggle', $activeCompetition), [])
            ->assertRedirect();

        $this->assertDatabaseHas('bookmarks', [
            'user_id' => $participant->id,
            'competition_id' => $activeCompetition->id,
        ]);

        $participant->bookmarkedCompetitions()->attach($inactiveCompetition->id);
        $this->post(route('bookmark.toggle', $inactiveCompetition), [])
            ->assertRedirect();

        $this->assertDatabaseMissing('bookmarks', [
            'user_id' => $participant->id,
            'competition_id' => $inactiveCompetition->id,
        ]);
    }

    public function test_registration_rejects_closed_out_of_schedule_and_full_competitions(): void
    {
        $organizer = User::factory()->create(['role' => 'penyelenggara']);
        $participant = User::factory()->create(['role' => 'peserta']);
        $anotherParticipant = User::factory()->create(['role' => 'peserta']);
        $tomorrow = today()->addDay()->toDateString();
        $yesterday = today()->subDay()->toDateString();

        $scenarios = [
            ['status' => 'draf'],
            ['is_pendaftaran_tutup' => true],
            ['tgl_buka_pendaftaran' => $tomorrow],
            ['tgl_tutup_pendaftaran' => $yesterday],
            ['kuota_peserta' => 1, 'fill_quota' => true],
        ];

        foreach ($scenarios as $overrides) {
            $fillQuota = $overrides['fill_quota'] ?? false;
            unset($overrides['fill_quota']);

            [$competition, $field] = $this->createCompetitionWithField($organizer, $overrides);

            if ($fillQuota) {
                Registration::create([
                    'user_id' => $anotherParticipant->id,
                    'competition_field_id' => $field->id,
                    'jalur_pendaftaran' => 'berbayar',
                    'status_pembayaran' => 'sukses',
                ]);
            }

            $this->actingAs($participant)
                ->post(route('registrations.store'), [
                    'field_id' => $field->id,
                    'jalur' => 'berbayar',
                ])
                ->assertSessionHasErrors();

            $this->assertDatabaseMissing('registrations', [
                'user_id' => $participant->id,
                'competition_field_id' => $field->id,
            ]);
        }
    }

    public function test_registration_is_allowed_for_an_open_competition_with_available_capacity(): void
    {
        $organizer = User::factory()->create(['role' => 'penyelenggara']);
        $participant = User::factory()->create(['role' => 'peserta']);
        [, $field] = $this->createCompetitionWithField($organizer);

        $this->actingAs($participant)
            ->post(route('registrations.store'), [
                'field_id' => $field->id,
                'jalur' => 'berbayar',
            ])
            ->assertRedirect(route('peserta.payment', Registration::firstOrFail()->id));

        $this->assertDatabaseHas('registrations', [
            'user_id' => $participant->id,
            'competition_field_id' => $field->id,
            'status_pembayaran' => 'menunggu',
        ]);
    }

    public function test_mass_assignment_does_not_allow_user_role_or_verification_status(): void
    {
        $user = new User;

        $this->assertFalse($user->isFillable('role'));
        $this->assertFalse($user->isFillable('status_verifikasi'));
    }

    public function test_profile_rejects_invalid_whatsapp_numbers(): void
    {
        $participant = User::factory()->create(['role' => 'peserta']);

        $this->actingAs($participant)
            ->put(route('profile.update'), [
                'nama_lengkap' => 'Test Participant',
                'no_wa' => '0812invalid',
                'asal_instansi' => 'Test School',
                'tingkat_pendidikan' => 'SMA',
            ])
            ->assertSessionHasErrors('no_wa');
    }

    public function test_organizer_lomba_inputs_reject_unsafe_urls_and_oversized_values(): void
    {
        Storage::fake('public');
        $organizer = User::factory()->create(['role' => 'penyelenggara']);
        $organizer->status_verifikasi = 'verified';
        $organizer->save();

        $this->actingAs($organizer)
            ->post(route('penyelenggara.store'), [
                'judul_lomba' => 'Test Competition',
                'kategori' => 'akademik',
                'tingkat_sekolah' => 'sma',
                'tingkat_lomba' => 'kota',
                'tanggal_pelaksanaan' => today()->addDays(10)->toDateString(),
                'tgl_buka_pendaftaran' => today()->toDateString(),
                'tgl_tutup_pendaftaran' => today()->addDays(7)->toDateString(),
                'kuota_peserta' => 10,
                'link_panduan' => 'javascript:alert(1)',
                'deskripsi' => str_repeat('x', 5001),
                'benefits' => [str_repeat('x', 256)],
                'poster' => UploadedFile::fake()->image('poster.jpg'),
                'bidang' => [[
                    'nama_bidang' => str_repeat('x', 256),
                    'harga' => 0,
                    'link_wa' => 'javascript:alert(1)',
                ]],
            ])
            ->assertSessionHasErrors([
                'link_panduan',
                'deskripsi',
                'benefits.0',
                'bidang.0.nama_bidang',
                'bidang.0.link_wa',
            ]);
    }

    public function test_organizer_cannot_update_a_field_owned_by_another_competition(): void
    {
        $organizer = User::factory()->create(['role' => 'penyelenggara']);
        $otherOrganizer = User::factory()->create(['role' => 'penyelenggara']);
        $competition = $this->createCompetition($organizer);
        [, $foreignField] = $this->createCompetitionWithField($otherOrganizer);

        $this->actingAs($organizer)
            ->put(route('penyelenggara.update', $competition), [
                'judul_lomba' => $competition->judul_lomba,
                'kategori' => 'akademik',
                'tingkat_sekolah' => 'sma',
                'tanggal_pelaksanaan' => today()->addDays(10)->toDateString(),
                'tgl_buka_pendaftaran' => today()->toDateString(),
                'tgl_tutup_pendaftaran' => today()->addDays(7)->toDateString(),
                'kuota_peserta' => 10,
                'bidang' => [[
                    'id' => $foreignField->id,
                    'nama_bidang' => 'Tampered Field',
                    'harga' => 0,
                    'link_wa' => 'https://wa.me/628123456789',
                ]],
            ])
            ->assertSessionHasErrors('bidang.0.id');

        $this->assertDatabaseHas('competition_fields', [
            'id' => $foreignField->id,
            'nama_bidang' => 'Matematika',
        ]);
    }

    public function test_organizer_can_update_their_field_and_add_a_new_one(): void
    {
        $organizer = User::factory()->create(['role' => 'penyelenggara']);
        $competition = $this->createCompetition($organizer);
        $existingField = CompetitionField::create([
            'competition_id' => $competition->id,
            'nama_bidang' => 'Existing Field',
            'tipe_pendaftaran' => 'berbayar',
            'harga' => 10000,
        ]);

        $this->actingAs($organizer)
            ->put(route('penyelenggara.update', $competition), [
                'judul_lomba' => $competition->judul_lomba,
                'kategori' => 'akademik',
                'tingkat_sekolah' => 'sma',
                'tanggal_pelaksanaan' => today()->addDays(10)->toDateString(),
                'tgl_buka_pendaftaran' => today()->toDateString(),
                'tgl_tutup_pendaftaran' => today()->addDays(7)->toDateString(),
                'kuota_peserta' => 10,
                'bidang' => [
                    [
                        'id' => $existingField->id,
                        'nama_bidang' => 'Updated Field',
                        'harga' => 10000,
                        'link_wa' => 'https://wa.me/628123456789',
                    ],
                    [
                        'nama_bidang' => 'New Field',
                        'harga' => 0,
                        'link_wa' => 'https://wa.me/628123456789',
                    ],
                ],
            ])
            ->assertRedirect(route('penyelenggara.dashboard'));

        $this->assertDatabaseHas('competition_fields', [
            'id' => $existingField->id,
            'nama_bidang' => 'Updated Field',
        ]);
        $this->assertDatabaseHas('competition_fields', [
            'competition_id' => $competition->id,
            'nama_bidang' => 'New Field',
        ]);
    }

    private function createCompetition(User $organizer, array $overrides = []): Competition
    {
        return Competition::create(array_merge([
            'user_id' => $organizer->id,
            'judul_lomba' => 'Test Competition',
            'kategori' => 'akademik',
            'tingkat_sekolah' => 'sma',
            'status' => 'aktif',
            'tgl_buka_pendaftaran' => today()->toDateString(),
            'tgl_tutup_pendaftaran' => today()->addDays(7)->toDateString(),
            'kuota_peserta' => 10,
            'is_pendaftaran_tutup' => false,
        ], $overrides));
    }

    private function createCompetitionWithField(User $organizer, array $overrides = []): array
    {
        $competition = $this->createCompetition($organizer, $overrides);
        $field = CompetitionField::create([
            'competition_id' => $competition->id,
            'nama_bidang' => 'Matematika',
            'tipe_pendaftaran' => 'berbayar',
            'harga' => 10000,
        ]);

        return [$competition, $field];
    }
}
