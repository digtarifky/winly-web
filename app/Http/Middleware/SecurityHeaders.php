<?php

namespace App\Http\Middleware;

use Closure;
use Illuminate\Http\Request;

/**
 * Menambahkan security headers dasar ke setiap response web.
 *
 * Dipasang lewat middleware (bukan .htaccess) agar tetap bekerja di Apache/Laragon
 * maupun di Vercel, yang tidak membaca .htaccess.
 *
 * Content-Security-Policy sengaja BELUM dipasang: halaman masih memuat Tailwind CDN,
 * Alpine, SweetAlert, Chart.js, Google Fonts, dan gambar QR dari domain luar.
 */
class SecurityHeaders
{
    public function handle(Request $request, Closure $next)
    {
        $response = $next($request);

        $headers = [
            // SAMEORIGIN (bukan DENY) karena modal dokumen admin menampilkan PDF di <iframe>.
            'X-Frame-Options' => 'SAMEORIGIN',
            'X-Content-Type-Options' => 'nosniff',
            'Referrer-Policy' => 'strict-origin-when-cross-origin',
            'Permissions-Policy' => 'camera=(), microphone=(), geolocation=(), payment=()',
        ];

        // HSTS hanya dikirim lewat HTTPS agar tidak mengganggu http://localhost di Laragon.
        if ($request->isSecure()) {
            $headers['Strict-Transport-Security'] = 'max-age=15552000';
        }

        foreach ($headers as $nama => $nilai) {
            $response->headers->set($nama, $nilai);
        }

        return $response;
    }
}