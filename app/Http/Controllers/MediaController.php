<?php

namespace App\Http\Controllers;

use App\Models\MediaFile;
use App\Models\Registration;
use App\Models\Transaction;
use App\Support\SecurityLog;
use Illuminate\Http\Response;
use Illuminate\Support\Facades\Auth;

class MediaController extends Controller
{
    public function show(MediaFile $mediaFile): Response
    {
        if ($mediaFile->is_private) {
            if (! Auth::check()) {
                SecurityLog::forbidden(request(), 'private_media');
                abort(403, 'Akses ditolak.');
            }

            if (! $this->canAccessPrivateMedia($mediaFile)) {
                SecurityLog::forbidden(request(), 'private_media');
                abort(403, 'Anda tidak memiliki izin untuk mengakses berkas ini.');
            }
        }

        $binary = base64_decode($mediaFile->data, true);

        if ($binary === false) {
            abort(404);
        }

        $allowedExtensions = [
            'image/jpeg' => 'jpg',
            'image/png' => 'png',
            'image/webp' => 'webp',
            'application/pdf' => 'pdf',
        ];

        if (! array_key_exists($mediaFile->mime_type, $allowedExtensions)) {
            abort(404);
        }

        $mimeType = $mediaFile->mime_type;
        $fileName = $mimeType === 'application/pdf' ? 'dokumen.pdf' : 'berkas.'.$allowedExtensions[$mimeType];

        $cacheControl = $mediaFile->is_private
            ? 'private, no-store, max-age=0'
            : 'public, max-age=86400';

        return response($binary, 200)
            ->header('Content-Type', $mimeType)
            ->header('Content-Disposition', 'inline; filename="'.$fileName.'"')
            ->header('X-Content-Type-Options', 'nosniff')
            ->header('Cache-Control', $cacheControl);
    }

    private function canAccessPrivateMedia(MediaFile $mediaFile): bool
    {
        $user = Auth::user();

        if (! $user) {
            return false;
        }

        if ((int) $mediaFile->uploaded_by === (int) $user->id || $user->role === 'admin') {
            return true;
        }

        if ($user->role === 'penyelenggara') {
            $isOrganizerRegistrationProof = Registration::where(function ($query) use ($mediaFile) {
                $query->where('bukti_follow_media_id', $mediaFile->id)
                    ->orWhere('bukti_share_media_id', $mediaFile->id)
                    ->orWhere('bukti_komentar_media_id', $mediaFile->id)
                    ->orWhere('payment_proof_media_id', $mediaFile->id);
            })
                ->whereHas('field.competition', function ($query) use ($user) {
                    $query->where('user_id', $user->id);
                })
                ->exists();

            if ($isOrganizerRegistrationProof) {
                return true;
            }

            return Transaction::where('payment_proof_media_id', $mediaFile->id)
                ->whereHas('competition', function ($query) use ($user) {
                    $query->where('user_id', $user->id);
                })
                ->exists();
        }

        return false;
    }
}
