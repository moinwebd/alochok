<?php

namespace Tests\Feature;

use Illuminate\Support\Facades\Storage;

class SpeakerShareOgTest extends AlochokTestCase
{
    public function test_profile_has_facebook_and_whatsapp_share_buttons(): void
    {
        $speaker = $this->publishedSpeaker();
        $url = route('speakers.show', $speaker->slug);

        $this->get($url)
            ->assertOk()
            ->assertSee('https://www.facebook.com/sharer/sharer.php?u='.urlencode($url), false)
            ->assertSee('https://wa.me/?text='.urlencode($speaker->name.' — আলোচকে যাচাইকৃত বক্তার প্রোফাইল, ডেমো ও শিডিউল দেখুন: '.$url), false);
    }

    public function test_profile_og_tags_point_to_branded_image(): void
    {
        $speaker = $this->publishedSpeaker();

        $this->get(route('speakers.show', $speaker->slug))
            ->assertOk()
            ->assertSee('<meta property="og:image" content="'.route('speakers.og', $speaker->slug).'">', false)
            ->assertSee('<meta property="og:title" content="'.$speaker->name.' — যাচাইকৃত বক্তা | আলোচক">', false)
            ->assertSee('<meta name="twitter:card" content="summary_large_image">', false);
    }

    public function test_og_image_is_generated_1200x630_jpeg_with_photo(): void
    {
        Storage::fake('public');
        // A real JPEG on the public disk as the speaker photo.
        $photo = imagecreatetruecolor(400, 400);
        imagefilledrectangle($photo, 0, 0, 400, 400, imagecolorallocate($photo, 200, 160, 90));
        ob_start();
        imagejpeg($photo);
        Storage::disk('public')->put('speakers/test/photo.jpg', ob_get_clean());
        imagedestroy($photo);

        $speaker = $this->publishedSpeaker(['photo_path' => 'speakers/test/photo.jpg']);

        $response = $this->get(route('speakers.og', $speaker->slug));
        $response->assertOk();
        $this->assertSame('image/jpeg', $response->headers->get('Content-Type'));

        $generated = collect(Storage::disk('public')->files('og'))
            ->first(fn ($f) => str_starts_with(basename($f), "speaker-{$speaker->id}-"));
        $this->assertNotNull($generated);
        $size = getimagesizefromstring(Storage::disk('public')->get($generated));
        $this->assertSame([1200, 630], [$size[0], $size[1]]);
    }

    public function test_og_image_without_photo_still_renders_brand_card(): void
    {
        Storage::fake('public');
        $speaker = $this->publishedSpeaker(['photo_path' => null]);

        $this->get(route('speakers.og', $speaker->slug))->assertOk();
        $this->assertNotEmpty(Storage::disk('public')->files('og'));
    }

    public function test_og_image_hidden_for_unverified_speaker(): void
    {
        $speaker = $this->publishedSpeaker(['verified' => false]);

        $this->get(route('speakers.og', $speaker->slug))->assertNotFound();
    }
}
