<?php

namespace App\Http\Controllers;

use App\Exports\PesertaExport;
use Maatwebsite\Excel\Facades\Excel;
use App\Models\Competition;
use App\Models\CompetitionField;
use App\Models\PaymentTransaction;
use App\Models\Registration;
use App\Models\User;
use App\Services\MediaService;
use App\Services\XenditPaymentService;
use Illuminate\Http\Request;
use Illuminate\Pagination\LengthAwarePaginator;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Log;
use Illuminate\Support\Str;
use Illuminate\Validation\ValidationException;
use Illuminate\Validation\Rule;
use Carbon\Carbon;

class OrganizerController extends Controller
{
    // Fungsi untuk Download Excel
    public function exportExcel()
{
    $user = Auth::user();
    $namaFile = 'data-peserta-' . now()->format('Y-m-d') . '.csv';

    // Ambil data peserta sesuai lomba milik $user->id
    $registrations = Registration::with(['user', 'field.competition'])
        ->whereHas('field.competition', fn ($q) => $q->where('user_id', $user->id))
        ->get();

    return response()->streamDownload(function () use ($registrations) {
        $handle = fopen('php://output', 'w');
        // Tambahkan UTF-8 BOM agar Microsoft Excel langsung membaca kolom & karakter dengan rapi
        fprintf($handle, chr(0xEF) . chr(0xBB) . chr(0xBF));

        fputcsv($handle, ['No', 'Nama Peserta', 'Email', 'Lomba', 'Status Pembayaran']);

        foreach ($registrations as $index => $reg) {
            fputcsv($handle, [
                $index + 1,
                $reg->user->name ?? '-',
                $reg->user->email ?? '-',
                $reg->field->competition->title ?? '-',
                $reg->status_pembayaran ?? '-',
            ]);
        }

        fclose($handle);
    }, $namaFile, [
        'Content-Type' => 'text/csv; charset=UTF-8',
    ]);
}

    // 1. Menampilkan Dashboard Penyelenggara (Dioptimasi: 1 kueri agregasi PostgreSQL + lazy short-circuit)
    public function index(Request $request)
    {
        $user = Auth::user();
        $perPage = 10;

        // 1. Satu kueri agregasi PostgreSQL (COUNT(*) FILTER) untuk semua metrik dashboard
        $stats = DB::table('registrations')
            ->join('competition_fields', 'registrations.competition_field_id', '=', 'competition_fields.id')
            ->join('competitions', 'competition_fields.competition_id', '=', 'competitions.id')
            ->where('competitions.user_id', $user->id)
            ->selectRaw("
                COUNT(*) AS total_pendaftar,
                COUNT(*) FILTER (WHERE registrations.status_pembayaran = 'sukses') AS peserta_valid,
                COUNT(*) FILTER (WHERE registrations.status_pembayaran IN ('menunggu', 'menunggu_verifikasi')) AS peserta_pending
            ")
            ->first();

        $totalPendaftar = (int) ($stats->total_pendaftar ?? 0);
        $pesertaValid = (int) ($stats->peserta_valid ?? 0);
        $pesertaPending = (int) ($stats->peserta_pending ?? 0);

        $validPage = max(1, (int) $request->query('valid_page', 1));
        $pendingPage = max(1, (int) $request->query('pending_page', 1));

        // 2. Hanya jalankan kueri data jika count > 0, dan gunakan total dari kueri agregasi (hilangkan duplicate COUNT paginate)
        if ($pesertaValid > 0) {
            $validItems = Registration::query()
                ->select([
                    'registrations.id',
                    'registrations.user_id',
                    'registrations.competition_field_id',
                    'registrations.jalur_pendaftaran',
                    'registrations.status_pembayaran',
                    'registrations.created_at',
                ])
                ->join('competition_fields', 'registrations.competition_field_id', '=', 'competition_fields.id')
                ->join('competitions', 'competition_fields.competition_id', '=', 'competitions.id')
                ->where('competitions.user_id', $user->id)
                ->where('registrations.status_pembayaran', 'sukses')
                ->with([
                    'user:id',
                    'user.profile:id,user_id,nama_lengkap,no_wa,asal_instansi',
                    'field:id,competition_id,nama_bidang',
                    'field.competition:id,judul_lomba',
                ])
                ->orderByDesc('registrations.created_at')
                ->forPage($validPage, $perPage)
                ->get();
        } else {
            $validItems = collect();
        }

        $validRegistrations = new LengthAwarePaginator(
            $validItems,
            $pesertaValid,
            $perPage,
            $validPage,
            [
                'path' => $request->url(),
                'pageName' => 'valid_page',
            ]
        );

        if ($pesertaPending > 0) {
            $pendingItems = Registration::query()
                ->select([
                    'registrations.id',
                    'registrations.user_id',
                    'registrations.competition_field_id',
                    'registrations.jalur_pendaftaran',
                    'registrations.status_pembayaran',
                    'registrations.bukti_follow',
                    'registrations.bukti_share',
                    'registrations.bukti_komentar',
                    'registrations.bukti_follow_media_id',
                    'registrations.bukti_share_media_id',
                    'registrations.bukti_komentar_media_id',
                    'registrations.created_at',
                ])
                ->join('competition_fields', 'registrations.competition_field_id', '=', 'competition_fields.id')
                ->join('competitions', 'competition_fields.competition_id', '=', 'competitions.id')
                ->where('competitions.user_id', $user->id)
                ->whereIn('registrations.status_pembayaran', ['menunggu', 'menunggu_verifikasi'])
                ->with([
                    'user:id',
                    'user.profile:id,user_id,nama_lengkap,no_wa,asal_instansi',
                    'field:id,competition_id,nama_bidang',
                    'field.competition:id,judul_lomba',
                ])
                ->orderByDesc('registrations.created_at')
                ->forPage($pendingPage, $perPage)
                ->get();
        } else {
            $pendingItems = collect();
        }

        $pendingRegistrations = new LengthAwarePaginator(
            $pendingItems,
            $pesertaPending,
            $perPage,
            $pendingPage,
            [
                'path' => $request->url(),
                'pageName' => 'pending_page',
            ]
        );

        return view('penyelenggara.dashboard', compact(
            'user',
            'totalPendaftar',
            'pesertaValid',
            'pesertaPending',
            'pendingRegistrations',
            'validRegistrations'
        ));
    }

    // 2. Fungsi Manajemen Lomba (Dioptimasi: 1 kueri SQL, bebas N+1 count & fields)
    public function manajemen()
    {
        $user = Auth::user();

        $competitions = Competition::query()
            ->select([
                'id',
                'user_id',
                'judul_lomba',
                'poster',
                'poster_media_id',
                'tanggal_pelaksanaan',
                'tgl_buka_pendaftaran',
                'tgl_tutup_pendaftaran',
                'kuota_peserta',
                'is_pendaftaran_tutup',
                'status',
                'created_at',
            ])
            ->where('user_id', $user->id)
            ->withCount('registrations')
            ->withMin('fields', 'harga')
            ->withMax('fields', 'harga')
            ->latest()
            ->get();

        return view('penyelenggara.manajemen', compact('user', 'competitions'));
    }

    // Khusus untuk memanggil form kosong tambah lomba
    public function create()
    {
        if (Auth::user()->status_verifikasi !== 'verified') {
            return redirect()->route('penyelenggara.manajemen')
                ->with('error', 'Akses ditolak. Akun Anda belum diverifikasi oleh Admin.');
        }
        return view('penyelenggara.create');
    }

    // 3. Memproses Data dari Form Tambah Lomba
    public function store(Request $request, MediaService $mediaService)
    {   
        if (Auth::user()->status_verifikasi !== 'verified') {
            return redirect()->route('penyelenggara.manajemen')
                ->with('error', 'Akses ditolak. Akun Anda belum diverifikasi oleh Admin.');
        }
        
        $request->validate([
            'judul_lomba' => 'required|string|max:255',
            'kategori' => 'required|string|in:akademik,teknologi_it,ekonomi_bisnis,karya_tulis,seni_desain,kesehatan,soshum_hukum',
            'tingkat_sekolah' => 'required|string|in:sd,smp,sma,mahasiswa',
            'tingkat_lomba' => 'required|in:kota,umum,provinsi,nasional,internasional',
            'tanggal_pelaksanaan' => 'nullable|date',

            'tgl_buka_pendaftaran' => 'required|date',
            'tgl_tutup_pendaftaran' => 'required|date|after_or_equal:tgl_buka_pendaftaran',
            'kuota_peserta' => 'required|integer|min:1',

            'deskripsi' => 'nullable|string|max:5000',
            'link_panduan' => 'nullable|url:http,https|max:500',
            'poster' => 'nullable|image|mimes:jpeg,jpg,png,webp|max:2048',
            'benefits' => 'nullable|array',
            'benefits.*' => 'string|max:255',

            'bidang' => 'required|array|min:1',
            'bidang.*.nama_bidang' => 'required|string|max:255',
            'bidang.*.harga' => 'required|numeric|min:0',
            'bidang.*.link_wa' => 'required|url:http,https|max:500',
        ]);

        DB::beginTransaction();
        try {
            /** @var User $user */
            $user = Auth::user();

            $posterMediaId = null;
            if ($request->hasFile('poster')) {
                $posterMediaId = $mediaService->upload(
                    $request->file('poster'),
                    MediaService::IMAGE_MIMES,
                    false,
                    (int) $user->id,
                    'poster'
                )->id;
            }

            $status = 'draf';
            $isPaid = false;
            $tingkat = strtolower($request->tingkat_lomba);

            if (in_array($tingkat, ['kota', 'umum'])) {
                if ($user->kuota_gratis > 0) {
                    $user->decrement('kuota_gratis');
                    $status = 'aktif';
                } else {
                    $isPaid = true;
                }
            } else {
                $isPaid = true;
            }

            $competition = Competition::create([
                'user_id' => $user->id,
                'judul_lomba' => $request->judul_lomba,
                'kategori' => $request->kategori,
                'tingkat_sekolah' => $request->tingkat_sekolah,
                'deskripsi' => $request->deskripsi ?? 'Deskripsi belum tersedia.',
                'poster' => null,
                'poster_media_id' => $posterMediaId,
                'tanggal_pelaksanaan' => $request->tanggal_pelaksanaan,

                'tgl_buka_pendaftaran' => $request->tgl_buka_pendaftaran,
                'tgl_tutup_pendaftaran' => $request->tgl_tutup_pendaftaran,
                'kuota_peserta' => $request->kuota_peserta,
                'is_pendaftaran_tutup' => false,

                'tingkat_lomba' => $request->tingkat_lomba,
                'link_panduan' => $request->link_panduan,
                'status' => $status,
                'benefits' => $request->benefits ? json_encode($request->benefits) : null,
            ]);

            foreach ($request->bidang as $item) {
                $tipe = $item['harga'] == 0 ? 'gratis' : 'berbayar';
                CompetitionField::create([
                    'competition_id' => $competition->id,
                    'nama_bidang' => $item['nama_bidang'],
                    'tipe_pendaftaran' => $tipe,
                    'harga' => $item['harga'],
                    'link_wa' => $item['link_wa'],
                ]);
            }

            DB::commit();

            if ($isPaid) {
                return redirect()->route('penyelenggara.payment', $competition->id);
            }

            return redirect()->route('penyelenggara.dashboard')->with('success', 'Lomba berhasil diterbitkan!');
        } catch (ValidationException $e) {
            DB::rollback();
            throw $e;
        } catch (\Exception $e) {
            DB::rollback();
            report($e);
            return back()->withErrors('Terjadi kendala teknis pada sistem.')->withInput();
        }
    }

    // 4. Menampilkan Form Edit
    public function edit($id)
    {
        $lomba = Competition::with('fields')->where('user_id', Auth::id())->findOrFail($id);
        return view('penyelenggara.edit', compact('lomba'));
    }

    // 5. Memproses Data Update
    public function update(Request $request, $id, MediaService $mediaService)
    {
        $lomba = Competition::where('user_id', Auth::id())->findOrFail($id);

        $request->validate([
            'judul_lomba' => 'required|string|max:255',
            'kategori' => 'required|string|in:akademik,teknologi_it,ekonomi_bisnis,karya_tulis,seni_desain,kesehatan,soshum_hukum',
            'tingkat_sekolah' => 'required|string|in:sd,smp,sma,mahasiswa',
            'deskripsi' => 'sometimes|nullable|string|max:5000',
            'tanggal_pelaksanaan' => 'required|date',

            'tgl_buka_pendaftaran' => 'required|date',
            'tgl_tutup_pendaftaran' => 'required|date|after_or_equal:tgl_buka_pendaftaran',
            'kuota_peserta' => 'required|integer|min:1',

            'link_panduan' => 'nullable|url:http,https|max:500',
            'poster' => 'nullable|image|mimes:jpeg,jpg,png,webp|max:2048',
            'benefits' => 'nullable|array',
            'benefits.*' => 'string|max:255',

            'bidang' => 'required|array|min:1',
            'bidang.*.id' => [
                'nullable',
                Rule::exists('competition_fields', 'id')->where('competition_id', $lomba->id),
            ],
            'bidang.*.nama_bidang' => 'required|string|max:255',
            'bidang.*.harga' => 'required|numeric|min:0',
            'bidang.*.link_wa' => 'required|url:http,https|max:500',
        ]);

        DB::beginTransaction();
        try {
            if ($request->hasFile('poster')) {
                $newPoster = $mediaService->upload(
                    $request->file('poster'),
                    MediaService::IMAGE_MIMES,
                    false,
                    (int) Auth::id(),
                    'poster'
                );
                $mediaService->delete($lomba->poster_media_id);
                $lomba->poster = null;
                $lomba->poster_media_id = $newPoster->id;
            }

            $lomba->update([
                'judul_lomba' => $request->judul_lomba,
                'kategori' => $request->kategori,
                'tingkat_sekolah' => $request->tingkat_sekolah,
                'deskripsi' => $request->input('deskripsi', $lomba->deskripsi),
                'tanggal_pelaksanaan' => $request->tanggal_pelaksanaan,

                'tgl_buka_pendaftaran' => $request->tgl_buka_pendaftaran,
                'tgl_tutup_pendaftaran' => $request->tgl_tutup_pendaftaran,
                'kuota_peserta' => $request->kuota_peserta,

                'link_panduan' => $request->link_panduan,
                'benefits' => $request->benefits ? json_encode($request->benefits) : null,
            ]);

            $submittedFieldIds = [];
            if ($request->has('bidang')) {
                foreach ($request->bidang as $item) {
                    $field = CompetitionField::updateOrCreate(
                        [
                            'id' => $item['id'] ?? null,
                            'competition_id' => $lomba->id
                        ],
                        [
                            'nama_bidang' => $item['nama_bidang'],
                            'tipe_pendaftaran' => $item['harga'] == 0 ? 'gratis' : 'berbayar',
                            'harga' => $item['harga'],
                            'link_wa' => $item['link_wa'],
                        ]
                    );
                    $submittedFieldIds[] = $field->id;
                }
            }

            CompetitionField::where('competition_id', $lomba->id)
                ->whereNotIn('id', $submittedFieldIds)
                ->delete();

            DB::commit();
            return redirect()->route('penyelenggara.dashboard')->with('success', 'Data lomba berhasil diperbarui!');
        } catch (ValidationException $e) {
            DB::rollback();
            throw $e;
        } catch (\Exception $e) {
            DB::rollback();
            report($e);
            return back()->withErrors('Terjadi kendala teknis pada sistem.')->withInput();
        }
    }

    // 6. Menghapus Lomba
    public function destroy($id, MediaService $mediaService)
    {
        $lomba = Competition::where('user_id', Auth::id())->findOrFail($id);

        if ($lomba->hasParticipantsOrPayments()) {
            $lomba->archiveForDeletedOrganizer();

            return redirect()->route('penyelenggara.dashboard')
                ->with('success', 'Lomba sudah memiliki peserta atau transaksi sehingga ditutup/diarsipkan agar riwayat Pesanan & pembayaran tetap aman.');
        }

        $lomba->deleteWithPoster($mediaService);

        return redirect()->route('penyelenggara.dashboard')->with('success', 'Lomba dan semua bidangnya berhasil dihapus bersih!');
    }

    // 7. Menampilkan Halaman Pembayaran Publikasi Lomba (Xendit)
    public function payment(Request $request, $id)
    {
        $lomba = Competition::findOrFail($id);

        if ((int) $lomba->user_id !== (int) Auth::id()) {
            Log::warning('IDOR attempt detected on organizer payment page', [
                'user_id' => Auth::id(),
                'competition_id' => $lomba->id,
                'owner_id' => $lomba->user_id,
                'ip' => $request->ip(),
            ]);

            abort(403, 'Akses ditolak.');
        }

        $harga = XenditPaymentService::getCompetitionPublishAmount($lomba->tingkat_lomba);

        $latestTransaction = PaymentTransaction::where('payment_type', PaymentTransaction::TYPE_COMPETITION_PUBLISH)
            ->where('reference_id', $lomba->id)
            ->where('user_id', Auth::id())
            ->latest()
            ->first();

        return view('penyelenggara.payment', compact('lomba', 'harga', 'latestTransaction'));
    }

    // 8. Membuat / Membuka Invoice Pembayaran Xendit untuk Publikasi Lomba (Anti Price-Tampering & Anti IDOR)
    public function pay(Request $request, $id, XenditPaymentService $xenditService)
    {
        $lomba = Competition::findOrFail($id);

        if ((int) $lomba->user_id !== (int) Auth::id()) {
            Log::warning('IDOR attempt detected on organizer invoice creation', [
                'user_id' => Auth::id(),
                'competition_id' => $lomba->id,
                'owner_id' => $lomba->user_id,
                'ip' => $request->ip(),
            ]);

            abort(403, 'Akses ditolak.');
        }

        if ($lomba->status === 'aktif') {
            return redirect()->route('penyelenggara.dashboard')->with('success', 'Lomba ini sudah berstatus AKTIF.');
        }

        // Harga publikasi WAJIB diambil dari konstanta server berdasarkan tingkat lomba di database
        $harga = XenditPaymentService::getCompetitionPublishAmount($lomba->tingkat_lomba);

        if ($harga <= 0) {
            $lomba->update(['status' => 'aktif']);

            return redirect()->route('penyelenggara.dashboard')->with('success', 'Lomba berhasil diaktifkan!');
        }

        $description = 'Biaya Publikasi Lomba (' . ucfirst($lomba->tingkat_lomba) . '): ' . $lomba->judul_lomba;
        $successUrl = route('payment.callback', ['transaction' => '__TRANSACTION_ID__']);
        $failureUrl = route('payment.failed', ['transaction' => '__TRANSACTION_ID__']);

        try {
            $transaction = $xenditService->createInvoice(
                Auth::user(),
                PaymentTransaction::TYPE_COMPETITION_PUBLISH,
                (int) $lomba->id,
                $harga,
                $description,
                $successUrl,
                $failureUrl
            );
        } catch (\Throwable $e) {
            Log::error('Failed creating Xendit invoice for competition publish', [
                'user_id' => Auth::id(),
                'competition_id' => $lomba->id,
                'exception' => get_class($e),
                'message' => $e->getMessage(),
            ]);

            return back()->with('error', 'Gagal memproses tagihan pembayaran. Silakan coba beberapa saat lagi.');
        }

        if ($transaction->isPaid()) {
            return redirect()->route('penyelenggara.dashboard')->with('success', 'Pembayaran publikasi sudah terverifikasi lunas! Lomba Anda sekarang AKTIF.');
        }

        return redirect()->away($transaction->invoice_url);
    }

    // 8b. Cek Status Pembayaran Publikasi Lomba Langsung ke Server Xendit
    public function checkStatus(Request $request, $id, XenditPaymentService $xenditService)
    {
        $lomba = Competition::findOrFail($id);

        if ((int) $lomba->user_id !== (int) Auth::id()) {
            Log::warning('IDOR attempt detected on organizer payment status check', [
                'user_id' => Auth::id(),
                'competition_id' => $lomba->id,
                'owner_id' => $lomba->user_id,
                'ip' => $request->ip(),
            ]);

            abort(403, 'Akses ditolak.');
        }

        $transaction = PaymentTransaction::where('payment_type', PaymentTransaction::TYPE_COMPETITION_PUBLISH)
            ->where('reference_id', $lomba->id)
            ->where('user_id', Auth::id())
            ->latest()
            ->first();

        if (! $transaction) {
            return back()->with('warning', 'Belum ada tagihan pembayaran yang dibuat. Silakan klik "Bayar Sekarang".');
        }

        try {
            $synced = $xenditService->verifyAndSyncInvoice($transaction);
        } catch (\Throwable $e) {
            Log::error('Failed verifying Xendit invoice status for competition publish', [
                'user_id' => Auth::id(),
                'competition_id' => $lomba->id,
                'transaction_id' => $transaction->id,
                'exception' => get_class($e),
                'message' => $e->getMessage(),
            ]);

            return back()->with('error', 'Gagal memeriksa status pembayaran saat ini. Silakan coba beberapa saat lagi.');
        }

        if ($synced->isPaid()) {
            return redirect()->route('penyelenggara.dashboard')->with('success', 'Pembayaran publikasi berhasil diverifikasi! Lomba Anda sekarang AKTIF.');
        }

        if ($synced->status === PaymentTransaction::STATUS_EXPIRED) {
            return back()->with('error', 'Tagihan pembayaran sudah kedaluwarsa. Silakan klik "Bayar Sekarang" untuk membuat tagihan baru.');
        }

        return back()->with('warning', 'Pembayaran masih berstatus PENDING. Silakan selesaikan pembayaran melalui halaman Xendit.');
    }

    // 9. Verifikasi Pendaftaran Peserta
    public function verify(Request $request, $id)
    {
        $request->validate([
            'status' => 'required|in:sukses,gagal'
        ]);

        $registration = Registration::whereHas('field.competition', function ($query) {
            $query->where('user_id', Auth::id());
        })->findOrFail($id);

        $registration->update([
            'status_pembayaran' => $request->status
        ]);

        $pesan = $request->status === 'sukses' ? 'Peserta berhasil diverifikasi! ✅' : 'Pendaftaran peserta ditolak. ❌';
        return back()->with('success', $pesan);
    }

    // 10. Saklar Tutup/Buka Pendaftaran Manual
    public function toggleStatus(Request $request, $id)
    {
        $lomba = Competition::where('user_id', Auth::id())->findOrFail($id);
        $isTutup = $request->has('is_pendaftaran_tutup');

        $lomba->update([
            'is_pendaftaran_tutup' => $isTutup
        ]);

        $pesan = $isTutup
            ? 'Rem Darurat ditarik: Pendaftaran lomba berhasil DITUTUP!'
            : 'Saklar dimatikan: Pendaftaran lomba kembali DIBUKA!';

        return back()->with('success', $pesan);
    }

    // 11. Halaman Statistik & Laporan
    public function statistik()
    {
        $user = Auth::user();
        
        // 1. Ambil semua lomba milik panitia (hanya kolom yang diperlukan)
        $competitions = Competition::query()
            ->select(['id', 'judul_lomba', 'created_at'])
            ->where('user_id', $user->id)
            ->latest()
            ->get();

        // 2. Ambil semua registrasi terkait lomba tersebut hanya jika lomba ada
        if ($competitions->isNotEmpty()) {
            $allRegistrations = Registration::query()
                ->select([
                    'registrations.id',
                    'registrations.user_id',
                    'registrations.competition_field_id',
                    'registrations.jalur_pendaftaran',
                    'registrations.status_pembayaran',
                    'registrations.created_at',
                ])
                ->join('competition_fields', 'registrations.competition_field_id', '=', 'competition_fields.id')
                ->join('competitions', 'competition_fields.competition_id', '=', 'competitions.id')
                ->where('competitions.user_id', $user->id)
                ->with([
                    'user:id',
                    'user.profile:id,user_id,asal_instansi',
                    'field:id,competition_id,harga',
                ])
                ->get();
        } else {
            $allRegistrations = collect();
        }

        // ==========================================
        // DATA GRAFIK 1: Pemasukan & Jalur
        // ==========================================
        // Asumsi nilai kolom di DB adalah 'gratis' dan 'berbayar'
        $jalurGratis = $allRegistrations->where('jalur_pendaftaran', 'gratis')->count();
        $jalurBerbayar = $allRegistrations->whereIn('jalur_pendaftaran', ['berbayar', 'premium'])->count(); 
        $totalPendapatan = $allRegistrations->whereIn('status_pembayaran', ['sukses', 'lolos', 'lunas'])->sum(function ($reg) {
            return $reg->field->harga ?? 0;
        });

        // ==========================================
        // DATA GRAFIK 2: Tren Pendaftaran 14 Hari Terakhir
        // ==========================================
        $tanggalMulai = Carbon::now()->subDays(13)->startOfDay();
        $trenData = $allRegistrations->where('created_at', '>=', $tanggalMulai)
            ->groupBy(function ($reg) {
                return Carbon::parse($reg->created_at)->format('Y-m-d');
            });

        $labelTren = [];
        $dataTren = [];
        
        // Looping mundur 14 hari agar tanggal yang kosong tetap terisi angka 0
        for ($i = 0; $i < 14; $i++) {
            $tgl = Carbon::now()->subDays(13 - $i)->format('Y-m-d');
            $labelTren[] = Carbon::parse($tgl)->format('d M');
            $dataTren[] = isset($trenData[$tgl]) ? $trenData[$tgl]->count() : 0;
        }

        // ==========================================
        // DATA GRAFIK 3: Kinerja Verifikasi per Lomba
        // ==========================================
        $labelLomba = [];
        $dataSukses = [];
        $dataPending = [];
        $dataGagal = [];

        foreach ($competitions as $lomba) {
            // Potong judul agar label di bawah grafik tidak kepanjangan
            $labelLomba[] = Str::limit($lomba->judul_lomba, 15);
            $regsLomba = $allRegistrations->where('field.competition_id', $lomba->id);
            
            $dataSukses[] = $regsLomba->whereIn('status_pembayaran', ['sukses', 'lolos', 'lunas'])->count();
            $dataPending[] = $regsLomba->whereIn('status_pembayaran', ['menunggu', 'menunggu_verifikasi'])->count();
            $dataGagal[] = $regsLomba->where('status_pembayaran', 'gagal')->count();
        }

        // ==========================================
        // DATA GRAFIK 4: Top 5 Instansi
        // ==========================================
        $instansiCounts = [];
        foreach ($allRegistrations as $reg) {
            // Cek field instansi / asal_instansi
            $instansi = $reg->user->profile->asal_instansi ?? $reg->user->profile->instansi ?? 'Umum / Lainnya';
            if (!isset($instansiCounts[$instansi])) {
                $instansiCounts[$instansi] = 0;
            }
            $instansiCounts[$instansi]++;
        }
        
        // Urutkan dari yang terbanyak dan potong ambil 5 teratas
        arsort($instansiCounts);
        $topInstansi = array_slice($instansiCounts, 0, 5);
        
        $labelInstansi = array_keys($topInstansi);
        $dataInstansi = array_values($topInstansi);

        // Lempar semua data super lengkap ini ke View baru
        return view('penyelenggara.statistik', compact(
            'user',
            'jalurGratis', 'jalurBerbayar', 'totalPendapatan',
            'labelTren', 'dataTren',
            'labelLomba', 'dataSukses', 'dataPending', 'dataGagal',
            'labelInstansi', 'dataInstansi'
        ));
    }
}