<!DOCTYPE html>
<html lang="id">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Masuk / Daftar - Winly</title>
    <script src="https://cdn.tailwindcss.com"></script>
    <link href="https://fonts.googleapis.com/css2?family=Plus+Jakarta+Sans:wght@400;500;600;700;800;900&display=swap" rel="stylesheet">
    <style>
        body {
            font-family: 'Plus Jakarta Sans', sans-serif;
        }

        .bg-winly-canvas {
            background-color: #f8fafc;
            background-image:
                radial-gradient(circle at 85% 20%, rgba(253, 224, 71, 0.28) 0%, transparent 40%),
                radial-gradient(circle at 15% 80%, rgba(59, 130, 246, 0.16) 0%, transparent 45%),
                radial-gradient(circle at 50% 50%a, rgba(99, 102, 241, 0.08) 0%, transparent 60%);
        }

        .hero-pattern {
            background-image: radial-gradient(rgba(255, 255, 255, 0.14) 1px, transparent 1px);
            background-size: 22px 22px;
        }
    </style>
</head>
<body class="bg-winly-canvas min-h-screen flex items-center justify-center p-4 sm:p-6 lg:p-10 antialiased text-slate-800">

    <main class="w-full max-w-5xl bg-white rounded-[2rem] shadow-2xl shadow-slate-900/10 border border-slate-200/80 overflow-hidden grid lg:grid-cols-12">

        <!-- Panel Kiri: Branding & Highlight Winly (Desktop) -->
        <section class="hidden lg:flex lg:col-span-6 relative bg-gradient-to-br from-blue-600 via-blue-700 to-indigo-800 text-white p-10 xl:p-12 flex-col justify-between overflow-hidden">
            <!-- Ornamen Latar -->
            <div class="absolute inset-0 hero-pattern opacity-60 pointer-events-none"></div>
            <div class="absolute -top-24 -right-24 w-72 h-72 bg-amber-300/20 rounded-full blur-3xl pointer-events-none"></div>
            <div class="absolute -bottom-24 -left-20 w-80 h-80 bg-sky-400/25 rounded-full blur-3xl pointer-events-none"></div>

            <!-- Brand Header -->
            <div class="relative z-10 flex items-center justify-between">
                <a href="{{ url('/') }}" class="inline-flex items-center gap-3 group">
                    <div class="w-11 h-11 rounded-2xl bg-white/15 backdrop-blur-md border border-white/25 flex items-center justify-center shadow-lg group-hover:scale-105 transition-transform">
                        <svg xmlns="http://www.w3.org/2000/svg" class="h-6 w-6 text-amber-300" viewBox="0 0 24 24" fill="currentColor">
                            <path d="M19 5h-2V3a1 1 0 00-1-1H8a1 1 0 00-1 1v2H5C3.346 5 2 6.346 2 8v1c0 2.456 1.705 4.512 4.021 4.928C6.671 15.659 8.24 17 10 17v2H8a1 1 0 000 2h8a1 1 0 000-2h-2v-2c1.76 0 3.329-1.341 3.979-3.072C20.295 13.512 22 11.456 22 9V8c0-1.654-1.346-3-3-3zM4 9V7h3v5.856C5.268 12.185 4 10.74 4 9zm10 6c-1.654 0-3-1.346-3-3V3h6v9c0 1.654-1.346 3-3 3zm6-6c0 1.74-1.268 3.185-3 3.856V7h3v2z" />
                        </svg>
                    </div>
                    <span class="text-2xl font-black tracking-tighter text-white">WINLY</span>
                </a>

                <span class="inline-flex items-center gap-1.5 px-3.5 py-1.5 rounded-full bg-white/10 backdrop-blur-md border border-white/20 text-xs font-semibold text-blue-50">
                    <span class="w-2 h-2 rounded-full bg-emerald-400 animate-pulse"></span>
                    Platform Lomba Pelajar
                </span>
            </div>

            <!-- Copy Utama -->
            <div class="relative z-10 my-10">
                <div class="inline-flex items-center gap-2 px-3.5 py-1.5 rounded-full bg-amber-400/15 border border-amber-300/30 text-amber-200 text-xs font-bold mb-5">
                    <span>🏆</span>
                    <span>Raih Prestasi Terbaikmu</span>
                </div>

                <h2 class="text-3xl xl:text-4xl font-extrabold leading-tight tracking-tight text-white">
                    Langkah Awal Menuju Podium Juara Sekolah.
                </h2>

                <p class="mt-4 text-blue-100/90 text-sm xl:text-base leading-relaxed">
                    Temukan berbagai olimpiade dan kompetisi bergengsi di seluruh Indonesia, atau publikasikan ajang lombamu bersama ribuan pelajar berprestasi.
                </p>
            </div>

            <!-- Statistik Singkat -->
            <div class="relative z-10 grid grid-cols-3 gap-3 pt-6 border-t border-white/15">
                <div class="bg-white/10 backdrop-blur-sm border border-white/15 rounded-2xl p-3.5">
                    <p class="text-xl font-extrabold text-white">10K+</p>
                    <p class="text-xs text-blue-100/80 font-medium mt-0.5">Peserta Aktif</p>
                </div>
                <div class="bg-white/10 backdrop-blur-sm border border-white/15 rounded-2xl p-3.5">
                    <p class="text-xl font-extrabold text-white">200+</p>
                    <p class="text-xs text-blue-100/80 font-medium mt-0.5">Kompetisi</p>
                </div>
                <div class="bg-white/10 backdrop-blur-sm border border-white/15 rounded-2xl p-3.5">
                    <p class="text-xl font-extrabold text-white">50+</p>
                    <p class="text-xs text-blue-100/80 font-medium mt-0.5">Sekolah Mitra</p>
                </div>
            </div>
        </section>

        <!-- Panel Kanan: Area Masuk / Daftar -->
        <section class="lg:col-span-6 p-6 sm:p-10 xl:p-12 flex flex-col justify-between bg-white">

            <!-- Navigasi Atas (Logo Mobile + Tombol Kembali) -->
            <div class="flex items-center justify-between gap-4">
                <a href="{{ url('/') }}" class="inline-flex lg:hidden items-center gap-2.5">
                    <div class="w-9 h-9 rounded-xl bg-blue-600 flex items-center justify-center text-white shadow-md shadow-blue-600/20">
                        <svg xmlns="http://www.w3.org/2000/svg" class="h-5 w-5" viewBox="0 0 24 24" fill="currentColor">
                            <path d="M19 5h-2V3a1 1 0 00-1-1H8a1 1 0 00-1 1v2H5C3.346 5 2 6.346 2 8v1c0 2.456 1.705 4.512 4.021 4.928C6.671 15.659 8.24 17 10 17v2H8a1 1 0 000 2h8a1 1 0 000-2h-2v-2c1.76 0 3.329-1.341 3.979-3.072C20.295 13.512 22 11.456 22 9V8c0-1.654-1.346-3-3-3zM4 9V7h3v5.856C5.268 12.185 4 10.74 4 9zm10 6c-1.654 0-3-1.346-3-3V3h6v9c0 1.654-1.346 3-3 3zm6-6c0 1.74-1.268 3.185-3 3.856V7h3v2z" />
                        </svg>
                    </div>
                    <span class="text-xl font-black text-blue-700 tracking-tighter">WINLY</span>
                </a>

                <div class="hidden lg:block"></div>

                <a href="{{ url('/') }}" class="inline-flex items-center gap-2 px-4 py-2 rounded-full bg-slate-100/80 hover:bg-slate-200/70 text-slate-600 hover:text-slate-900 text-xs sm:text-sm font-semibold transition-all group">
                    <svg xmlns="http://www.w3.org/2000/svg" class="w-4 h-4 text-slate-500 group-hover:-translate-x-0.5 transition-transform" fill="none" viewBox="0 0 24 24" stroke="currentColor" stroke-width="2.2">
                        <path stroke-linecap="round" stroke-linejoin="round" d="M10 19l-7-7m0 0l7-7m-7 7h18" />
                    </svg>
                    <span>Kembali ke Beranda</span>
                </a>
            </div>

            <!-- Konten Utama Login -->
            <div class="my-10 lg:my-8">
                <div class="w-14 h-14 rounded-2xl bg-blue-50 border border-blue-100 flex items-center justify-center text-blue-600 mb-6 shadow-sm">
                    <svg xmlns="http://www.w3.org/2000/svg" class="w-7 h-7" fill="none" viewBox="0 0 24 24" stroke="currentColor" stroke-width="2">
                        <path stroke-linecap="round" stroke-linejoin="round" d="M15 7a2 2 0 012 2m4 0a6 6 0 01-7.743 5.743L11 17H9v2H7v2H4a1 1 0 01-1-1v-2.586a1 1 0 01.293-.707l5.964-5.964A6 6 0 1121 9z" />
                    </svg>
                </div>

                <h1 class="text-2xl sm:text-3xl font-extrabold text-slate-900 tracking-tight">
                    Selamat Datang di Winly
                </h1>
                <p class="text-slate-500 text-sm sm:text-[15px] mt-2 leading-relaxed">
                    Masuk atau daftar secara instan menggunakan akun Google Anda tanpa perlu kata sandi tambahan.
                </p>

                @if ($errors->any())
                    <div class="mt-6 bg-red-50 border border-red-200/80 text-red-700 px-4 py-3.5 rounded-2xl text-sm flex items-start gap-3">
                        <svg xmlns="http://www.w3.org/2000/svg" class="w-5 h-5 text-red-500 shrink-0 mt-0.5" fill="none" viewBox="0 0 24 24" stroke="currentColor" stroke-width="2">
                            <path stroke-linecap="round" stroke-linejoin="round" d="M12 9v2m0 4h.01m-6.938 4h13.856c1.54 0 2.502-1.667 1.732-3L13.732 4c-.77-1.333-2.694-1.333-3.464 0L3.34 16c-.77 1.333.192 3 1.732 3z" />
                        </svg>
                        <ul class="space-y-1 font-medium">
                            @foreach ($errors->all() as $error)
                                <li>{{ $error }}</li>
                            @endforeach
                        </ul>
                    </div>
                @endif

                <!-- Tombol Utama Google OAuth -->
                <div class="mt-8">
                    <a href="{{ route('google.login') }}" class="w-full flex items-center justify-between px-5 sm:px-6 py-4 rounded-2xl bg-white border-2 border-slate-200 hover:border-blue-600 hover:bg-blue-50/40 text-slate-800 hover:text-blue-700 font-bold text-sm sm:text-base shadow-sm hover:shadow-lg hover:shadow-blue-600/10 transition-all duration-200 active:scale-[0.99] focus:outline-none focus:ring-4 focus:ring-blue-500/15 group">
                        <span class="flex items-center gap-3.5">
                            <span class="w-9 h-9 rounded-xl bg-slate-50 group-hover:bg-white border border-slate-200/70 flex items-center justify-center shrink-0 transition-colors">
                                <svg width="20" height="20" viewBox="0 0 24 24">
                                    <path fill="#4285F4" d="M22.56 12.25c0-.78-.07-1.53-.2-2.25H12v4.26h5.92c-.26 1.37-1.04 2.53-2.21 3.31v2.77h3.57c2.08-1.92 3.28-4.74 3.28-8.09z"/>
                                    <path fill="#34A853" d="M12 23c2.97 0 5.46-.98 7.28-2.66l-3.57-2.77c-.98.66-2.23 1.06-3.71 1.06-2.86 0-5.29-1.93-6.16-4.53H2.18v2.84C3.99 20.53 7.7 23 12 23z"/>
                                    <path fill="#FBBC05" d="M5.84 14.09c-.22-.66-.35-1.36-.35-2.09s0-1.43.35-2.09V7.07H2.18C1.43 8.55.66 11.35.66 14.09c0 2.74.77 5.54 2.18 7.5l3.57-2.77c-1.08-.93-1.57-2.36-1.57-4.03z"/>
                                    <path fill="#EA4335" d="M12 5.38c1.62 0 3.06.56 4.21 1.64l3.15-3.15C17.45 2.09 14.97 1 12 1 7.7 1 3.99 3.47 2.18 7.07l3.57 2.77c.87-2.6 3.3-4.46 6.16-4.46z"/>
                                </svg>
                            </span>
                            <span>Masuk / Daftar dengan Google</span>
                        </span>

                        <svg xmlns="http://www.w3.org/2000/svg" class="w-5 h-5 text-slate-400 group-hover:text-blue-600 group-hover:translate-x-1 transition-all shrink-0" fill="none" viewBox="0 0 24 24" stroke="currentColor" stroke-width="2.2">
                            <path stroke-linecap="round" stroke-linejoin="round" d="M13 7l5 5m0 0l-5 5m5-5H6" />
                        </svg>
                    </a>
                </div>
            </div>

            <!-- Footer Keamanan -->
            <div class="pt-5 border-t border-slate-100 flex items-center gap-2.5 text-xs text-slate-400">
                <svg xmlns="http://www.w3.org/2000/svg" class="w-4 h-4 text-emerald-500 shrink-0" fill="none" viewBox="0 0 24 24" stroke="currentColor" stroke-width="2">
                    <path stroke-linecap="round" stroke-linejoin="round" d="M9 12l2 2 4-4m5.618-4.016A11.955 11.955 0 0112 2.944a11.955 11.955 0 01-8.618 3.04A12.02 12.02 0 003 9c0 5.591 3.824 10.29 9 11.622 5.176-1.332 9-6.03 9-11.622 0-1.042-.133-2.052-.382-3.016z" />
                </svg>
                <span>Autentikasi aman dengan Google OAuth. Pengguna baru dapat memilih peran setelah masuk.</span>
            </div>

        </section>

    </main>

</body>
</html>
