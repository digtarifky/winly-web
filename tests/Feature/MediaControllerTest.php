<?php

namespace Tests\Feature;

use App\Models\MediaFile;
use App\Models\User;
use Illuminate\Support\Facades\Route;
use Illuminate\Support\Facades\Log;
use Illuminate\Support\Str;
use Tests\TestCase;

class MediaControllerTest extends TestCase
{
    public function test_private_media_is_not_accessible_to_another_user(): void
    {
        $logger = \Mockery::mock();
        $logger->shouldReceive('warning')
            ->once()
            ->with('Akses terlarang (RBAC)', \Mockery::on(
                fn (array $context): bool => $context['role_dibutuhkan'] === 'private_media'
            ));
        Log::shouldReceive('channel')->once()->with('security')->andReturn($logger);

        $otherUser = new User;
        $otherUser->id = 2;
        $otherUser->role = 'peserta';

        $mediaFile = $this->mediaFile(1, true);
        Route::bind('mediaFile', fn () => $mediaFile);

        $this->actingAs($otherUser)
            ->get(route('media.show', $mediaFile->id))
            ->assertForbidden();
    }

    public function test_public_poster_is_served_with_a_whitelisted_mime_and_safe_headers(): void
    {
        $mediaFile = $this->mediaFile(null, false);
        Route::bind('mediaFile', fn () => $mediaFile);

        $this->get(route('media.show', $mediaFile->id))
            ->assertOk()
            ->assertHeader('Content-Type', 'image/png')
            ->assertHeader('Content-Disposition', 'inline; filename="berkas.png"')
            ->assertHeader('X-Content-Type-Options', 'nosniff');
    }

    public function test_private_pdf_uses_a_safe_content_disposition(): void
    {
        $owner = new User;
        $owner->id = 1;
        $owner->role = 'penyelenggara';
        $mediaFile = new MediaFile([
            'uploaded_by' => 1,
            'mime_type' => 'application/pdf',
            'size' => 3,
            'is_private' => true,
            'data' => base64_encode('pdf'),
        ]);
        $mediaFile->id = (string) Str::uuid();
        Route::bind('mediaFile', fn () => $mediaFile);

        $this->actingAs($owner)
            ->get(route('media.show', $mediaFile->id))
            ->assertOk()
            ->assertHeader('Content-Type', 'application/pdf')
            ->assertHeader('Content-Disposition', 'inline; filename="dokumen.pdf"')
            ->assertHeader('X-Content-Type-Options', 'nosniff');
    }

    private function mediaFile(?int $uploadedBy, bool $isPrivate): MediaFile
    {
        $mediaFile = new MediaFile([
            'uploaded_by' => $uploadedBy,
            'original_name' => 'proof.png',
            'mime_type' => 'image/png',
            'size' => 3,
            'is_private' => $isPrivate,
            'data' => base64_encode('png'),
        ]);
        $mediaFile->id = (string) Str::uuid();

        return $mediaFile;
    }
}
