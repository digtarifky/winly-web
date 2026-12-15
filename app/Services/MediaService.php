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

    public const MAX_FILE_SIZE = 2 * 1024 * 1024;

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
        $validatedFile = $this->validateUpload($file, $allowedMimes, $inputName);
        $mimeType = $validatedFile['mime_type'];
        $binary = $validatedFile['binary'];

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
     * @return array{mime_type: string, binary: string}
     */
    public function validateUpload(UploadedFile $file, array $allowedMimes, string $inputName = 'file'): array
    {
        $realPath = $file->getRealPath();

        if ($realPath === false) {
            throw new RuntimeException('Gagal membaca berkas yang diunggah.');
        }

        $size = filesize($realPath);

        if ($size === false) {
            throw new RuntimeException('Gagal membaca ukuran berkas yang diunggah.');
        }

        if ($size > self::MAX_FILE_SIZE) {
            $this->rejectUpload($allowedMimes, $inputName);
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
        $containsActiveContent = stripos($binary, '<?php') !== false
            || strpos($binary, '<?=') !== false
            || stripos($binary, '<script') !== false;
        $containsPdfActiveContent = $mimeType === 'application/pdf'
            && preg_match('/\/(?:JavaScript|JS|OpenAction|AA|Launch|SubmitForm|ImportData)\b/i', $binary) === 1;

        if (
            ! in_array($mimeType, $allowedMimes, true)
            || ! $validExtension
            || strlen($binary) > self::MAX_FILE_SIZE
            || $containsActiveContent
            || $containsPdfActiveContent
            || (in_array($mimeType, self::IMAGE_MIMES, true) && ! $validImage)
            || ($mimeType === 'application/pdf' && ! $validPdf)
        ) {
            $this->rejectUpload($allowedMimes, $inputName);
        }

        return [
            'mime_type' => $mimeType,
            'binary' => $binary,
        ];
    }

    private function rejectUpload(array $allowedMimes, string $inputName): void
    {
        $allowedFormats = in_array('application/pdf', $allowedMimes, true)
            ? 'JPG, PNG, WEBP, atau PDF asli'
            : 'gambar JPG, PNG, atau WEBP asli';

        throw ValidationException::withMessages([
            $inputName => 'Berkas ditolak. Unggah ' . $allowedFormats . '.',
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
