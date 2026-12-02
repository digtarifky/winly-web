<!DOCTYPE html>
<html lang="id">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Pembayaran Registrasi - Winly</title>
    <script src="https://cdn.tailwindcss.com"></script>
    <link href="https://fonts.googleapis.com/css2?family=Plus+Jakarta+Sans:wght@400;500;600;700;800&display=swap" rel="stylesheet">
    <style> body { font-family: 'Plus Jakarta Sans', sans-serif; } </style>
</head>
<body class="bg-slate-50 min-h-screen flex items-center justify-center p-4">

    <div class="max-w-md w-full bg-white rounded-3xl shadow-xl border border-slate-100 overflow-hidden">

        <div class="bg-gradient-to-r from-blue-600 to-indigo-600 p-6 text-center">
            <h1 class="text-xl font-black text-white tracking-tight">Pembayaran Registrasi</h1>
            <p class="text-blue-100 text-sm mt-1">Pembayaran aman & terverifikasi otomatis via Xendit.</p>
        </div>

        <div class="p-8 text-center">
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

            @if ($errors->any())
                <div class="mb-5 bg-red-50 border border-red-200 text-red-700 px-4 py-3 rounded-xl text-sm text-left">
                    <ul class="list-disc ml-5 space-y-1">
                        @foreach ($errors->all() as $error)
                            <li>{{ $error }}</li>
                        @endforeach
                    </ul>
                </div>
            @endif

            <h2 class="text-lg font-bold text-slate-800 mb-1">{{ $registration->field->competition->judul_lomba ?? 'Kompetisi' }}</h2>
            <p class="text-sm font-medium text-slate-500 mb-6 border-b border-slate-100 pb-4">
                Bidang: <span class="text-indigo-600 font-bold">{{ $registration->field->nama_bidang ?? 'Bidang Lomba' }}</span>
            </p>

            <div class="bg-blue-50/70 border border-blue-100 rounded-2xl p-5 mb-6">
                <p class="text-xs font-bold text-blue-600 mb-1 uppercase tracking-wider">Total Tagihan</p>
                <p class="text-3xl font-black text-slate-900">
                    Rp {{ number_format($harga ?? ($registration->field->harga ?? 0), 0, ',', '.') }}
                </p>

                @if ($registration->status_pembayaran === 'sukses')
                    <span class="inline-flex items-center gap-1.5 mt-3 px-3 py-1 rounded-full text-xs font-bold bg-emerald-100 text-emerald-700">
                        Lunas / Terverifikasi
                    </span>
                @elseif (isset($latestTransaction) && $latestTransaction)
                    @php
                        $badgeClass = match ($latestTransaction->status) {
                            'PAID' => 'bg-emerald-100 text-emerald-700',
                            'EXPIRED', 'FAILED' => 'bg-red-100 text-red-700',
                            default => 'bg-amber-100 text-amber-800',
                        };
                    @endphp
                    <span class="inline-flex items-center gap-1.5 mt-3 px-3 py-1 rounded-full text-xs font-bold {{ $badgeClass }}">
                        Status Invoice: {{ $latestTransaction->status }}
                    </span>
                @endif
            </div>

            <div class="bg-slate-50 border border-slate-200/80 rounded-2xl p-4 mb-6 text-left text-xs text-slate-600 space-y-1.5">
                <p class="font-bold text-slate-800">Metode Pembayaran Tersedia di Xendit:</p>
                <p>QRIS, Virtual Account Bank, E-Wallet (OVO, DANA, ShopeePay, LinkAja), dan Kartu Debit/Kredit.</p>
                <p class="text-slate-400">Status pendaftaran akan aktif otomatis setelah pembayaran terverifikasi oleh server Xendit.</p>
            </div>

            @if ($registration->status_pembayaran === 'sukses')
                <div class="space-y-3">
                    @if (!empty($registration->field->link_wa))
                        <a href="{{ $registration->field->link_wa }}" target="_blank" rel="noopener noreferrer"
                           class="block w-full bg-emerald-600 hover:bg-emerald-700 text-white font-bold py-3.5 rounded-xl shadow-lg shadow-emerald-200 transition-all">
                            Gabung Grup WhatsApp
                        </a>
                    @endif
                    <a href="{{ route('pesanan') }}" class="block w-full bg-slate-100 hover:bg-slate-200 text-slate-700 font-bold py-3 rounded-xl transition-colors">
                        Lihat Pesanan Saya
                    </a>
                </div>
            @else
                <div class="space-y-3">
                    <form action="{{ route('peserta.payment.pay', $registration->id) }}" method="POST">
                        @csrf
                        <button type="submit" class="w-full bg-blue-600 hover:bg-blue-700 text-white font-bold py-3.5 rounded-xl shadow-lg shadow-blue-200 transition-all active:scale-95">
                            Bayar Sekarang
                        </button>
                    </form>

                    @if (isset($latestTransaction) && $latestTransaction && $latestTransaction->isPending())
                        <form action="{{ route('peserta.payment.check', $registration->id) }}" method="POST">
                            @csrf
                            <button type="submit" class="w-full bg-amber-50 hover:bg-amber-100 text-amber-800 border border-amber-200 font-bold py-3 rounded-xl transition-all active:scale-95">
                                Cek Status Pembayaran
                            </button>
                        </form>
                    @endif
                </div>

                <a href="{{ route('pesanan') }}" class="block mt-5 text-sm font-bold text-slate-400 hover:text-slate-600">
                    Kembali ke Pesanan Saya
                </a>
            @endif
        </div>
    </div>

</body>
</html>
