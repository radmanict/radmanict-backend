<?php

namespace Tests\\Feature;

use Illuminate\\Foundation\\Testing\\RefreshDatabase;
use Illuminate\\Support\\Facades\\Storage;
use Tests\\TestCase;

class CmsMediaDeliveryTest extends TestCase
{
    public function test_uploaded_cms_media_is_served_through_the_api_without_a_storage_symlink(): void
    {
        Storage::fake('public');
        Storage::disk('public')->put('pages/image/pixel.png', base64_decode('iVBORw0KGgoAAAANSUhEUgAAAAEAAAABCAQAAAC1HAwCAAAAC0lEQVR42mP8/x8AAwMCAO+/S9sAAAAASUVORK5CYII='));

        $response = $this->get('/api/v1/media/pages/image/pixel.png');

        $response->assertOk();
        $this->assertStringContainsString('image/png', (string) $response->headers->get('Content-Type'));
        $this->assertSame('nosniff', $response->headers->get('X-Content-Type-Options'));
    }

    public function test_cms_media_endpoint_does_not_expose_files_outside_the_media_folder(): void
    {
        Storage::fake('public');
        Storage::disk('public')->put('private/secret.png', 'secret');

        $this->get('/api/v1/media/pages/image/secret.png')->assertNotFound();
        $this->get('/api/v1/media/pages/unknown/secret.png')->assertNotFound();
        $this->get('/api/v1/media/pages/image/../secret.png')->assertNotFound();
    }
}
