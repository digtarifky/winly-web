<?php

namespace App\Services;

use App\Models\MediaFile;
use Illuminate\Http\UploadedFile;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Str;
use InvalidArgumentException;

class MediaService
{
    public const ALLOWED_MIMES = [
        'image/jpeg',
        'image/png',
        'image/webp',
    ];

    /**
     * Simpan file gambar yang diunggah ke tabel media_files (base64).
     */
    public function upload(UploadedFile $file, bool $isPrivate = false, ?int $uploadedBy = null): MediaFile
    {
        $mimeType = $file->getMimeType();

        if (! in_array($mimeType, self::ALLOWED_MIMES, true)) {
            throw new InvalidArgumentException('Tipe berkas tidak diizinkan. Hanya gambar JPG, PNG, atau WEBP yang diperbolehkan.');
        }

        $realPath = $file->getRealPath();
        $binary = $realPath !== false ? file_get_contents($realPath) : false;

        if ($binary === false) {
            throw new InvalidArgumentException('Gagal membaca berkas yang diunggah.');
        }

        $originalName = $file->getClientOriginalName();
        $safeOriginalName = $originalName !== ''
            ? Str::limit(basename($originalName), 255, '')
            : null;

        return MediaFile::create([
            'uploaded_by' => $uploadedBy ?? Auth::id(),
            'original_name' => $safeOriginalName,
            'mime_type' => $mimeType,
            'size' => strlen($binary),
            'is_private' => (bool) $isPrivate,
            'data' => base64_encode($binary),
        ]);
    }

    /**
     * Hapus satu record media dari tabel media_files.
     */
    public function delete(?string $mediaId): void
    {
        if (empty($mediaId)) {
            return;
        }

        MediaFile::whereKey($mediaId)->delete();
    }

    /**
     * Hapus beberapa record media sekaligus dari tabel media_files.
     *
     * @param  array<int, string|null>  $mediaIds
     */
    public function deleteMany(array $mediaIds): void
    {
        $ids = array_values(array_unique(array_filter($mediaIds)));

        if (empty($ids)) {
            return;
        }

        MediaFile::whereIn('id', $ids)->delete();
    }
}
