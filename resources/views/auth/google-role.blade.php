<!DOCTYPE html>
<html lang="id">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Pilih Peran - Winly</title>
    <script src="https://cdn.tailwindcss.com"></script>
    <link href="https://fonts.googleapis.com/css2?family=Plus+Jakarta+Sans:wght@400;500;600;700;800&display=swap" rel="stylesheet">
    <style> body { font-family: 'Plus Jakarta Sans', sans-serif; } </style>
</head>
<body class="bg-slate-50 min-h-screen flex items-center justify-center p-4">

    <div class="max-w-md w-full bg-white rounded-3xl shadow-xl border border-slate-100 overflow-hidden">
        
        <div class="bg-blue-600 p-8 text-center">
            <h1 class="text-3xl font-black text-white tracking-tighter mb-2">WINLY</h1>
            <p class="text-blue-100 text-sm">Daftar dengan akun Google Anda.</p>
        </div>

        <div class="p-8">
            <div class="text-center mb-8">
                <div class="flex items-center justify-center gap-3 mb-4">
                    <img src="{{ $googleData['avatar'] ?? '' }}" 
                         alt="Google Profile" 
                         referrerpolicy="no-referrer"
                         class="w-12 h-12 rounded-full border border-slate-200 object-cover"
                         onerror="this.src='https://ui-avatars.com/api/?name={{ urlencode($googleData['name']) }}&background=2563EB&color=ffffff'">
                    <span class="text-sm text-slate-600 font-medium">Sign up with Google</span>
                </div>
                <h2 class="text-2xl font-bold text-slate-900 mb-2">Pilih Peran Anda</h2>
                <p class="text-slate-500 text-sm">
                    Anda login dengan Google sebagai <strong>{{ $googleData['name'] }}</strong>.
                </p>
            </div>

            <form action="{{ route('google.role.submit') }}" method="POST" class="space-y-5">
                @csrf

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

                <button type="submit" class="w-full bg-blue-600 hover:bg-blue-700 text-white font-bold py-3.5 rounded-xl shadow-lg shadow-blue-200 transition-all active:scale-95 mt-2">
                    Lanjutkan
                </button>
            </form>

            <p class="text-center text-sm text-slate-500 mt-6 font-medium">
                Kembali ke 
                <a href="{{ route('auth') }}" class="text-blue-600 font-bold hover:underline">halaman masuk</a>
            </p>
        </div>
    </div>

</body>
</html>
