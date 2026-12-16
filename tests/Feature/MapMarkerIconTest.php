<?php

namespace Tests\Feature;

use Tests\TestCase;

class MapMarkerIconTest extends TestCase
{
    public function test_old_storage_path_serves_versioned_icon(): void
    {
        $response = $this->get('/storage/markers/entrance.svg');

        $response->assertOk();
        $this->assertStringStartsWith('image/svg+xml', $response->headers->get('Content-Type'));
    }

    public function test_every_icon_offered_in_the_panel_exists(): void
    {
        $icons = ['restaurant', 'bathroom', 'entrance', 'exit', 'rest', 'garden', 'parking',
            'accessibility', 'information', 'first-aid', 'playground', 'shop', 'poi'];

        foreach ($icons as $icon) {
            $this->assertFileExists(public_path("images/markers/{$icon}.svg"));
        }
    }

    public function test_unknown_or_unsafe_names_return_404(): void
    {
        $this->get('/storage/markers/missing.svg')->assertNotFound();
        // No entra en esta ruta: la atiende storage/{path} de Laravel, que pide URL firmada.
        $this->assertNotSame(200, $this->get('/storage/markers/..%2F..%2F.env')->status());
    }
}
