<?php

namespace App\Support;

use Illuminate\Http\Request;
use Illuminate\Support\Facades\Log;

/**
 * Pencatat log keamanan (security audit trail).
 *
 * Semua catatan ditulis ke channel "security" (lihat config/logging.php).
 * Aturan: JANGAN pernah mencatat kata sandi, token, cookie, isi form, atau
 * query string (callback Google membawa "code" dan "state" di query string).
 */
class SecurityLog
{
    /** Pengguna mencoba mengakses area yang bukan perannya. */
    public static function forbidden(Request $request, string $roleDibutuhkan): void
    {
        $user = $request->user();

        self::write('Akses terlarang (RBAC)', $request, [
            'user_id' => $user?->id,
            'role_user' => $user?->role,
            'role_dibutuhkan' => $roleDibutuhkan,
        ]);
    }

    /** Request ditolak karena melewati batas frekuensi (HTTP 429). */
    public static function throttled(Request $request): void
    {
        self::write('Batas frekuensi request terlampaui', $request, [
            'user_id' => $request->user()?->id,
        ]);
    }

    /** Alur login / pendaftaran Google gagal atau mencurigakan. */
    public static function googleLoginFailed(Request $request, string $alasan): void
    {
        self::write('Login Google gagal', $request, [
            'alasan' => $alasan,
        ]);
    }

    private static function write(string $pesan, Request $request, array $konteks = []): void
    {
        $data = [
            'ip' => $request->ip(),
            'metode' => $request->method(),
            'path' => self::bersihkan('/' . ltrim($request->path(), '/')),
            'route' => $request->route()?->getName(),
            'user_agent' => self::bersihkan((string) $request->userAgent()),
        ] + $konteks;

        try {
            Log::channel('security')->warning($pesan, $data);
        } catch (\Throwable $e) {
            // Gagal menulis log tidak boleh menghentikan request pengguna.
        }
    }

    /** Buang karakter kontrol (cegah log injection) dan batasi panjang. */
    private static function bersihkan(string $teks): string
    {
        return mb_substr(preg_replace('/[\x00-\x1F\x7F]/', ' ', $teks) ?? '', 0, 200);
    }
}