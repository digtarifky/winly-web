<?php

use Illuminate\Support\Facades\Route;
use App\Http\Controllers\AuthController;
use App\Http\Controllers\RegistrationController;
use Illuminate\Support\Facades\Auth;
use App\Http\Controllers\OrganizerController;
use App\Http\Controllers\PublicController;
use App\Http\Controllers\ProfileController;
use App\Http\Controllers\AdminController;
use App\Http\Controllers\PaymentCallbackController;
use App\Http\Controllers\XenditWebhookController;
use App\Http\Controllers\MediaController;

// ==========================================
// AREA PUBLIK (Bisa diakses siapa saja)
// ==========================================


Route::get('/', [PublicController::class, 'index'])->name('home');

Route::get('/news', function () {
    return view('news');
})->name('news');

Route::get('/competitions', [PublicController::class, 'competitions'])->name('competitions');
Route::get('/media/{mediaFile}', [MediaController::class, 'show'])->name('media.show');

// ==========================================
// WEBHOOK PEMBAYARAN XENDIT (Server-to-Server, CSRF dikecualikan di bootstrap/app.php)
// ==========================================
Route::post('/webhooks/xendit', [XenditWebhookController::class, 'handle'])->name('webhooks.xendit')->middleware('throttle:60,1');

// ==========================================
// AREA GUEST (Hanya untuk yang BELUM login)
// ==========================================
Route::middleware('guest')->group(function () {
    // Rute Login
    Route::get('/masuk', [AuthController::class, 'showLoginForm'])->name('login');
    Route::post('/masuk', [AuthController::class, 'login'])->name('login.submit')->middleware('throttle:login');

    // Rute Daftar
    Route::get('/daftar', [AuthController::class, 'showRegisterForm'])->name('register');
    Route::post('/daftar', [AuthController::class, 'register'])->name('register.submit');

    // Rute Login dengan Google (dibatasi 5x per menit)
    Route::get('/auth/google', [AuthController::class, 'redirectToGoogle'])->name('google.login')->middleware('throttle:login');
    Route::get('/auth/google/callback', [AuthController::class, 'handleGoogleCallback'])->name('google.callback')->middleware('throttle:login');

    // Rute pemilihan role setelah signup Google (user baru)
    Route::get('/auth/google/role', function () {
        $googleData = session('google_user_data');
        if (!$googleData) {
            return redirect()->route('login');
        }
        return view('auth.google-role', compact('googleData'));
    })->name('google.role.select');

    Route::post('/auth/google/role', [AuthController::class, 'googleSelectRole'])->name('google.role.submit')->middleware('throttle:login');

    // Alias route lama agar tetap kompatibel
    Route::redirect('/auth', '/masuk')->name('auth');
    Route::redirect('/login', '/masuk')->name('login');
    Route::redirect('/register', '/daftar')->name('register');
});


// ==========================================
// AREA AUTH (Harus Login - Peserta)
// ==========================================
Route::middleware('auth')->group(function () {
    Route::post('/logout', [AuthController::class, 'logout'])->name('logout');

    // Dashboard Peserta
    Route::get('/home', function () {
        $hariIni = \Carbon\Carbon::now()->startOfDay();
        $batasH7 = $hariIni->copy()->addDays(7)->endOfDay();

        // 1. Saring Lomba (hanya lomba dengan penyelenggara aktif)
        $queryLombaBuka = \App\Models\Competition::with('fields')
            ->withCount('registrations')
            ->visibleToParticipants()
            ->where(function($query) use ($hariIni) {
                $query->whereNull('tgl_tutup_pendaftaran')
                      ->orWhere('tgl_tutup_pendaftaran', '>=', $hariIni);
            })
            ->latest()
            ->get();

        $semuaLombaAman = $queryLombaBuka->filter(function ($lomba) {
            $kuota = $lomba->kuota_peserta ?? 100;
            return $lomba->registrations_count < $kuota;
        });

        $upcomingDeadlines = $semuaLombaAman->filter(function ($lomba) use ($hariIni, $batasH7) {
            if (!$lomba->tgl_tutup_pendaftaran) return false;
            $tglTutup = \Carbon\Carbon::parse($lomba->tgl_tutup_pendaftaran)->endOfDay();
            return $tglTutup->between($hariIni, $batasH7);
        })->sortBy('tgl_tutup_pendaftaran')->take(3);

        $latestCompetitions = $semuaLombaAman->take(3);

        // KODE TAMBAHAN KHUSUS SETELAH LOGIN (Mengambil data pendaftaran user)
        $registrations = \App\Models\Registration::where('user_id', Auth::id())
            ->with('field.competition')
            ->latest()
            ->get();

        // Kirim semua variabel ke view
        return view('home', compact('latestCompetitions', 'upcomingDeadlines', 'registrations'));
        
    })->name('dashboard')->middleware('role.peserta');

        // Profil (Peserta dan Penyelenggara — admin tidak memakai halaman ini)
    Route::middleware('role:peserta,penyelenggara')->group(function () {
    Route::get('/profile', [ProfileController::class, 'index'])->name('profile.index');
    Route::put('/profile', [ProfileController::class, 'update'])->name('profile.update');
    Route::delete('/profile', [ProfileController::class, 'destroy'])->name('profile.destroy');
    });
    Route::get('/pesanan', [ProfileController::class, 'pesanan'])->name('pesanan')->middleware('role.peserta');
    Route::post('/lomba/{id}/bookmark', [ProfileController::class, 'toggleBookmark'])->name('bookmark.toggle')->middleware('role.peserta');

    // Pendaftaran & Pembayaran Xendit (Peserta)
    Route::post('/registrations/store', [RegistrationController::class, 'store'])->name('registrations.store')->middleware('role.peserta');
    Route::get('/peserta/pembayaran/{id}', [RegistrationController::class, 'payment'])->name('peserta.payment')->middleware('role.peserta');
    Route::post('/peserta/pembayaran/{id}/bayar', [RegistrationController::class, 'pay'])->name('peserta.payment.pay')->middleware(['role.peserta', 'throttle:10,1']);
    Route::post('/peserta/pembayaran/{id}/cek-status', [RegistrationController::class, 'checkStatus'])->name('peserta.payment.check')->middleware(['role.peserta', 'throttle:10,1']);

    // Callback Redirect Setelah Pembayaran Xendit (Peserta & Penyelenggara)
    Route::get('/payment/callback/{transaction}', [PaymentCallbackController::class, 'success'])->name('payment.callback')->middleware('throttle:10,1');
    Route::get('/payment/failed/{transaction}', [PaymentCallbackController::class, 'failed'])->name('payment.failed')->middleware('throttle:10,1');

});


// ==========================================
// AREA PENYELENGGARA (Panitia)
// ==========================================
// Semua di dalam sini otomatis diawali url /penyelenggara/ dan nama rute penyelenggara.
Route::prefix('penyelenggara')->name('penyelenggara.')->middleware(['auth', 'role.penyelenggara'])->group(function () {
    
    Route::get('/dashboard', [OrganizerController::class, 'index'])->name('dashboard');
    Route::get('/manajemen', [OrganizerController::class, 'manajemen'])->name('manajemen');
    Route::get('/statistik', [OrganizerController::class, 'statistik'])->name('statistik');
    
    // Manajemen Lomba
    Route::get('/buat-lomba', [OrganizerController::class, 'create'])->name('create');
    Route::post('/buat-lomba', [OrganizerController::class, 'store'])->name('store');
    Route::get('/edit-lomba/{id}', [OrganizerController::class, 'edit'])->name('edit');
    Route::put('/update-lomba/{id}', [OrganizerController::class, 'update'])->name('update');
    Route::delete('/hapus-lomba/{id}', [OrganizerController::class, 'destroy'])->name('destroy');
    
    // Route untuk Toggle Buka/Tutup Pendaftaran Manual
    Route::patch('/lomba/{id}/toggle-status', [OrganizerController::class, 'toggleStatus'])->name('toggle-status');

    // Pembayaran Publikasi Lomba via Xendit (Penyelenggara)
    Route::get('/pembayaran-lomba/{id}', [OrganizerController::class, 'payment'])->name('payment');
    Route::post('/pembayaran-lomba/{id}/bayar', [OrganizerController::class, 'pay'])->name('payment.pay')->middleware('throttle:10,1');
    Route::post('/pembayaran-lomba/{id}/cek-status', [OrganizerController::class, 'checkStatus'])->name('payment.check')->middleware('throttle:10,1');
    
    // Export Excel
    Route::get('/export-peserta', [OrganizerController::class, 'exportExcel'])->name('export.excel');

    // VERIFIKASI BUKTI PENDAFTARAN 
    Route::post('/pendaftaran/{id}/verifikasi', [OrganizerController::class, 'verify'])->name('pendaftaran.verify');
});

Route::prefix('admin')->name('admin.')->middleware(['auth', 'role.admin'])->group(function () {
    
    // Dashboard Admin
    Route::get('/dashboard', [AdminController::class, 'index'])->name('dashboard');
    Route::post('/verifikasi/{id}/proses', [AdminController::class, 'prosesVerifikasi'])->name('verifikasi.proses');

});