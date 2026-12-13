<?php

namespace Tests\Feature;

/**
 * Moin, 13 Dec 2026: uploaded Alochok logo + app icon added to the
 * website — header/footer/sidebar/auth branding, favicons (white
 * outside the rounded square removed), and PWA (manifest, service
 * worker, offline page).
 */
class LogoFaviconPwaTest extends AlochokTestCase
{
    public function test_processed_brand_files_exist(): void
    {
        foreach ([
            'favicon.ico',
            'favicon-16x16.png',
            'favicon-32x32.png',
            'favicon-48x48.png',
            'apple-touch-icon.png',
            'manifest.webmanifest',
            'sw.js',
            'images/logo.png',
            'images/logo@2x.png',
            'images/logo-light.png',
            'images/logo-light@2x.png',
            'images/app-icon.png',
            'images/icon-192.png',
            'images/icon-512.png',
            'images/icon-maskable-512.png',
            'images/og-image.jpg',
        ] as $file) {
            $path = public_path($file);
            $this->assertFileExists($path, $file);
            $this->assertGreaterThan(0, filesize($path), $file.' must not be empty');
        }
    }

    public function test_manifest_is_valid_and_icons_exist(): void
    {
        $manifest = json_decode(file_get_contents(public_path('manifest.webmanifest')), true);

        $this->assertIsArray($manifest);
        $this->assertSame('আলোচক', $manifest['name']);
        $this->assertSame('আলোচক', $manifest['short_name']);
        $this->assertSame('bn', $manifest['lang']);
        $this->assertSame('/', $manifest['start_url']);
        $this->assertSame('standalone', $manifest['display']);
        $this->assertSame('#123D35', $manifest['theme_color']);
        $this->assertSame('#FAF8F2', $manifest['background_color']);

        $purposes = [];
        foreach ($manifest['icons'] as $icon) {
            $this->assertFileExists(public_path(ltrim($icon['src'], '/')), $icon['src']);
            $purposes[] = $icon['purpose'].' '.$icon['sizes'];
        }
        $this->assertContains('any 192x192', $purposes);
        $this->assertContains('any 512x512', $purposes);
        $this->assertContains('maskable 512x512', $purposes);
    }

    public function test_service_worker_never_caches_private_areas(): void
    {
        $sw = file_get_contents(public_path('sw.js'));

        $this->assertStringContainsString('alochok-v2', $sw);
        $this->assertStringContainsString('/offline', $sw);
        // Real private routes (audit LOW): notifications live at
        // /biggopti, not /notifications.
        foreach (['/chat', '/biggopti', '/login', '/bokta/dashboard', '/email', '/opekkha', '/proshno'] as $private) {
            $this->assertStringContainsString("'".$private."'", $sw);
        }
        // Non-GET requests are never handled.
        $this->assertStringContainsString("request.method !== 'GET'", $sw);
    }

    public function test_home_has_logo_favicon_manifest_and_og_image(): void
    {
        $html = $this->get(route('home'))->assertOk()->getContent();

        $this->assertStringContainsString('images/logo.png', $html);
        $this->assertStringContainsString('images/logo-light.png', $html); // footer
        $this->assertStringContainsString('alt="আলোচক"', $html);
        $this->assertStringContainsString('favicon.ico', $html);
        $this->assertStringContainsString('favicon-32x32.png', $html);
        $this->assertStringContainsString('apple-touch-icon.png', $html);
        $this->assertStringContainsString('manifest.webmanifest', $html);
        $this->assertStringContainsString('name="theme-color" content="#123D35"', $html);
        $this->assertStringContainsString('images/og-image.jpg', $html);
        $this->assertStringContainsString("navigator.serviceWorker.register('/sw.js')", $html);
    }

    public function test_dashboard_sidebar_has_app_icon_and_favicon(): void
    {
        $speaker = $this->publishedSpeaker();

        $html = $this->actingAs($speaker->user)->get(route('speaker.dashboard'))
            ->assertOk()->getContent();

        $this->assertStringContainsString('images/app-icon.png', $html);
        $this->assertStringContainsString('dashboard-brand-name', $html);
        $this->assertStringContainsString('favicon.ico', $html);
        $this->assertStringContainsString('manifest.webmanifest', $html);
    }

    public function test_auth_pages_have_logo(): void
    {
        foreach (['login', 'register'] as $route) {
            $html = $this->get(route($route))->assertOk()->getContent();
            $this->assertStringContainsString('images/logo.png', $html, $route);
        }
    }

    public function test_offline_page_renders(): void
    {
        $this->get(route('offline'))
            ->assertOk()
            ->assertSee('ইন্টারনেট সংযোগ নেই')
            ->assertSee('images/logo.png', false);
    }
}
