<!DOCTYPE html>
<html lang="id">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Pembayaran Publikasi - Winly</title>
    <script src="https://cdn.tailwindcss.com"></script>
    <link href="https://fonts.googleapis.com/css2?family=Plus+Jakarta+Sans:wght@400;600;700;800&display=swap" rel="stylesheet">
    <style>body { font-family: 'Plus Jakarta Sans', sans-serif; }</style>
</head>
<body class="bg-slate-50 min-h-screen flex items-center justify-center p-4">

    <div class="bg-white rounded-3xl p-8 max-w-md w-full shadow-xl border border-slate-100 text-center relative overflow-hidden">
        <div class="absolute top-0 left-0 w-full h-2 bg-gradient-to-r from-blue-600 to-indigo-600"></div>

        <h1 class="text-2xl font-extrabold text-slate-900 mb-2">Pembayaran Publikasi Lomba</h1>
        <p class="text-sm text-slate-500 mb-6">
            Untuk menerbitkan lomba <span class="font-bold text-slate-800">{{ $lomba->judul_lomba }}</span> tingkat
            <span class="font-bold text-slate-800 capitalize">{{ $lomba->tingkat_lomba }}</span>, selesaikan pembayaran melalui Xendit.
        </p>

        @if (session('success'))
            <div class="mb-5 bg-emerald-50 border border-emerald-200 text-emerald-700 px-4 py-3 rounded-xl text-sm font-semibold text-left">
                {{ session('success') }}
            </div>
        @endif

        @if (session('warning'))
            <div class="mb-5 bg-amber-50 border border-amber-200 text-amber-800 px-4 py-3 rounded-xl text-sm font-semibold text-left">
                {{ session('warning') }}
            </div>
        @endif

        @if (session('error'))
            <div class="mb-5 bg-red-50 border border-red-200 text-red-700 px-4 py-3 rounded-xl text-sm font-semibold text-left">
                {{ session('error') }}
            </div>
        @endif

        <div class="bg-blue-50 border border-blue-100 rounded-2xl p-5 mb-6">
            <span class="block text-xs font-bold text-blue-600 uppercase tracking-widest mb-1">Total Tagihan</span>
            <span class="text-3xl font-black text-blue-700">Rp {{ number_format($harga, 0, ',', '.') }}</span>

            @if ($lomba->status === 'aktif')
                <div class="mt-3">
                    <span class="inline-flex items-center px-3 py-1 rounded-full text-xs font-bold bg-emerald-100 text-emerald-700">
                        Lomba Sudah Aktif
                    </span>
                </div>
            @elseif (isset($latestTransaction) && $latestTransaction)
                @php
                    $badgeClass = match ($latestTransaction->status) {
                        'PAID' => 'bg-emerald-100 text-emerald-700',
                        'EXPIRED', 'FAILED' => 'bg-red-100 text-red-700',
                        default => 'bg-amber-100 text-amber-800',
                    };
                @endphp
                <div class="mt-3">
                    <span class="inline-flex items-center px-3 py-1 rounded-full text-xs font-bold {{ $badgeClass }}">
                        Status Invoice: {{ $latestTransaction->status }}
                    </span>
                </div>
            @endif
        </div>

        <div class="bg-slate-50 border border-slate-200/80 rounded-2xl p-4 mb-6 text-left text-xs text-slate-600 space-y-1.5">
            <p class="font-bold text-slate-800">Pembayaran Terverifikasi Xendit</p>
            <p>Anda akan diarahkan ke halaman resmi Xendit Invoice untuk membayar via QRIS, Virtual Account, atau E-Wallet.</p>
            <p class="text-slate-400">Lomba otomatis berubah menjadi AKTIF setelah pembayaran diverifikasi oleh sistem.</p>
        </div>

        <div class="space-y-3">
            @if ($lomba->status !== 'aktif')
                <form action="{{ route('penyelenggara.payment.pay', $lomba->id) }}" method="POST">
                    @csrf
                    <button type="submit" class="w-full bg-blue-600 hover:bg-blue-700 text-white font-bold py-3.5 rounded-full shadow-lg shadow-blue-200 transition-transform active:scale-95">
                        Bayar Sekarang
                    </button>
                </form>

                @if (isset($latestTransaction) && $latestTransaction && $latestTransaction->isPending())
                    <form action="{{ route('penyelenggara.payment.check', $lomba->id) }}" method="POST">
                        @csrf
                        <button type="submit" class="w-full bg-amber-50 hover:bg-amber-100 text-amber-800 border border-amber-200 font-bold py-3 rounded-full transition-colors">
                            Cek Status Pembayaran
                        </button>
                    </form>
                @endif
            @endif

            <a href="{{ route('penyelenggara.dashboard') }}" class="block w-full bg-slate-100 hover:bg-slate-200 text-slate-600 font-bold py-3.5 rounded-full transition-colors">
                Kembali ke Dashboard
            </a>
        </div>
    </div>

</body>
</html>
