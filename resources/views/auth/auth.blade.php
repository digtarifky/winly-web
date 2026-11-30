<!DOCTYPE html>
<html lang="id">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Masuk / Daftar - Winly</title>
    <script src="https://cdn.tailwindcss.com"></script>
    <link href="https://fonts.googleapis.com/css2?family=Plus+Jakarta+Sans:wght@400;500;600;700;800&display=swap" rel="stylesheet">
    <style> body { font-family: 'Plus Jakarta Sans', sans-serif; } </style>
</head>
<body class="min-h-screen flex flex-col items-center justify-center p-6 bg-gradient-to-br from-blue-50 via-indigo-50/30 to-white relative">

    <a href="{{ url('/') }}" class="absolute top-6 right-6 md:top-8 md:right-8 flex items-center gap-2 px-10 py-3 bg-white border border-slate-200 rounded-2xl text-slate-700 hover:text-slate-900 hover:bg-red-100 transition-all shadow-md group">
        <span class="text-base font-bold">Keluar</span>
    </a>

    <div class="text-center mb-8">
        <h1 class="text-3xl font-bold text-slate-900 tracking-tight">Selamat Datang di Winly</h1>
        <p class="text-slate-500 text-sm mt-2">Masuk atau daftar menggunakan akun Google Anda</p>
    </div>

    @if ($errors->any())
        <div class="mb-6 bg-red-50 border border-red-200 text-red-600 px-4 py-3 rounded-xl text-sm font-bold w-full max-w-md">
            <ul class="list-disc ml-5 font-normal">
                @foreach ($errors->all() as $error)
                    <li>{{ $error }}</li>
                @endforeach
            </ul>
        </div>
    @endif

    <div class="w-full max-w-md bg-white rounded-3xl p-8 shadow-xl border border-slate-100 text-center">
        <a href="{{ route('google.login') }}" class="w-full flex items-center justify-center gap-3 px-6 py-4 border border-slate-200 rounded-xl bg-white text-slate-700 font-semibold text-base hover:bg-slate-50 hover:text-blue-600 hover:border-blue-300 transition-all shadow-sm active:scale-95 group">
            <svg width="24" height="24" viewBox="0 0 24 24" class="group-hover:rotate-12 transition-transform">
                <path fill="#4285F4" d="M22.56 12.25c0-.78-.07-1.53-.2-2.25H12v4.26h5.92c-.26 1.37-1.04 2.53-2.21 3.31v2.77h3.57c2.08-1.92 3.28-4.74 3.28-8.09z"/>
                <path fill="#34A853" d="M12 23c2.97 0 5.46-.98 7.28-2.66l-3.57-2.77c-.98.66-2.23 1.06-3.71 1.06-2.86 0-5.29-1.93-6.16-4.53H2.18v2.84C3.99 20.53 7.7 23 12 23z"/>
                <path fill="#FBBC05" d="M5.84 14.09c-.22-.66-.35-1.36-.35-2.09s0-1.43.35-2.09V7.07H2.18C1.43 8.55.66 11.35.66 14.09c0 2.74.77 5.54 2.18 7.5l3.57-2.77c-1.08-.93-1.57-2.36-1.57-4.03z"/>
                <path fill="#EA4335" d="M12 5.38c1.62 0 3.06.56 4.21 1.64l3.15-3.15C17.45 2.09 14.97 1 12 1 7.7 1 3.99 3.47 2.18 7.07l3.57 2.77c.87-2.6 3.3-4.46 6.16-4.46z"/>
            </svg>
            <span>Masuk / Daftar dengan Google</span>
        </a>
    </div>

</body>
</html>
