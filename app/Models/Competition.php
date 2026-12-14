<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use App\Models\Registration;
use App\Models\CompetitionField;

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
        'status',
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
