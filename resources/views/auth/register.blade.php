<!DOCTYPE html>
<html lang="id">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Daftar - Winly</title>
    <script src="https://cdn.tailwindcss.com"></script>
    <link href="https://fonts.googleapis.com/css2?family=Plus+Jakarta+Sans:wght@400;500;600;700;800&display=swap" rel="stylesheet">
    <style> body { font-family: 'Plus Jakarta Sans', sans-serif; } </style>
</head>
<body class="min-h-screen flex items-center justify-center p-4 bg-gradient-to-br from-blue-50 via-indigo-50/30 to-white">

    <!-- Navigasi Atas Kiri -->
    <div class="absolute top-6 left-6">
        <a href="{{ route('login') }}" class="flex items-center gap-2 px-4 py-2 rounded-xl bg-white border border-slate-200 text-slate-600 hover:bg-slate-50 hover:text-slate-900 hover:border-blue-300 transition-all shadow-sm text-sm font-semibold group">
            <svg xmlns="http://www.w3.org/2000/svg" class="w-4 h-4 text-slate-400 group-hover:-translate-x-0.5 transition-transform" fill="none" viewBox="0 0 24 24" stroke="currentColor" stroke-width="2.2">
                <path stroke-linecap="round" stroke-linejoin="round" d="M10 19l-7-7m0 0l7-7m-7 7h18" />
            </svg>
            <span>Kembali ke Masuk</span>
        </a>
    </div>

    <div class="w-full max-w-md bg-white rounded-3xl p-8 sm:p-12 shadow-xl shadow-blue-200/60 border border-slate-100">
        
        <!-- Header -->
        <div class="text-center mb-8">
            <div class="w-14 h-14 rounded-2xl bg-blue-50 border border-blue-100 flex items-center justify-center text-blue-600 mb-6 shadow-sm mx-auto">
                <svg xmlns="http://www.w3.org/2000/svg" class="w-7 h-7" viewBox="0 0 24 24" fill="currentColor">
                    <path d="M19 5h-2V3a1 1 0 00-1-1H8a1 1 0 00-1 1v2H5C3.346 5 2 6.346 2 8v1c0 2.456 1.705 4.512 4.021 4.928C6.671 15.659 8.24 17 10 17v2H8a1 1 0 000 2h8a1 1 0 000-2h-2v-2c1.76 0 3.329-1.341 3.979-3.072C20.295 13.512 22 11.456 22 9V8c0-1.654-1.346-3-3-3zM4 9V7h3v5.856C5.268 12.185 4 10.74 4 9zm10 6c-1.654 0-3-1.346-3-3V3h6v9c0 1.654-1.346 3-3 3zm6-6c0 1.74-1.268 3.185-3 3.856V7h3v2z" />
                </svg>
            </div>
            <h1 class="text-2xl sm:text-3xl font-extrabold text-slate-900 tracking-tight">Daftar Akun</h1>
            <p class="text-slate-500 text-sm mt-2 leading-relaxed">Bergabung dengan Winly sebagai peserta atau penyelenggara</p>
        </div>

        @if ($errors->any())
            <div class="mb-6 bg-red-50 border border-red-200/80 text-red-700 px-4 py-3.5 rounded-2xl text-sm flex items-start gap-3">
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

        <!-- Register Form -->
        <form method="POST" action="{{ route('register.submit') }}" class="space-y-5">
            @csrf

            <!-- Role Selection -->
            <div>
                <label class="block text-xs font-bold text-slate-700 mb-2 uppercase tracking-wider">Mendaftar Sebagai *</label>
                <div class="grid grid-cols-2 gap-3">
                    <label class="cursor-pointer">
                        <input type="radio" name="role" value="peserta" class="peer sr-only" checked>
                        <div class="text-center px-4 py-3 border border-slate-200 rounded-xl text-sm font-bold text-slate-500 peer-checked:bg-blue-50 peer-checked:border-blue-500 peer-checked:text-blue-600 transition-all">
                            🎓 Peserta
                        </div>
                    </label>
                    <label class="cursor-pointer">
                        <input type="radio" name="role" value="penyelenggara" class="peer sr-only">
                        <div class="text-center px-4 py-3 border border-slate-200 rounded-xl text-sm font-bold text-slate-500 peer-checked:bg-blue-50 peer-checked:border-blue-500 peer-checked:text-blue-600 transition-all">
                            🏢 Penyelenggara
                        </div>
                    </label>
                </div>
            </div>

            <!-- Username -->
            <div>
                <label for="username" class="block text-xs font-bold text-slate-700 mb-1 uppercase tracking-wider">Username *</label>
                <input type="text" name="username" id="username" value="{{ old('username') }}" required
                    class="w-full text-sm border border-slate-200 rounded-xl p-3 focus:ring-2 focus:ring-blue-500 focus:border-blue-500 outline-none transition-all"
                    placeholder="hafizhakmal">
            </div>

            <!-- Nama Lengkap -->
            <div>
                <label for="name" class="block text-xs font-bold text-slate-700 mb-1 uppercase tracking-wider">Nama Lengkap *</label>
                <input type="text" name="name" id="name" value="{{ old('name') }}" required
                    class="w-full text-sm border border-slate-200 rounded-xl p-3 focus:ring-2 focus:ring-blue-500 focus:border-blue-500 outline-none transition-all"
                    placeholder="Contoh: Hafizhakmal Rabbani">
            </div>

            <!-- Email -->
            <div>
                <label for="email" class="block text-xs font-bold text-slate-700 mb-1 uppercase tracking-wider">Email *</label>
                <input type="email" name="email" id="email" value="{{ old('email') }}" required
                    class="w-full text-sm border border-slate-200 rounded-xl p-3 focus:ring-2 focus:ring-blue-500 focus:border-blue-500 outline-none transition-all"
                    placeholder="nama@email.com">
            </div>

            <!-- Password -->
            <div>
                <label for="password" class="block text-xs font-bold text-slate-700 mb-1 uppercase tracking-wider">Password *</label>
                <input type="password" name="password" id="password" required
                    class="w-full text-sm border border-slate-200 rounded-xl p-3 focus:ring-2 focus:ring-blue-500 focus:border-blue-500 outline-none transition-all"
                    placeholder="Minimal 8 karakter">
                <p class="text-xs text-slate-400 mt-1">Mengandung huruf besar, huruf kecil, angka, dan simbol</p>
            </div>

            <!-- Konfirmasi Password -->
            <div>
                <label for="password_confirmation" class="block text-xs font-bold text-slate-700 mb-1 uppercase tracking-wider">Konfirmasi Password *</label>
                <input type="password" name="password_confirmation" id="password_confirmation" required
                    class="w-full text-sm border border-slate-200 rounded-xl p-3 focus:ring-2 focus:ring-blue-500 focus:border-blue-500 outline-none transition-all">
            </div>

            <button type="submit" class="w-full py-3.5 bg-blue-600 hover:bg-blue-700 text-white font-bold rounded-xl transition-all shadow-lg shadow-blue-200 active:scale-95 mt-2">
                Daftar Sekarang
            </button>
        </form>

        <!-- Pemisah -->
        <div class="relative my-8">
            <div class="absolute inset-0 flex items-center">
                <span class="w-full border-t border-slate-200"></span>
            </div>
            <div class="relative flex justify-center text-xs uppercase">
                <span class="px-4 bg-white text-slate-500 font-semibold">atau daftar dengan</span>
            </div>
        </div>

        <!-- Tombol Google -->
        <a href="{{ route('google.login') }}" class="w-full flex items-center justify-center gap-3 px-4 py-3.5 border border-slate-200 rounded-xl text-slate-700 font-medium text-sm hover:bg-slate-50 hover:text-blue-600 hover:border-blue-300 transition-all shadow-sm">
            <svg width="20" height="20" viewBox="0 0 24 24">
                <path fill="#4285F4" d="M22.56 12.25c0-.78-.07-1.53-.2-2.25H12v4.26h5.92c-.26 1.37-1.04 2.53-2.21 3.31v2.77h3.57c2.08-1.92 3.28-4.74 3.28-8.09z"/>
                <path fill="#34A853" d="M12 23c2.97 0 5.46-.98 7.28-2.66l-3.57-2.77c-.98.66-2.23 1.06-3.71 1.06-2.86 0-5.29-1.93-6.16-4.53H2.18v2.84C3.99 20.53 7.7 23 12 23z"/>
                <path fill="#FBBC05" d="M5.84 14.09c-.22-.66-.35-1.36-.35-2.09s0-1.43.35-2.09V7.07H2.18C1.43 8.55.66 11.35.66 14.09c0 2.74.77 5.54 2.18 7.5l3.57-2.77c-1.08-.93-1.57-2.36-1.57-4.03z"/>
                <path fill="#EA4335" d="M12 5.38c1.62 0 3.06.56 4.21 1.64l3.15-3.15C17.45 2.09 14.97 1 12 1 7.7 1 3.99 3.47 2.18 7.07l3.57 2.77c.87-2.6 3.3-4.46 6.16-4.46z"/>
            </svg>
            Daftar dengan Google
        </a>

        <!-- Footer -->
        <div class="mt-8 text-center">
            <p class="text-sm text-slate-500">Sudah punya akun?</p>
            <a href="{{ route('login') }}" class="text-sm font-bold text-blue-600 hover:underline">
                Masuk di sini
            </a>
        </div>

    </div>

</body>
</html>
