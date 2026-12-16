<?php

namespace App\Http\Controllers;

use Carbon\Carbon;
use App\Models\Competition;
use Illuminate\Http\Request;

class PublicController extends Controller
{
    public function index()
    {
        try {
            $hariIni = \Carbon\Carbon::now()->startOfDay();
            $batasH7 = $hariIni->copy()->addDays(7)->endOfDay();

            // 1. Saring dari Database (hanya lomba dengan penyelenggara aktif)
            $queryLombaBuka = \App\Models\Competition::with('fields')
                ->withCount('registrations')
                ->visibleToParticipants()
                ->where(function($query) use ($hariIni) {
                    $query->whereNull('tgl_tutup_pendaftaran')
                          ->orWhere('tgl_tutup_pendaftaran', '>=', $hariIni);
                })
                ->latest()
                ->get();

            // 2. Saring Kuota Penuh
            $semuaLombaAman = $queryLombaBuka->filter(function ($lomba) {
                $kuota = $lomba->kuota_peserta ?? 100;
                return $lomba->registrations_count < $kuota;
            });

            // 3. Data Upcoming Deadlines
            $upcomingDeadlines = $semuaLombaAman->filter(function ($lomba) use ($hariIni, $batasH7) {
                if (!$lomba->tgl_tutup_pendaftaran) return false;
                $tglTutup = \Carbon\Carbon::parse($lomba->tgl_tutup_pendaftaran)->endOfDay();
                return $tglTutup->between($hariIni, $batasH7);
            })->sortBy('tgl_tutup_pendaftaran')->take(3);

            // 4. Data Kompetisi Seru
            $latestCompetitions = $semuaLombaAman->take(3);

            return view('home', compact('latestCompetitions', 'upcomingDeadlines'));
        } catch (\Exception $e) {
            report($e);

            return view('home', [
                'latestCompetitions' => collect(),
                'upcomingDeadlines' => collect(),
            ])->withErrors([
                'db' => 'Terjadi kendala teknis pada sistem.',
            ]);
        }
    }

    public function competitions(Request $request)
    {
        try {
            $hariIni = Carbon::now()->startOfDay();
            $batasH7 = $hariIni->copy()->addDays(7)->endOfDay();

            // Reminder H-7 di halaman competitions (hanya lomba dengan penyelenggara aktif)
            $upcomingDeadlines = Competition::withCount('registrations')
                ->visibleToParticipants()
                ->whereNotNull('tgl_tutup_pendaftaran')
                ->whereBetween('tgl_tutup_pendaftaran', [$hariIni, $batasH7])
                ->orderBy('tgl_tutup_pendaftaran', 'asc')
                ->get()
                ->filter(function ($lomba) {
                    $kuota = $lomba->kuota_peserta ?? 100;
                    return $lomba->registrations_count < $kuota;
                });

            // Daftar katalog kompetisi peserta + dukungan search & filter server-side
            $competitionsQuery = Competition::with('fields')
                ->withCount('registrations')
                ->visibleToParticipants();

            $search = trim((string) ($request->query('search') ?? $request->query('q', '')));
            if ($search !== '') {
                $escaped = addcslashes(mb_strtolower($search), '%_\\');
                $competitionsQuery->whereRaw('LOWER(judul_lomba) LIKE ?', ['%' . $escaped . '%']);
            }

            $kategori = strtolower(trim((string) $request->query('kategori', '')));
            if ($kategori !== '' && $kategori !== 'semua') {
                $competitionsQuery->whereRaw('LOWER(kategori) = ?', [$kategori]);
            }

            $tingkat = strtolower(trim((string) ($request->query('tingkat') ?? $request->query('tingkat_sekolah', ''))));
            if ($tingkat !== '' && $tingkat !== 'semua') {
                $competitionsQuery->whereRaw('LOWER(tingkat_sekolah) = ?', [$tingkat]);
            }

            $biaya = strtolower(trim((string) $request->query('biaya', '')));
            if ($biaya === 'gratis') {
                $competitionsQuery->whereHas('fields', function ($query): void {
                    $query->whereIn('tipe_pendaftaran', ['gratis', 'pilihan']);
                });
            } elseif (in_array($biaya, ['premium', 'berbayar'], true)) {
                $competitionsQuery->whereHas('fields', function ($query): void {
                    $query->whereIn('tipe_pendaftaran', ['berbayar', 'pilihan']);
                });
            }

            $competitions = $competitionsQuery
                ->latest()
                ->get();

            return view('competitions', compact('competitions', 'upcomingDeadlines'));
        } catch (\Exception $e) {
            report($e);

            return view('competitions', [
                'competitions' => collect(),
                'upcomingDeadlines' => collect(),
            ])->withErrors([
                'db' => 'Terjadi kendala teknis pada sistem.',
            ]);
        }
    }
}