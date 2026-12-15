<?php

namespace App\Http\Controllers;

use Illuminate\Http\Request;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Facades\DB;
use App\Models\Competition;
use App\Models\User;
use App\Services\MediaService;

class ProfileController extends Controller
{
    public function index()
    {
        /** @var \App\Models\User $user */
        $user = Auth::user();
        $profile = $user->profile()->firstOrCreate([]); 

        // Pengecekan cerdas: Jika dia penyelenggara, arahkan ke halaman profil khusus
        if ($user->isPenyelenggara()) {
            return view('penyelenggara.profile', compact('user', 'profile'));
        }

        // Jika peserta, arahkan ke halaman profil biasa
        $bookmarkedCompetitions = $user->bookmarkedCompetitions;
        return view('profile', compact('user', 'profile', 'bookmarkedCompetitions'));
    }

    public function update(Request $request, MediaService $mediaService)
    {
        /** @var \App\Models\User $user */
        $user = Auth::user();

        // 1. Validasi Dasar
        $rules = [
            'nama_lengkap' => 'required|string|max:255',
            'no_wa' => ['required', 'string', 'max:20', 'regex:/^(?:\+62|62|0)8[1-9][0-9]{6,11}$/'],
            'asal_instansi' => 'required|string|max:255',
        ];

        // 2. Bedakan validasi 'tingkat_pendidikan' dan tambah validasi berkas
        // 2. Tambahan Validasi Khusus Penyelenggara (Berkas Terpisah)
        if ($user->isPenyelenggara()) {
            $rules['tingkat_pendidikan'] = 'required|in:Universitas,Sekolah,Komunitas/Organisasi,Perusahaan,Instansi Pemerintah';
            $rules['dokumen_ktp'] = 'nullable|file|mimes:pdf,jpg,jpeg,png,webp|max:2048';
            $rules['dokumen_legalitas'] = 'nullable|file|mimes:pdf,jpg,jpeg,png,webp|max:2048';
        } else {
            $rules['tingkat_pendidikan'] = 'required|in:SD,SMP,SMA,Mahasiswa,Umum';
        }

        $request->validate($rules);

        // 3. Simpan Profil Dasar ke tabel peserta_profiles
        $user->profile()->updateOrCreate(
            ['user_id' => $user->id], 
            [
                'nama_lengkap' => $request->nama_lengkap,
                'no_wa' => $request->no_wa,
                'tingkat_pendidikan' => $request->tingkat_pendidikan,
                'asal_instansi' => $request->asal_instansi,
            ]
        );

        // 4. Eksekusi Berkas Verifikasi Khusus Penyelenggara ke tabel users
        if ($user->isPenyelenggara()) {
            $hasNewUpload = false;

            DB::transaction(function () use ($request, $user, $mediaService, &$hasNewUpload) {
                foreach ([
                    'dokumen_ktp' => 'dokumen_ktp_media_id',
                    'dokumen_legalitas' => 'dokumen_legalitas_media_id',
                ] as $inputName => $mediaColumn) {
                    if (! $request->hasFile($inputName)) {
                        continue;
                    }

                    $mediaFile = $mediaService->upload(
                        $request->file($inputName),
                        MediaService::DOCUMENT_MIMES,
                        true,
                        (int) $user->id,
                        $inputName
                    );

                    $mediaService->delete($user->{$mediaColumn});
                    $user->{$mediaColumn} = $mediaFile->id;
                    $user->{$inputName} = null;
                    $hasNewUpload = true;
                }

                if ($hasNewUpload) {
                    $user->status_verifikasi = 'pending';
                    $user->save();
                }
            });
        }

        return back()->with('success', 'Data profil dan verifikasi berhasil disimpan!');
    }

    public function pesanan()
    {
        /** @var \App\Models\User $user */
        $user = Auth::user();

        $pesanan = \App\Models\Registration::with('field.competition')
            ->where('user_id', $user->id)
            ->latest()
            ->get();

        return view('pesanan', compact('user', 'pesanan'));
    }

    public function toggleBookmark($id)
    {
        $user = User::find(Auth::id());
        $competition = Competition::findOrFail($id);

        if (
            $competition->status !== 'aktif'
            && ! $user->bookmarkedCompetitions()->whereKey($competition->id)->exists()
        ) {
            abort(404);
        }

        $user->bookmarkedCompetitions()->toggle($competition->id);

        return back()->with('success', 'Daftar simpanan lomba berhasil diperbarui!');
    }
}