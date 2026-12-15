<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;

class Registration extends Model
{
    use HasFactory;

    protected $fillable = [
        'user_id',
        'competition_field_id',
        'jalur_pendaftaran',
        'bukti_follow',
        'bukti_share',
        'bukti_komentar',
        'status_pembayaran',
        'snap_token',
        'bukti_follow_media_id',
        'bukti_share_media_id',
        'bukti_komentar_media_id',
        'payment_proof_media_id',
    ];

    // 1. Relasi ke User (Siapa peserta yang mendaftar ini?)
    public function user()
    {
        return $this->belongsTo(User::class);
    }

    // 2. Relasi ke CompetitionField (Peserta ini mendaftar di bidang apa?)
    public function field()
    {
        // Parameter kedua ('competition_field_id') memastikan Laravel mencari kolom foreign key yang tepat
        return $this->belongsTo(CompetitionField::class, 'competition_field_id');
    }

    
}