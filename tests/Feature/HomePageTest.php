<?php

namespace Tests\Feature;

class HomePageTest extends AlochokTestCase
{
    public function test_home_page_loads_for_guests(): void
    {
        $response = $this->get(route('home'));
        $response->assertOk();
        $response->assertSee('আলোচক');
    }

    public function test_home_page_lists_verified_speakers(): void
    {
        $speaker = $this->publishedSpeaker(['name' => 'পরীক্ষা বক্তা']);
        $response = $this->get(route('home'));
        $response->assertOk();
        $response->assertSee($speaker->name);
    }

    public function test_public_pages_load(): void
    {
        $this->get(route('about'))->assertOk();
        $this->get(route('privacy.show'))->assertOk();
        $this->get(route('terms.show'))->assertOk();
        $this->get(route('how_verification_works'))->assertOk();
        $this->get(route('contact'))->assertOk();
        $this->get(route('sitemap'))->assertOk();
    }
}
