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
}
