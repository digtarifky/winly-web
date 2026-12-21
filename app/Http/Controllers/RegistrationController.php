<?php

namespace App\Http\Controllers;

use App\Models\Competition;
use App\Models\CompetitionField;
use App\Models\PaymentTransaction;
use App\Models\Registration;
use App\Services\MediaService;
use App\Services\XenditPaymentService;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Log;

class RegistrationController extends Controller
{
    // 1. Memproses Pendaftaran
    public function store(Request $request, MediaService $mediaService)
    {
        // 1. Validasi data dasar yang dikirim dari form (abaikan input price/amount dari client)
        $request->validate([
            'field_id' => 'required|exists:competition_fields,id',
            'jalur' => 'required|in:gratis,berbayar',
            'bukti_follow' => 'nullable|image|mimes:jpeg,jpg,png,webp|max:2048',
            'bukti_share' => 'nullable|image|mimes:jpeg,jpg,png,webp|max:2048',
            'bukti_komentar' => 'nullable|image|mimes:jpeg,jpg,png,webp|max:2048',
        ]);

        // 2. Ambil data bidang langsung dari database (server-side source of truth)
        $bidang = CompetitionField::with('competition')->findOrFail($request->field_id);
        $competition = $bidang->competition;
        $today = now()->toDateString();

        if (
            ! $competition
            || ! Competition::visibleToParticipants()->whereKey($competition->id)->exists()
            || ! $competition->tgl_buka_pendaftaran
            || ! $competition->tgl_tutup_pendaftaran
        ) {
            return back()->withErrors('Pendaftaran lomba sedang ditutup.');
        }

        if ($today < $competition->tgl_buka_pendaftaran) {
            $tglBuka = \Carbon\Carbon::parse($competition->tgl_buka_pendaftaran)->translatedFormat('d M Y');
            return back()->withErrors("Pendaftaran lomba belum dibuka. Pendaftaran dibuka pada {$tglBuka}.");
        }

        if ($today > $competition->tgl_tutup_pendaftaran) {
            $tglTutup = \Carbon\Carbon::parse($competition->tgl_tutup_pendaftaran)->translatedFormat('d M Y');
            return back()->withErrors("Pendaftaran lomba sudah ditutup pada {$tglTutup}.");
        }

        $kuota = (int) ($competition->kuota_peserta ?? 100);
        $jumlahPendaftarAktif = $competition->registrations()
            ->whereNotIn('status_pembayaran', ['gagal', 'ditolak', 'tolak'])
            ->count();

        if ($jumlahPendaftarAktif >= $kuota) {
            return back()->withErrors('Kuota peserta lomba sudah penuh.');
        }

        $hargaDb = (int) ($bidang->harga ?? 0);

        // Tentukan jalur yang sah berdasarkan konfigurasi database (anti tampering jalur/harga)
        if ($hargaDb <= 0 || $bidang->tipe_pendaftaran === 'gratis') {
            $jalurSah = 'gratis';
        } elseif ($bidang->tipe_pendaftaran === 'berbayar') {
            $jalurSah = 'berbayar';
        } else {
            // tipe_pendaftaran === 'pilihan'
            $jalurSah = $request->jalur;
        }

        // Jika jalur gratis pada bidang yang mensyaratkan bukti, pastikan file diunggah
        if ($jalurSah === 'gratis' && $request->jalur === 'gratis') {
            $request->validate([
                'bukti_follow' => 'required|image|mimes:jpeg,jpg,png,webp|max:2048',
                'bukti_share' => 'required|image|mimes:jpeg,jpg,png,webp|max:2048',
                'bukti_komentar' => 'required|image|mimes:jpeg,jpg,png,webp|max:2048',
            ]);
        }

        // 3. Cek apakah peserta sudah pernah mendaftar
        $pendaftaranLama = Registration::where('user_id', Auth::id())
            ->where('competition_field_id', $bidang->id)
            ->first();

        // 4. LOGIKA PENOLAKAN (DIPERKUAT)
        if ($pendaftaranLama) {
            $statusSaatIni = strtolower(trim($pendaftaranLama->status_pembayaran));
            $statusBolehDaftar = ['gagal', 'ditolak', 'tolak'];

            if (! in_array($statusSaatIni, $statusBolehDaftar, true)) {
                return back()->withErrors('Gagal: Kamu sudah terdaftar di bidang ini dan statusmu sedang diproses/lolos!');
            }
        }

        // Untuk lomba benar-benar GRATIS (harga == 0) tanpa jalur berbayar, proses langsung tanpa Xendit
        $statusPendaftaranBaru = $jalurSah === 'gratis' ? 'menunggu_verifikasi' : 'menunggu';

        // 5-6. Simpan bukti dan pendaftaran atomik agar tidak meninggalkan media yatim.
        $registration = DB::transaction(function () use (
            $request,
            $mediaService,
            $pendaftaranLama,
            $bidang,
            $jalurSah,
            $statusPendaftaranBaru
        ) {
            $proofMedia = [];
            foreach ([
                'bukti_follow' => 'bukti_follow_media_id',
                'bukti_share' => 'bukti_share_media_id',
                'bukti_komentar' => 'bukti_komentar_media_id',
            ] as $inputName => $mediaColumn) {
                if ($request->hasFile($inputName)) {
                    $proofMedia[$inputName] = $mediaService->upload(
                        $request->file($inputName),
                        MediaService::IMAGE_MIMES,
                        true,
                        (int) Auth::id(),
                        $inputName
                    )->id;
                    $mediaService->delete($pendaftaranLama?->{$mediaColumn});
                } else {
                    $proofMedia[$inputName] = $pendaftaranLama?->{$mediaColumn};
                }
            }

            if ($pendaftaranLama) {
                $pendaftaranLama->update([
                    'jalur_pendaftaran' => $jalurSah,
                    'bukti_follow' => $request->hasFile('bukti_follow') ? null : $pendaftaranLama->bukti_follow,
                    'bukti_share' => $request->hasFile('bukti_share') ? null : $pendaftaranLama->bukti_share,
                    'bukti_komentar' => $request->hasFile('bukti_komentar') ? null : $pendaftaranLama->bukti_komentar,
                    'bukti_follow_media_id' => $proofMedia['bukti_follow'],
                    'bukti_share_media_id' => $proofMedia['bukti_share'],
                    'bukti_komentar_media_id' => $proofMedia['bukti_komentar'],
                    'status_pembayaran' => $statusPendaftaranBaru,
                ]);

                return $pendaftaranLama;
            }

            return Registration::create([
                'user_id' => Auth::id(),
                'competition_field_id' => $bidang->id,
                'jalur_pendaftaran' => $jalurSah,
                'bukti_follow' => null,
                'bukti_share' => null,
                'bukti_komentar' => null,
                'bukti_follow_media_id' => $proofMedia['bukti_follow'],
                'bukti_share_media_id' => $proofMedia['bukti_share'],
                'bukti_komentar_media_id' => $proofMedia['bukti_komentar'],
                'status_pembayaran' => $statusPendaftaranBaru,
            ]);
        });

        // 7. Redirect berdasarkan jalur (gratis langsung selesai tanpa Xendit; berbayar ke halaman pembayaran Xendit)
        if ($jalurSah === 'gratis' || $hargaDb <= 0) {
            return redirect()->route('home')->with('success', 'Pendaftaran berhasil dikirim! Silakan tunggu verifikasi dari panitia.');
        }

        return redirect()->route('peserta.payment', $registration->id);
    }

    // 2. Menampilkan Halaman Pembayaran Peserta
    public function payment(Request $request, $id)
    {
        $registration = Registration::with('field.competition')->findOrFail($id);

        if ((int) $registration->user_id !== (int) Auth::id()) {
            Log::warning('IDOR attempt detected on peserta payment page', [
                'user_id' => Auth::id(),
                'registration_id' => $registration->id,
                'owner_id' => $registration->user_id,
                'ip' => $request->ip(),
            ]);

            abort(403, 'Akses ditolak. Ini bukan tagihan Anda.');
        }

        $harga = (int) ($registration->field->harga ?? 0);

        $latestTransaction = PaymentTransaction::where('payment_type', PaymentTransaction::TYPE_REGISTRATION)
            ->where('reference_id', $registration->id)
            ->where('user_id', Auth::id())
            ->latest()
            ->first();

        return view('payment', compact('registration', 'latestTransaction', 'harga'));
    }

    // 3. Membuat / Membuka Invoice Pembayaran Xendit (Anti Price-Tampering & Anti IDOR)
    public function pay(Request $request, $id, XenditPaymentService $xenditService)
    {
        $registration = Registration::with('field.competition')->findOrFail($id);

        if ((int) $registration->user_id !== (int) Auth::id()) {
            Log::warning('IDOR attempt detected on peserta invoice creation', [
                'user_id' => Auth::id(),
                'registration_id' => $registration->id,
                'owner_id' => $registration->user_id,
                'ip' => $request->ip(),
            ]);

            abort(403, 'Akses ditolak.');
        }

        if ($registration->status_pembayaran === 'sukses') {
            return redirect()->route('pesanan')->with('success', 'Pendaftaran lomba ini sudah lunas dan aktif.');
        }

        // Nominal WAJIB diambil dari database, abaikan segala input amount/price dari request
        $harga = (int) ($registration->field->harga ?? 0);

        if ($harga <= 0) {
            if ($registration->jalur_pendaftaran === 'gratis') {
                return redirect()->route('pesanan')->with('success', 'Pendaftaran jalur gratis sedang diproses panitia.');
            }

            $registration->update(['status_pembayaran' => 'sukses']);

            return redirect()->route('pesanan')->with('success', 'Pendaftaran gratis Anda telah aktif.');
        }

        if ($registration->status_pembayaran !== 'menunggu') {
            $registration->update(['status_pembayaran' => 'menunggu']);
        }

        $judulLomba = $registration->field->competition->judul_lomba ?? 'Kompetisi Winly';
        $namaBidang = $registration->field->nama_bidang ?? 'Umum';
        $description = 'Pendaftaran Lomba: ' . $judulLomba . ' - ' . $namaBidang;

        $successUrl = route('payment.callback', ['transaction' => '__TRANSACTION_ID__']);
        $failureUrl = route('payment.failed', ['transaction' => '__TRANSACTION_ID__']);

        try {
            $transaction = $xenditService->createInvoice(
                Auth::user(),
                PaymentTransaction::TYPE_REGISTRATION,
                (int) $registration->id,
                $harga,
                $description,
                $successUrl,
                $failureUrl
            );
        } catch (\Throwable $e) {
            Log::error('Failed creating Xendit invoice for registration', [
                'user_id' => Auth::id(),
                'registration_id' => $registration->id,
                'exception' => get_class($e),
                'message' => $e->getMessage(),
            ]);

            return back()->with('error', 'Gagal memproses tagihan pembayaran. Silakan coba beberapa saat lagi.');
        }

        if ($transaction->isPaid()) {
            return redirect()->route('pesanan')->with('success', 'Pembayaran Anda telah terverifikasi lunas!');
        }

        return redirect()->away($transaction->invoice_url);
    }

    // 4. Cek Status Pembayaran Langsung ke Server Xendit
    public function checkStatus(Request $request, $id, XenditPaymentService $xenditService)
    {
        $registration = Registration::with('field.competition')->findOrFail($id);

        if ((int) $registration->user_id !== (int) Auth::id()) {
            Log::warning('IDOR attempt detected on peserta payment status check', [
                'user_id' => Auth::id(),
                'registration_id' => $registration->id,
                'owner_id' => $registration->user_id,
                'ip' => $request->ip(),
            ]);

            abort(403, 'Akses ditolak.');
        }

        $transaction = PaymentTransaction::where('payment_type', PaymentTransaction::TYPE_REGISTRATION)
            ->where('reference_id', $registration->id)
            ->where('user_id', Auth::id())
            ->latest()
            ->first();

        if (! $transaction) {
            return back()->with('warning', 'Belum ada tagihan pembayaran yang dibuat. Silakan klik "Bayar Sekarang".');
        }

        try {
            $synced = $xenditService->verifyAndSyncInvoice($transaction);
        } catch (\Throwable $e) {
            Log::error('Failed verifying Xendit invoice status for registration', [
                'user_id' => Auth::id(),
                'registration_id' => $registration->id,
                'transaction_id' => $transaction->id,
                'exception' => get_class($e),
                'message' => $e->getMessage(),
            ]);

            return back()->with('error', 'Gagal memeriksa status pembayaran saat ini. Silakan coba beberapa saat lagi.');
        }

        if ($synced->isPaid()) {
            return redirect()->route('pesanan')->with('success', 'Pembayaran berhasil diverifikasi! Pendaftaran lomba Anda telah aktif.');
        }

        if ($synced->status === PaymentTransaction::STATUS_EXPIRED) {
            return back()->with('error', 'Tagihan pembayaran sudah kedaluwarsa. Silakan klik "Bayar Sekarang" untuk membuat tagihan baru.');
        }

        return back()->with('warning', 'Pembayaran masih berstatus PENDING. Silakan selesaikan pembayaran melalui halaman Xendit.');
    }
}
