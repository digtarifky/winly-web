<?php

namespace Tests\Feature;

use App\Models\Competition;
use App\Models\CompetitionField;
use App\Models\MediaFile;
use App\Models\PaymentTransaction;
use App\Models\Registration;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

class OrganizerAccountDeletionTest extends TestCase
{
    use RefreshDatabase;

    public function test_visible_to_participants_hides_competitions_of_deleted_organizer(): void
    {
        $activeOrganizer = User::factory()->create(['role' => 'penyelenggara']);
        $deletedOrganizer = User::factory()->create(['role' => 'penyelenggara']);
        $participant = User::factory()->create(['role' => 'peserta']);

        $activeComp = $this->createCompetition($activeOrganizer, ['judul_lomba' => 'Lomba Aktif Terlihat']);
        $orphanComp = $this->createCompetition($deletedOrganizer, ['judul_lomba' => 'Lomba Penyelenggara Terhapus']);
        $orphanField = $this->createField($orphanComp);

        // Simulasikan akun penyelenggara di-soft-delete sementara status lomba masih aktif di DB
        $deletedOrganizer->delete();
        Competition::whereKey($orphanComp->id)->update([
            'status' => 'aktif',
            'is_pendaftaran_tutup' => false,
        ]);

        // Katalog /competitions + search/filter hanya menampilkan lomba penyelenggara aktif
        $this->actingAs($participant)
            ->get(route('competitions'))
            ->assertOk()
            ->assertSee('Lomba Aktif Terlihat')
            ->assertDontSee('Lomba Penyelenggara Terhapus');

        $this->actingAs($participant)
            ->get(route('competitions', ['search' => 'Terhapus']))
            ->assertOk()
            ->assertDontSee('Lomba Penyelenggara Terhapus');

        // Halaman utama & dashboard peserta tidak menampilkan lomba penyelenggara terhapus
        $this->actingAs($participant)
            ->get(route('home'))
            ->assertOk()
            ->assertSee('Lomba Aktif Terlihat')
            ->assertDontSee('Lomba Penyelenggara Terhapus');

        $this->actingAs($participant)
            ->get(route('dashboard'))
            ->assertOk()
            ->assertSee('Lomba Aktif Terlihat')
            ->assertDontSee('Lomba Penyelenggara Terhapus');

        // Pendaftaran lomba milik penyelenggara terhapus ditolak
        $this->actingAs($participant)
            ->post(route('registrations.store'), [
                'field_id' => $orphanField->id,
                'jalur' => 'berbayar',
            ])
            ->assertSessionHasErrors();

        $this->assertDatabaseMissing('registrations', [
            'user_id' => $participant->id,
            'competition_field_id' => $orphanField->id,
        ]);
    }

    public function test_deleting_organizer_removes_empty_competition_and_poster_permanently(): void
    {
        $organizer = User::factory()->create(['role' => 'penyelenggara']);

        $poster = MediaFile::create([
            'uploaded_by' => $organizer->id,
            'original_name' => 'poster.png',
            'mime_type' => 'image/png',
            'size' => 100,
            'is_private' => false,
            'data' => base64_encode('fake-png-data'),
        ]);

        $competition = $this->createCompetition($organizer, [
            'judul_lomba' => 'Lomba Tanpa Peserta',
            'poster_media_id' => $poster->id,
        ]);
        $field = $this->createField($competition);

        $this->actingAs($organizer)
            ->delete(route('profile.destroy'), ['password' => 'password'])
            ->assertRedirect('/');

        $this->assertGuest();
        $this->assertDatabaseMissing('competitions', ['id' => $competition->id]);
        $this->assertDatabaseMissing('competition_fields', ['id' => $field->id]);
        $this->assertDatabaseMissing('media_files', ['id' => $poster->id]);
        $this->assertDatabaseMissing('users', ['id' => $organizer->id]);
    }

    public function test_deleting_organizer_archives_competition_with_registrations_and_preserves_pesanan_and_xendit(): void
    {
        $organizer = User::factory()->create(['role' => 'penyelenggara']);
        $participant = User::factory()->create(['role' => 'peserta']);

        $emptyPoster = MediaFile::create([
            'uploaded_by' => $organizer->id,
            'original_name' => 'empty-poster.png',
            'mime_type' => 'image/png',
            'size' => 100,
            'is_private' => false,
            'data' => base64_encode('fake-png-empty'),
        ]);

        $emptyCompetition = $this->createCompetition($organizer, [
            'judul_lomba' => 'Lomba Kosong Ikut Terhapus',
            'poster_media_id' => $emptyPoster->id,
        ]);
        $this->createField($emptyCompetition);

        $paidCompetition = $this->createCompetition($organizer, [
            'judul_lomba' => 'Lomba Sudah Ada Peserta',
        ]);
        $paidField = $this->createField($paidCompetition);

        $registration = Registration::create([
            'user_id' => $participant->id,
            'competition_field_id' => $paidField->id,
            'jalur_pendaftaran' => 'berbayar',
            'status_pembayaran' => 'sukses',
        ]);

        $paymentTx = PaymentTransaction::create([
            'external_id' => 'WINLY-REG-TEST-' . uniqid(),
            'user_id' => $participant->id,
            'payment_type' => PaymentTransaction::TYPE_REGISTRATION,
            'reference_id' => $registration->id,
            'xendit_invoice_id' => 'inv-test-' . uniqid(),
            'invoice_url' => 'https://checkout-staging.xendit.co/web/test',
            'amount' => 50000,
            'status' => PaymentTransaction::STATUS_PAID,
            'paid_at' => now(),
        ]);

        $this->actingAs($organizer)
            ->delete(route('profile.destroy'), ['password' => 'password'])
            ->assertRedirect('/');

        $this->assertGuest();

        // Lomba kosong & posternya terhapus permanen
        $this->assertDatabaseMissing('competitions', ['id' => $emptyCompetition->id]);
        $this->assertDatabaseMissing('media_files', ['id' => $emptyPoster->id]);

        // Lomba berpeserta diarsipkan (tutup), akun organizer soft-deleted
        $this->assertSoftDeleted('users', ['id' => $organizer->id]);
        $this->assertDatabaseHas('competitions', [
            'id' => $paidCompetition->id,
            'status' => 'tutup',
            'is_pendaftaran_tutup' => true,
        ]);

        // Riwayat Pesanan peserta & transaksi Xendit tetap utuh
        $this->assertDatabaseHas('registrations', ['id' => $registration->id]);
        $this->assertDatabaseHas('payment_transactions', ['id' => $paymentTx->id]);

        // Tidak tampil lagi di katalog peserta, tetapi tetap tampil di halaman Pesanan peserta
        $this->actingAs($participant)
            ->get(route('competitions'))
            ->assertOk()
            ->assertDontSee('Lomba Sudah Ada Peserta');

        $this->actingAs($participant)
            ->get(route('pesanan'))
            ->assertOk()
            ->assertSee('Lomba Sudah Ada Peserta');
    }

    public function test_cleanup_orphan_competitions_command_handles_empty_and_paid_orphans_safely(): void
    {
        $organizer = User::factory()->create(['role' => 'penyelenggara']);
        $participant = User::factory()->create(['role' => 'peserta']);

        $emptyComp = $this->createCompetition($organizer, ['judul_lomba' => 'Orphan Kosong']);
        $this->createField($emptyComp);

        $usedComp = $this->createCompetition($organizer, ['judul_lomba' => 'Orphan Berpeserta']);
        $usedField = $this->createField($usedComp);
        Registration::create([
            'user_id' => $participant->id,
            'competition_field_id' => $usedField->id,
            'jalur_pendaftaran' => 'gratis',
            'status_pembayaran' => 'sukses',
        ]);

        $organizer->delete();
        // Paksa keduanya aktif lagi untuk mensimulasikan data orphan lama di DB
        Competition::whereIn('id', [$emptyComp->id, $usedComp->id])->update([
            'status' => 'aktif',
            'is_pendaftaran_tutup' => false,
        ]);

        // Dry run tidak mengubah DB
        $this->artisan('competitions:cleanup-orphans', ['--dry-run' => true])
            ->assertExitCode(0);

        $this->assertDatabaseHas('competitions', ['id' => $emptyComp->id, 'status' => 'aktif']);
        $this->assertDatabaseHas('competitions', ['id' => $usedComp->id, 'status' => 'aktif']);

        // Eksekusi pembersihan nyata
        $this->artisan('competitions:cleanup-orphans')
            ->assertExitCode(0);

        $this->assertDatabaseMissing('competitions', ['id' => $emptyComp->id]);
        $this->assertDatabaseHas('competitions', [
            'id' => $usedComp->id,
            'status' => 'tutup',
            'is_pendaftaran_tutup' => true,
        ]);
    }

    private function createCompetition(User $organizer, array $overrides = []): Competition
    {
        return Competition::create(array_merge([
            'user_id' => $organizer->id,
            'judul_lomba' => 'Olimpiade Sains',
            'kategori' => 'akademik',
            'tingkat_sekolah' => 'sma',
            'deskripsi' => 'Deskripsi lomba.',
            'tanggal_pelaksanaan' => today()->addDays(14)->toDateString(),
            'tgl_buka_pendaftaran' => today()->subDay()->toDateString(),
            'tgl_tutup_pendaftaran' => today()->addDays(7)->toDateString(),
            'status' => 'aktif',
            'tingkat_lomba' => 'kota',
            'kuota_peserta' => 50,
            'is_pendaftaran_tutup' => false,
        ], $overrides));
    }

    private function createField(Competition $competition): CompetitionField
    {
        return CompetitionField::create([
            'competition_id' => $competition->id,
            'nama_bidang' => 'Matematika',
            'tipe_pendaftaran' => 'berbayar',
            'harga' => 50000,
            'link_wa' => 'https://chat.whatsapp.com/test',
        ]);
    }
}
