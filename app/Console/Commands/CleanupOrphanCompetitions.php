<?php

namespace App\Console\Commands;

use App\Models\Competition;
use App\Services\MediaService;
use Illuminate\Console\Command;
use Illuminate\Support\Facades\DB;

class CleanupOrphanCompetitions extends Command
{
    /**
     * The name and signature of the console command.
     *
     * @var string
     */
    protected $signature = 'competitions:cleanup-orphans
                            {--dry-run : Hanya tampilkan daftar lomba orphan tanpa mengubah database}';

    /**
     * The console command description.
     *
     * @var string
     */
    protected $description = 'Bersihkan atau arsipkan lomba yang akun penyelenggaranya sudah terhapus/tidak aktif tanpa merusak riwayat Pesanan & Xendit.';

    public function handle(MediaService $mediaService): int
    {
        $dryRun = (bool) $this->option('dry-run');

        $orphans = Competition::query()
            ->whereDoesntHave('user', function ($query): void {
                $query->where('role', 'penyelenggara');
            })
            ->get();

        if ($orphans->isEmpty()) {
            $this->info('Tidak ditemukan data lomba orphan.');

            return self::SUCCESS;
        }

        $deletedCount = 0;
        $archivedCount = 0;
        $alreadyArchivedCount = 0;

        foreach ($orphans as $competition) {
            if ($competition->hasParticipantsOrPayments()) {
                if ($competition->status === 'tutup' && $competition->is_pendaftaran_tutup) {
                    $alreadyArchivedCount++;
                    continue;
                }

                if ($dryRun) {
                    $this->line("[DRY-RUN][ARSIP] Lomba #{$competition->id} ({$competition->judul_lomba}) memiliki peserta/transaksi -> akan ditutup/diarsipkan.");
                } else {
                    DB::transaction(function () use ($competition): void {
                        $competition->archiveForDeletedOrganizer();
                    });
                    $this->line("[ARSIP] Lomba #{$competition->id} ({$competition->judul_lomba}) ditutup/diarsipkan.");
                }

                $archivedCount++;
            } else {
                if ($dryRun) {
                    $this->line("[DRY-RUN][HAPUS] Lomba #{$competition->id} ({$competition->judul_lomba}) tanpa peserta/transaksi -> akan dihapus permanen beserta posternya.");
                } else {
                    DB::transaction(function () use ($competition, $mediaService): void {
                        $competition->deleteWithPoster($mediaService);
                    });
                    $this->line("[HAPUS] Lomba #{$competition->id} ({$competition->judul_lomba}) dihapus permanen beserta posternya.");
                }

                $deletedCount++;
            }
        }

        $modeLabel = $dryRun ? 'DRY-RUN selesai' : 'Pembersihan selesai';
        $this->info("{$modeLabel}: {$deletedCount} dihapus permanen, {$archivedCount} diarsipkan, {$alreadyArchivedCount} sudah berstatus arsip.");

        return self::SUCCESS;
    }
}
