<!DOCTYPE html>
<html lang="id">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>500 — Terjadi Kesalahan pada Server | Winly</title>
    <script src="https://cdn.tailwindcss.com"></script>
    <link href="https://fonts.googleapis.com/css2?family=Plus+Jakarta+Sans:wght@400;500;600;700;800&display=swap" rel="stylesheet">
    <style>
        body { font-family: 'Plus Jakarta Sans', sans-serif; }
    </style>
</head>
<body class="bg-slate-50 text-slate-800 min-h-screen flex flex-col items-center justify-center px-4 py-12 antialiased">
    <main class="w-full max-w-lg bg-white border border-slate-200/80 rounded-3xl shadow-sm p-8 sm:p-10 text-center">
        <div class="inline-flex items-center gap-2 mb-8">
            <span class="w-9 h-9 rounded-xl bg-[#2563EB] text-white inline-flex items-center justify-center shadow-sm">
                <svg xmlns="http://www.w3.org/2000/svg" class="w-5 h-5" viewBox="0 0 24 24" fill="currentColor" aria-hidden="true">
                    <path d="M19 5h-2V3a1 1 0 00-1-1H8a1 1 0 00-1 1v2H5C3.346 5 2 6.346 2 8v1c0 2.456 1.705 4.512 4.021 4.928C6.671 15.659 8.24 17 10 17v2H8a1 1 0 000 2h8a1 1 0 000-2h-2v-2c1.76 0 3.329-1.341 3.979-3.072C20.295 13.512 22 11.456 22 9V8c0-1.654-1.346-3-3-3z"/>
                </svg>
            </span>
            <span class="text-xl font-extrabold tracking-tight text-slate-900">WINLY</span>
        </div>

        <div class="w-14 h-14 mx-auto mb-5 rounded-2xl bg-blue-50 border border-blue-100 text-[#2563EB] flex items-center justify-center">
            <svg xmlns="http://www.w3.org/2000/svg" class="w-7 h-7" fill="none" viewBox="0 0 24 24" stroke="currentColor" stroke-width="2" aria-hidden="true">
                <path stroke-linecap="round" stroke-linejoin="round" d="M12 9v2m0 4h.01M10.29 3.86l-7.5 13A2 2 0 004.5 20h15a2 2 0 001.71-3.14l-7.5-13a2 2 0 00-3.42 0z" />
            </svg>
        </div>

        <p class="text-xs font-bold uppercase tracking-widest text-[#2563EB] mb-2">Error 500</p>
        <h1 class="text-2xl sm:text-3xl font-extrabold text-slate-900 tracking-tight mb-3">
            Terjadi Kesalahan pada Server
        </h1>
        <p class="text-sm sm:text-base text-slate-500 leading-relaxed mb-8">
            Sistem sedang mengalami kendala teknis sementara. Tim kami telah menerima pemberitahuan dan sedang menanganinya.
        </p>

        <div class="flex flex-col sm:flex-row items-center justify-center gap-3">
            <a href="/" class="w-full sm:w-auto inline-flex items-center justify-center gap-2 px-6 py-3 bg-[#2563EB] hover:bg-blue-700 text-white text-sm font-semibold rounded-full transition-colors shadow-sm">
                <svg xmlns="http://www.w3.org/2000/svg" class="w-4 h-4" fill="none" viewBox="0 0 24 24" stroke="currentColor" stroke-width="2" aria-hidden="true">
                    <path stroke-linecap="round" stroke-linejoin="round" d="M10 19l-7-7m0 0l7-7m-7 7h18" />
                </svg>
                Kembali ke Beranda
            </a>
        </div>
    </main>

    <p class="mt-6 text-xs text-slate-400">
        &copy; {{ date('Y') }} Winly. Semua hak dilindungi.
    </p>
</body>
</html>
