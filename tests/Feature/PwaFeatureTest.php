<?php

namespace Tests\Feature;

use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

class PwaFeatureTest extends TestCase
{
    use RefreshDatabase;

    public function test_homepage_includes_pwa_manifest_and_meta_tags(): void
    {
        $response = $this->get('/');

        $response->assertStatus(200);
        $response->assertSee('manifest.json');
        $response->assertSee('apple-mobile-web-app-capable');
        $response->assertSee('apple-touch-icon');
    }

    public function test_sidebar_menu_contains_download_mobile_app_button(): void
    {
        $response = $this->get('/');

        $response->assertStatus(200);
        $response->assertSee('id="sidebarPwaInstallBtn"', false);
        $response->assertSee('Download Mobile App');
    }

    public function test_homepage_contains_floating_pwa_install_prompt_and_ios_modal(): void
    {
        $response = $this->get('/');

        $response->assertStatus(200);
        $response->assertSee('id="pwaHomePrompt"', false);
        $response->assertSee('id="pwaPromptInstallBtn"', false);
        $response->assertSee('id="pwaIosModal"', false);
    }

    public function test_manifest_file_exists_and_is_valid_pwa_json(): void
    {
        $manifestPath = public_path('manifest.json');
        $this->assertFileExists($manifestPath);

        $json = json_decode(file_get_contents($manifestPath), true);
        $this->assertIsArray($json);
        $this->assertArrayHasKey('name', $json);
        $this->assertArrayHasKey('short_name', $json);
        $this->assertArrayHasKey('start_url', $json);
        $this->assertEquals('standalone', $json['display']);
        $this->assertNotEmpty($json['icons']);

        $icon192 = public_path('assets/images/icons/icon-192x192.png');
        $icon512 = public_path('assets/images/icons/icon-512x512.png');
        $this->assertFileExists($icon192);
        $this->assertFileExists($icon512);
    }

    public function test_service_worker_file_exists(): void
    {
        $swPath = public_path('sw.js');
        $this->assertFileExists($swPath);
        $content = file_get_contents($swPath);
        $this->assertStringContainsString('addEventListener', $content);
        $this->assertStringContainsString('CACHE_NAME', $content);
    }
}
