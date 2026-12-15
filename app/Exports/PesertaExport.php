<?php

namespace App\Exports;

use App\Models\Registration;
use App\Models\Competition;
use App\Support\DataMasker;
use Maatwebsite\Excel\Concerns\FromCollection;
use Maatwebsite\Excel\Concerns\WithHeadings;
use Maatwebsite\Excel\Concerns\WithMapping;
use Maatwebsite\Excel\Concerns\ShouldAutoSize;

class PesertaExport implements FromCollection, WithHeadings, WithMapping, ShouldAutoSize
{
    protected $organizerId;
    protected $rowNumber = 0;

    // Menangkap ID Panitia saat class dipanggil
    public function __construct($organizerId)
    {
        $this->organizerId = $organizerId;
    }

    // Mengambil data dari database
    public function collection()
    {
        $competitionIds = Competition::where('user_id', $this->organizerId)->pluck('id')->toArray();

        return Registration::with(['user.profile', 'field.competition'])
            ->whereHas('field', function ($query) use ($competitionIds) {
                $query->whereIn('competition_id', $competitionIds);
            })
            ->where('status_pembayaran', 'sukses') // HANYA AMBIL YANG VALID
            ->latest()
            ->get();
    }

    // Membuat Judul Kolom (Header) di Excel
    public function headings(): array
    {
        return [
            'No',
            'Nama Lengkap',
            'Email',
            'No. WhatsApp',
            'Asal Instansi',
            'Nama Lomba',
            'Bidang',
            'Jalur',
            'Tanggal Daftar'
        ];
    }

    // Memetakan isi data per baris
    public function map($registration): array
    {
        $this->rowNumber++;

        return [
            $this->rowNumber,
            DataMasker::sanitizeSpreadsheetCell($registration->user->profile->nama_lengkap ?? null),
            DataMasker::sanitizeSpreadsheetCell(DataMasker::maskEmail($registration->user->email ?? null)),
            DataMasker::sanitizeSpreadsheetCell(DataMasker::mask($registration->user->profile->no_wa ?? null)),
            DataMasker::sanitizeSpreadsheetCell($registration->user->profile->asal_instansi ?? null),
            DataMasker::sanitizeSpreadsheetCell($registration->field->competition->judul_lomba ?? null),
            DataMasker::sanitizeSpreadsheetCell($registration->field->nama_bidang ?? 'Umum'),
            DataMasker::sanitizeSpreadsheetCell(strtoupper($registration->jalur_pendaftaran ?? '-')),
            DataMasker::sanitizeSpreadsheetCell($registration->created_at->format('d-m-Y H:i')),
        ];
    }
}