<?php

namespace App\Services;

use App\Models\MediaFile;
use Illuminate\Http\UploadedFile;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Str;
use Illuminate\Validation\ValidationException;
use RuntimeException;

class MediaService
{
    public const IMAGE_MIMES = [
        'image/jpeg',
        'image/png',
        'image/webp',
    ];

    public const DOCUMENT_MIMES = [
        'image/jpeg',
        'image/png',
        'image/webp',
        'application/pdf',
    ];

    public const ALLOWED_MIMES = self::IMAGE_MIMES;

    private const MIME_EXTENSIONS = [
        'image/jpeg' => ['jpg', 'jpeg'],
        'image/png' => ['png'],
        'image/webp' => ['webp'],
        'application/pdf' => ['pdf'],
    ];

    /**
     * Simpan unggahan ke tabel media_files setelah memeriksa MIME, isi, dan ekstensi berkas.
     */
    public function upload(
        UploadedFile $file,
        array $allowedMimes,
        bool $isPrivate = false,
        ?int $uploadedBy = null,
        string $inputName = 'file'
    ): MediaFile {
        $realPath = $file->getRealPath();

        if ($realPath === false) {
            throw new RuntimeException('Gagal membaca berkas yang diunggah.');
        }

        $mimeType = (new \finfo(FILEINFO_MIME_TYPE))->file($realPath);
        $binary = file_get_contents($realPath);
        $extension = strtolower(pathinfo($file->getClientOriginalName(), PATHINFO_EXTENSION));

        if (! is_string($mimeType) || $binary === false) {
            throw new RuntimeException('Gagal membaca isi berkas yang diunggah.');
        }

        $validExtension = in_array($extension, self::MIME_EXTENSIONS[$mimeType] ?? [], true);
        $validImage = in_array($mimeType, self::IMAGE_MIMES, true)
            && ($imageInfo = @getimagesize($realPath)) !== false
            && ($imageInfo['mime'] ?? null) === $mimeType;
        $validPdf = $mimeType === 'application/pdf'
            && strpos(substr($binary, 0, 1024), '%PDF-') !== false;

        if (
            ! in_array($mimeType, $allowedMimes, true)
            || ! $validExtension
            || (in_array($mimeType, self::IMAGE_MIMES, true) && ! $validImage)
            || ($mimeType === 'application/pdf' && ! $validPdf)
        ) {
            $allowedFormats = in_array('application/pdf', $allowedMimes, true)
                ? 'JPG, PNG, WEBP, atau PDF asli'
                : 'gambar JPG, PNG, atau WEBP asli';

            throw ValidationException::withMessages([
                $inputName => 'Berkas ditolak. Unggah ' . $allowedFormats . '.',
            ]);
        }

        $originalName = $file->getClientOriginalName();
        $safeOriginalName = $originalName !== ''
            ? Str::limit(basename(str_replace('\\', '/', $originalName)), 255, '')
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
