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
        <h1 class="text-3xl font-bold text-slate-900 tracking-tight">Selamat Datang di Winly 👋</h1>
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
            <img src="https://cdnjs.cloudflare.com/ajax/libs/simple-icons/12.0.0/google/f2f2f2.svg" width="24" class="group-hover:rotate-12 transition-transform" alt="Google">
            <span>Masuk / Daftar dengan Google</span>
        </a>
    </div>

</body>
</html>
