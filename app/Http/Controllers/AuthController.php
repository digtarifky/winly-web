<?php

namespace App\Http\Controllers;

use Illuminate\Http\Request;
use App\Models\User;
use App\Models\PesertaProfile;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Facades\Hash;
use Illuminate\Validation\Rules\Password;
use Laravel\Socialite\Facades\Socialite;
use Laravel\Socialite\Two\InvalidStateException;
use App\Support\SecurityLog;

class AuthController extends Controller
{
    // 1. Halaman Login
    public function showLoginForm()
    {
        return view('auth.login');
    }

    // 2. Proses Login
    public function login(Request $request)
    {
        $request->validate([
            'email' => 'required|email',
            'password' => 'required',
        ]);

        $credentials = $request->only('email', 'password');

        if (Auth::attempt($credentials)) {
            $request->session()->regenerate();

            $user = Auth::user();

            if ($user->role === 'admin') {
                return redirect()->route('admin.dashboard');
            } elseif ($user->role === 'penyelenggara') {
                if (!$user->isVerified()) {
                    return redirect()->route('profile.index')->with('warning', 'Lengkapi profil dan unggah dokumen verifikasi sebelum mengelola lomba.');
                }
                return redirect()->route('penyelenggara.dashboard');
            }

            return redirect()->route('dashboard');
        }

        return back()->withErrors([
            'email' => 'Email atau password salah.',
        ])->onlyInput('email');
    }

    // 3. Halaman Register
    public function showRegisterForm()
    {
        return view('auth.register');
    }

    // 4. Proses Register
    public function register(Request $request)
    {
        $request->validate([
            'username' => 'required|string|max:255|unique:users',
            'email' => 'required|string|email|max:255|unique:users',
            'password' => ['required', 'confirmed', Password::defaults()],
            'role' => 'required|in:penyelenggara,peserta',
        ], [
            'password.min' => 'Kata sandi minimal harus 8 karakter.',
            'password.mixed' => 'Kata sandi harus mengandung huruf besar dan huruf kecil.',
            'password.numbers' => 'Kata sandi harus mengandung minimal satu angka.',
            'password.symbols' => 'Kata sandi harus mengandung minimal satu simbol.',
            'password.confirmed' => 'Konfirmasi kata sandi tidak cocok.',
        ]);

        $user = User::create([
            'name' => $request->name,
            'username' => $request->username,
            'email' => $request->email,
            'password' => Hash::make($request->password),
            'role' => $request->role,
        ]);

        if ($request->role === 'peserta') {
            PesertaProfile::create([
                'user_id' => $user->id,
                'nama_lengkap' => $request->name,
            ]);
        }

        Auth::login($user);

        if ($user->role === 'penyelenggara') {
            return redirect()->route('profile.index')->with('success', 'Lengkapi profil dan unggah dokumen verifikasi untuk diaktifkan.');
        }

        return redirect()->route('dashboard')->with('success', 'Pendaftaran berhasil!');
    }

    // 2. Redirect ke Google OAuth
    public function redirectToGoogle()
    {
        return Socialite::driver('google')->redirect();
    }

    // 3. Callback dari Google OAuth
    public function handleGoogleCallback(Request $request)
    {
        try {
            $googleUser = Socialite::driver('google')->user();
        } catch (\Throwable $e) {
            SecurityLog::googleLoginFailed($request, 'verifikasi Google gagal: ' . $e->getMessage());
            return redirect()->route('auth')->withErrors([
                'google' => 'Verifikasi Google gagal. Silakan coba lagi.',
            ]);
        }

        if (($googleUser->user['email_verified'] ?? false) !== true) {
            SecurityLog::googleLoginFailed($request, 'email Google belum terverifikasi');
            return redirect()->route('auth')->withErrors([
                'google' => 'Email Google Anda belum terverifikasi.',
            ]);
        }

        // Cari user berdasarkan google_id (idempotent)
        $user = User::where('google_id', $googleUser->id)->first();

        if (!$user) {
            // Cari berdasarkan email (akun lama manual)
            $user = User::where('email', $googleUser->getEmail())->first();

            if ($user) {
                if ($user->role === 'admin' || ($user->google_id && $user->google_id !== $googleUser->id)) {
                    SecurityLog::googleLoginFailed($request, 'auto-link email ditolak untuk akun admin atau google_id berbeda');
                    return redirect()->route('auth')->withErrors([
                        'google' => 'Akun ini tidak dapat ditautkan secara otomatis dengan Google.',
                    ]);
                }

                $user->update(['google_id' => $googleUser->id]);
            } else {
                // User baru - simpan data untuk pemilihan role
                $request->session()->put('google_user_data', [
                    'google_id' => $googleUser->id,
                    'name' => $googleUser->getName(),
                    'email' => $googleUser->getEmail(),
                    'avatar' => $googleUser->getAvatar(),
                ]);

                return redirect()->route('google.role.select');
            }
        }

        Auth::login($user, $user->role !== 'admin');
        if ($user->role === 'admin') {
            $user->remember_token = null;
            $user->save();
        }
        $request->session()->regenerate();

        if ($user->role === 'admin') {
            return redirect()->route('admin.dashboard');
        } elseif ($user->role === 'penyelenggara') {
            if (!$user->isVerified()) {
                return redirect()->route('profile.index')->with('warning', 'Lengkapi profil dan unggah dokumen verifikasi sebelum mengelola lomba.');
            }
            return redirect()->route('penyelenggara.dashboard');
        }

        return redirect()->route('dashboard');
    }

        // 4. Pemilihan role setelah signup Google (user baru)
    public function googleSelectRole(Request $request)
    {
        $googleData = session('google_user_data');

        if (!$googleData) {
            return redirect()->route('auth');
        }

        if (!in_array($request->input('role'), ['peserta', 'penyelenggara'], true)) {
            SecurityLog::googleLoginFailed($request, 'role tidak valid saat pemilihan role');
        }

        $request->validate([
            'role' => 'required|in:peserta,penyelenggara',
        ]);

        // Idempotent: jangan buat duplikat
        $existingUser = User::where('google_id', $googleData['google_id'])->first();
        if ($existingUser) {
            session()->forget('google_user_data');

            Auth::login($existingUser, $existingUser->role !== 'admin');
            if ($existingUser->role === 'admin') {
                $existingUser->remember_token = null;
                $existingUser->save();
            }
            $request->session()->regenerate();

            if ($existingUser->role === 'admin') {
                return redirect()->route('admin.dashboard')->with('success', 'Selamat datang kembali, Admin!');
            } elseif ($existingUser->role === 'penyelenggara') {
                if (!$existingUser->isVerified()) {
                    return redirect()->route('profile.index')->with('warning', 'Lengkapi profil dan unggah dokumen verifikasi sebelum mengelola lomba.');
                }
                return redirect()->route('penyelenggara.dashboard')->with('success', 'Selamat datang kembali, Penyelenggara!');
            }

            return redirect()->route('dashboard')->with('success', 'Selamat datang kembali, Peserta!');
        }

        try {
            $user = User::create([
                'name' => $googleData['name'],
                'email' => $googleData['email'],
                'google_id' => $googleData['google_id'],
                'password' => null,
            ]);
            $user->role = $request->input('role');
            $user->save();

            if ($request->role === 'peserta') {
                PesertaProfile::create([
                    'user_id' => $user->id,
                    'nama_lengkap' => $googleData['name'],
                ]);
            }
        } catch (\Exception $e) {
            report($e);
            return back()->withErrors(['google' => 'Gagal membuat akun.'])->withInput();
        }

        session()->forget('google_user_data');

        Auth::login($user, $user->role !== 'admin');
        if ($user->role === 'admin') {
            $user->remember_token = null;
            $user->save();
        }
        $request->session()->regenerate();

        if ($user->role === 'penyelenggara') {
            return redirect()->route('profile.index')->with('success', 'Lengkapi profil dan unggah dokumen verifikasi untuk diaktifkan.');
        }

        return redirect()->route('dashboard')->with('success', 'Selamat datang!');
    }

    // 5. Logout
    public function logout(Request $request)
    {
        Auth::logout();
        $request->session()->invalidate();
        $request->session()->regenerateToken();

        return redirect('/')->with('success', 'Anda berhasil keluar.');
    }
}
