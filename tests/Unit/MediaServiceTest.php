<?php

namespace Tests\Unit;

use App\Services\MediaService;
use Illuminate\Http\UploadedFile;
use Illuminate\Validation\ValidationException;
use Tests\TestCase;

class MediaServiceTest extends TestCase
{
    public function test_rejects_php_content_renamed_with_jpg_extension(): void
    {
        $path = tempnam(sys_get_temp_dir(), 'upload-');
        file_put_contents($path, '<?php echo "blocked";');
        $file = new UploadedFile($path, 'backdoor.php.jpg', null, UPLOAD_ERR_OK, true);

        try {
            $this->expectException(ValidationException::class);
            $this->expectExceptionMessage('Berkas ditolak. Unggah JPG, PNG, WEBP, atau PDF asli.');

            (new MediaService)->upload(
                $file,
                MediaService::DOCUMENT_MIMES,
                true,
                1,
                'dokumen_ktp'
            );
        } finally {
            unlink($path);
        }
    }

    public function test_rejects_image_when_filename_extension_does_not_match_content_mime(): void
    {
        $path = tempnam(sys_get_temp_dir(), 'upload-');
        file_put_contents(
            $path,
            base64_decode('iVBORw0KGgoAAAANSUhEUgAAAAEAAAABCAIAAACQd1PeAAAADUlEQVR4nGP4z8AAAAMBAQDJ/pLvAAAAAElFTkSuQmCC')
        );
        $file = new UploadedFile($path, 'image.jpg', null, UPLOAD_ERR_OK, true);

        try {
            $this->assertSame('image/png', (new \finfo(FILEINFO_MIME_TYPE))->file($path));
            $this->assertNotFalse(getimagesize($path));
            $this->expectException(ValidationException::class);
            $this->expectExceptionMessage('Berkas ditolak. Unggah gambar JPG, PNG, atau WEBP asli.');

            (new MediaService)->upload(
                $file,
                MediaService::IMAGE_MIMES,
                false,
                1,
                'poster'
            );
        } finally {
            unlink($path);
        }
    }
}
