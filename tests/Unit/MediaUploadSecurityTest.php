<?php

namespace Tests\Unit;

use App\Services\MediaService;
use App\Support\DataMasker;
use Illuminate\Http\UploadedFile;
use Illuminate\Validation\ValidationException;
use PHPUnit\Framework\Attributes\DataProvider;
use Tests\TestCase;

class MediaUploadSecurityTest extends TestCase
{
    #[DataProvider('uploadKinds')]
    public function test_rejects_php_text_disguised_as_jpg_for_each_upload_kind(array $allowedMimes): void
    {
        $file = UploadedFile::fake()->createWithContent('backdoor.php.jpg', '<?php echo "HACKED"; ?>');

        $this->assertRejected(fn () => (new MediaService)->validateUpload($file, $allowedMimes));
    }

    public static function uploadKinds(): array
    {
        return [
            'poster' => [MediaService::IMAGE_MIMES],
            'registration proof' => [MediaService::IMAGE_MIMES],
            'payment proof' => [MediaService::IMAGE_MIMES],
            'identity document' => [MediaService::DOCUMENT_MIMES],
            'legal document' => [MediaService::DOCUMENT_MIMES],
        ];
    }

    #[DataProvider('uploadKinds')]
    public function test_accepts_real_jpeg_and_png_for_each_upload_kind(array $allowedMimes): void
    {
        foreach (['jpg' => 'image/jpeg', 'png' => 'image/png'] as $extension => $expectedMime) {
            $file = UploadedFile::fake()->image('valid.'.$extension, 2, 2);

            $result = (new MediaService)->validateUpload($file, $allowedMimes);

            $this->assertSame($expectedMime, $result['mime_type']);
        }
    }

    public function test_rejects_an_image_when_its_filename_extension_does_not_match_its_content(): void
    {
        $png = UploadedFile::fake()->image('valid.png', 2, 2);
        $file = UploadedFile::fake()->createWithContent('mislabeled.jpg', file_get_contents($png->getRealPath()));

        $this->assertRejected(fn () => (new MediaService)->validateUpload($file, MediaService::IMAGE_MIMES));
    }

    #[DataProvider('documentUploadKinds')]
    public function test_accepts_pdf_for_identity_and_legal_documents(array $allowedMimes): void
    {
        $file = UploadedFile::fake()->createWithContent(
            'valid.pdf',
            "%PDF-1.4\n1 0 obj\n<< /Type /Catalog >>\nendobj\ntrailer\n<< /Root 1 0 R >>\n%%EOF\n"
        );

        $result = (new MediaService)->validateUpload($file, $allowedMimes);

        $this->assertSame('application/pdf', $result['mime_type']);
    }

    #[DataProvider('imageOnlyUploadKinds')]
    public function test_rejects_pdf_for_image_only_upload_kinds(array $allowedMimes): void
    {
        $file = UploadedFile::fake()->createWithContent(
            'valid.pdf',
            "%PDF-1.4\n1 0 obj\n<< /Type /Catalog >>\nendobj\ntrailer\n<< /Root 1 0 R >>\n%%EOF\n"
        );

        $this->assertRejected(fn () => (new MediaService)->validateUpload($file, $allowedMimes));
    }

    #[DataProvider('uploadKinds')]
    public function test_rejects_php_short_tag_and_script_payloads_appended_to_a_valid_png(array $allowedMimes): void
    {
        $validPng = UploadedFile::fake()->image('valid.png', 2, 2);
        $pngBytes = file_get_contents($validPng->getRealPath());
        $this->assertSame('image/png', (new \finfo(FILEINFO_MIME_TYPE))->buffer($pngBytes));
        $this->assertNotFalse(getimagesizefromstring($pngBytes));

        foreach (['<?php echo 1; ?>', '<?= 1 ?>', '<script>alert(1)</script>'] as $payload) {
            $file = UploadedFile::fake()->createWithContent('polyglot.png', $pngBytes.$payload);

            $this->assertRejected(fn () => (new MediaService)->validateUpload($file, $allowedMimes));
        }
    }

    #[DataProvider('activePdfTokens')]
    public function test_rejects_pdf_with_active_content_tokens(string $token): void
    {
        $file = UploadedFile::fake()->createWithContent(
            'active.pdf',
            "%PDF-1.4\n1 0 obj\n<< /Type /Catalog /{$token} true >>\nendobj\n%%EOF\n"
        );

        $this->assertRejected(fn () => (new MediaService)->validateUpload($file, MediaService::DOCUMENT_MIMES));
    }

    public function test_rejects_files_larger_than_two_megabytes(): void
    {
        $png = UploadedFile::fake()->image('valid.png', 2, 2);
        $file = UploadedFile::fake()->createWithContent(
            'large.png',
            file_get_contents($png->getRealPath()).str_repeat('x', MediaService::MAX_FILE_SIZE)
        );

        $this->assertRejected(fn () => (new MediaService)->validateUpload($file, MediaService::IMAGE_MIMES));
    }

    public function test_masks_whatsapp_values_with_normalized_formatting(): void
    {
        $this->assertSame('0812****7890', DataMasker::mask('081234567890'));
        $this->assertSame('+628123****7890', DataMasker::mask('+62 812-3456-7890'));
        $this->assertSame('*******', DataMasker::mask('123-4567'));
        $this->assertSame('12****78', DataMasker::mask('12345678'));
        $this->assertSame('-', DataMasker::mask(null));
        $this->assertSame('-', DataMasker::mask('  '));
        $this->assertSame('0812****7890', DataMasker::mask('0812 3456 7890'));
        $this->assertSame('0812****7890', DataMasker::mask('0812-3456-7890'));
    }

    public function test_registration_status_migration_allows_pending_verification(): void
    {
        $migrationPath = dirname(__DIR__, 2).'/database/migrations/2026_12_13_042000_allow_menunggu_verifikasi_registration_status.php';
        $migration = file_get_contents($migrationPath);

        $this->assertIsString($migration);
        $this->assertStringContainsString("'menunggu_verifikasi'", $migration);
        $this->assertStringContainsString('DROP CONSTRAINT IF EXISTS registrations_status_pembayaran_check', $migration);
        $this->assertStringContainsString("DB::getDriverName() !== 'pgsql'", $migration);
    }

    public static function documentUploadKinds(): array
    {
        return [
            'identity document' => [MediaService::DOCUMENT_MIMES],
            'legal document' => [MediaService::DOCUMENT_MIMES],
        ];
    }

    public static function imageOnlyUploadKinds(): array
    {
        return [
            'poster' => [MediaService::IMAGE_MIMES],
            'registration proof' => [MediaService::IMAGE_MIMES],
            'payment proof' => [MediaService::IMAGE_MIMES],
        ];
    }

    public static function activePdfTokens(): array
    {
        return [
            'JavaScript' => ['JavaScript'],
            'JS' => ['JS'],
            'OpenAction' => ['OpenAction'],
            'AA' => ['AA'],
            'Launch' => ['Launch'],
            'SubmitForm' => ['SubmitForm'],
            'ImportData' => ['ImportData'],
        ];
    }

    private function assertRejected(callable $upload): void
    {
        try {
            $upload();
            self::fail('Expected the uploaded file to be rejected.');
        } catch (ValidationException $exception) {
            self::assertNotEmpty($exception->errors());
        }
    }
}
