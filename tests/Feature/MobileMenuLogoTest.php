<?php

namespace Tests\Feature;

/**
 * Moin, 13 Dec 2026 (19:28): mobile menu more responsive and
 * exact logo sizes — header logo calc(var(--spacing) * 8)
 * (Tailwind h-8), footer logo calc(var(--spacing) * 10) (h-10).
 */
class MobileMenuLogoTest extends AlochokTestCase
{
    public function test_header_and_footer_logo_sizes_are_exact(): void
    {
        $html = $this->get(route('home'))->assertOk()->getContent();

        // Header logo: h-8 = calc(var(--spacing) * 8), no xl upsizing.
        $this->assertMatchesRegularExpression(
            '/images\/logo\.png"[^>]*class="h-8 w-auto"/',
            $html
        );
        $this->assertStringNotContainsString('xl:h-10', $html);

        // Footer logo: h-10 = calc(var(--spacing) * 10).
        $this->assertMatchesRegularExpression(
            '/images\/logo-light\.png"[^>]*class="h-10 w-auto"/',
            $html
        );
    }

    public function test_guest_mobile_menu_markup_and_actions(): void
    {
        $html = $this->get(route('home'))->assertOk()->getContent();

        $this->assertStringContainsString('data-nav-toggle', $html);
        $this->assertStringContainsString('aria-controls="mobile-nav"', $html);
        $this->assertStringContainsString('aria-expanded="false"', $html);
        $this->assertStringContainsString('id="mobile-nav"', $html);
        $this->assertStringContainsString('data-mobile-nav', $html);
        $this->assertStringContainsString('data-mobile-nav-backdrop', $html);
        $this->assertStringContainsString('mobile-nav-inner', $html);

        // Guest login/register reachable inside the mobile menu,
        // and the header register button hides on very small
        // screens so logo + login + hamburger never overflow.
        $menuStart = strpos($html, 'id="mobile-nav"');
        $menu = substr($html, $menuStart, strpos($html, '</header>') - $menuStart);
        $this->assertStringContainsString(route('login'), $menu);
        $this->assertStringContainsString(route('register'), $menu);
        $this->assertStringContainsString('btn-primary btn-sm hidden sm:inline-flex', $html);
    }

    public function test_logged_in_mobile_menu_has_dashboard_chat_notifications_logout(): void
    {
        $organiser = $this->organiser();

        $html = $this->actingAs($organiser)->get(route('home'))
            ->assertOk()->getContent();

        $menuStart = strpos($html, 'id="mobile-nav"');
        $menu = substr($html, $menuStart, strpos($html, '</header>') - $menuStart);
        $this->assertStringContainsString(route('organiser.dashboard'), $menu);
        $this->assertStringContainsString(route('chat.index'), $menu);
        $this->assertStringContainsString(route('notifications.index'), $menu);
        $this->assertStringContainsString(route('logout'), $menu);

        // Header notification/logout buttons hide below sm (they
        // live in the menu there) so the bar cannot overflow.
        $this->assertStringContainsString('btn-outline btn-sm hidden sm:inline-flex', $html);
    }

    public function test_dashboard_mobile_drawer_markup_intact(): void
    {
        $speaker = $this->publishedSpeaker();

        $this->actingAs($speaker->user)->get(route('speaker.dashboard'))
            ->assertOk()
            ->assertSee('data-dashboard-open', false)
            ->assertSee('aria-controls="dashboard-sidebar"', false)
            ->assertSee('data-dashboard-overlay', false)
            ->assertSee('data-dashboard-close', false);
    }
}
