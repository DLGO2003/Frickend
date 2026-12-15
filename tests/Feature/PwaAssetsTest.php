<?php

declare(strict_types=1);

namespace Tests\Feature;

use Database\Seeders\DatabaseSeeder;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\File;
use Tests\TestCase;

final class PwaAssetsTest extends TestCase
{
    use RefreshDatabase;

    protected function setUp(): void
    {
        parent::setUp();

        (new DatabaseSeeder())->run();
    }

    public function test_el_manifest_es_valido_y_apunta_a_los_iconos(): void
    {
        $path = public_path('manifest.json');

        $this->assertFileExists($path);

        $manifest = json_decode((string) File::get($path), true);

        $this->assertIsArray($manifest);
        $this->assertSame('Frickend', $manifest['short_name']);
        $this->assertSame('/', $manifest['start_url']);
        $this->assertSame('standalone', $manifest['display']);
        $this->assertSame('#020617', $manifest['theme_color']);
        $this->assertCount(3, $manifest['icons']);

        foreach ($manifest['icons'] as $icon) {
            $this->assertFileExists(public_path($icon['src']));
        }
    }

    public function test_el_service_worker_existe_y_estrategia_de_cache(): void
    {
        $path = public_path('service-worker.js');

        $this->assertFileExists($path);

        $source = (string) File::get($path);

        $this->assertStringContainsString("addEventListener('install'", $source);
        $this->assertStringContainsString("addEventListener('fetch'", $source);
        $this->assertStringContainsString('caches.open', $source);
        $this->assertStringContainsString('frickend-v1', $source);
    }

    public function test_app_js_registra_el_service_worker(): void
    {
        $source = (string) File::get(resource_path('js/app.js'));

        $this->assertStringContainsString('serviceWorker', $source);
        $this->assertStringContainsString('/service-worker.js', $source);
    }

    public function test_el_layout_enlaza_manifest_e_iconos(): void
    {
        $response = $this->get('/');

        $response->assertOk();
        $response->assertSee('manifest.json');
        $response->assertSee('icon-192.png');
        $response->assertSee('apple-mobile-web-app-capable', false);
    }
}
