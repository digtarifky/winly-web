<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Builder;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Support\Facades\File;
use Illuminate\Support\Facades\Storage;
use App\Models\PaymentTransaction;
use App\Models\Registration;
use App\Models\CompetitionField;
use App\Services\MediaService;

class Competition extends Model
{
    use HasFactory;

    // UPDATE: Menyesuaikan dengan kolom di Migration terbaru
    protected $fillable = [
        'user_id',
        'judul_lomba',
        'kategori',
        'tingkat_sekolah',
        'deskripsi',
        'poster',
        'poster_media_id',
        'tanggal_pelaksanaan',
        'tgl_buka_pendaftaran',
        'tgl_tutup_pendaftaran',
        'status',
        'tingkat_lomba',
        'link_panduan',
        'benefits',
        'kuota_peserta',
        'is_pendaftaran_tutup',
    ];

    protected $casts = [
        'benefits' => 'array',
    ];

    // Relasi: Lomba ini milik Penyelenggara siapa?
    public function user()
    {
        return $this->belongsTo(User::class);
    }

    /**
     * Scope katalog peserta: lomba hanya tampil jika status aktif,
     * pendaftaran tidak ditutup, dan akun penyelenggaranya masih ada/aktif.
     */
    public function scopeVisibleToParticipants(Builder $query): Builder
    {
        return $query
            ->where('status', 'aktif')
            ->where('is_pendaftaran_tutup', false)
            ->whereHas('user', function (Builder $userQuery): void {
                $userQuery->where('role', 'penyelenggara');
            });
    }

    /**
     * Cek apakah lomba sudah memiliki peserta terdaftar atau riwayat transaksi pembayaran.
     */
    public function hasParticipantsOrPayments(): bool
    {
        if ($this->registrations()->exists() || $this->transactions()->exists()) {
            return true;
        }

        if (PaymentTransaction::where('payment_type', PaymentTransaction::TYPE_COMPETITION_PUBLISH)
            ->where('reference_id', $this->id)
            ->exists()) {
            return true;
        }

        $registrationIds = $this->registrations()->pluck('registrations.id');

        if ($registrationIds->isNotEmpty()
            && PaymentTransaction::where('payment_type', PaymentTransaction::TYPE_REGISTRATION)
                ->whereIn('reference_id', $registrationIds)
                ->exists()) {
            return true;
        }

        return false;
    }

    /**
     * Tutup/arsipkan lomba tanpa menghapus permanen agar riwayat Pesanan & Xendit tetap utuh.
     */
    public function archiveForDeletedOrganizer(): void
    {
        $this->update([
            'status' => 'tutup',
            'is_pendaftaran_tutup' => true,
        ]);
    }

    /**
     * Hapus permanen lomba tanpa peserta/transaksi beserta media/file posternya agar tidak orphan.
     */
    public function deleteWithPoster(?MediaService $mediaService = null): void
    {
        $mediaService ??= app(MediaService::class);
        $posterMediaId = $this->poster_media_id;
        $legacyPoster = $this->poster;

        $this->fields()->delete();
        $this->delete();

        $mediaService->delete($posterMediaId);

        if (is_string($legacyPoster) && $legacyPoster !== '' && ! filter_var($legacyPoster, FILTER_VALIDATE_URL)) {
            $relativePath = ltrim(str_replace('\\', '/', $legacyPoster), '/');

            if (Storage::disk('public')->exists($relativePath)) {
                Storage::disk('public')->delete($relativePath);
            }

            $publicUploadPath = public_path('uploads/posters/' . basename($relativePath));
            if (File::isFile($publicUploadPath)) {
                File::delete($publicUploadPath);
            }
        }
    }

    public function posterUrl(): ?string
    {
        if ($this->poster_media_id) {
            return route('media.show', $this->poster_media_id);
        }

        if (
            is_string($this->poster)
            && filter_var($this->poster, FILTER_VALIDATE_URL)
            && parse_url($this->poster, PHP_URL_SCHEME) === 'https'
        ) {
            return $this->poster;
        }

        return null;
    }

    // =======================================================
    // WAJIB DITAMBAHKAN: Relasi ke tabel Bidang Lomba
    // =======================================================
    public function fields()
    {
        return $this->hasMany(CompetitionField::class);
    }

    // =======================================================
    // Relasi lamamu (Biarkan saja jika tabelnya memang ada)
    // =======================================================
    public function transactions()
    {
        return $this->hasMany(Transaction::class);
    }

    public function certificates()
    {
        return $this->hasMany(Certificate::class);
    }

    public function registrations()
    {
        return $this->hasManyThrough(
            Registration::class,
            CompetitionField::class,
            'competition_id',
            'competition_field_id',
            'id', // Local key di tabel ini (competitions)
            'id'  // Local key di tabel perantara (competition_fields)
        );
    }
}
