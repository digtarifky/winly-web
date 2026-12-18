<?php

namespace Tests\Unit;

use App\Exports\PesertaExport;
use Illuminate\Support\Carbon;
use PHPUnit\Framework\TestCase;

class PesertaExportTest extends TestCase
{
    public function test_maps_masked_and_sanitized_registration_data(): void
    {
        $registration = (object) [
            'user' => (object) [
                'email' => '=fauzan@example.com',
                'profile' => (object) [
                    'nama_lengkap' => '=Peserta',
                    'no_wa' => '081234567890',
                    'asal_instansi' => 'Sekolah',
                ],
            ],
            'field' => (object) [
                'competition' => (object) [
                    'judul_lomba' => 'Lomba',
                ],
                'nama_bidang' => 'Umum',
            ],
            'jalur_pendaftaran' => 'gratis',
            'created_at' => Carbon::parse('2026-12-15 09:00:00'),
        ];

        $export = new PesertaExport(1);

        $this->assertSame(
            [1, "'=Peserta", "'=******@example.com", '0812****7890', 'Sekolah', 'Lomba', 'Umum', 'GRATIS', '15-12-2026 09:00'],
            $export->map($registration)
        );
    }
}
