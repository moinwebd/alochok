<?php

namespace Tests\Feature;

use App\Support\ImageUpload;
use Illuminate\Http\UploadedFile;
use Illuminate\Support\Facades\Storage;
use Illuminate\Validation\ValidationException;

/**
 * 12 Dec 2026 (Moin): speaker profile photos must be stored under
 * 200KB — big phone photos are compressed automatically instead of
 * rejected — and the English toggle/translation function is gone,
 * the site is Bengali-only.
 */
class PhotoCompressionAndLocaleTest extends AlochokTestCase
{
    /** A noisy 1600px JPEG, far over 200KB like a phone photo. */
    private function bigNoisyJpeg(): UploadedFile
    {
        $image = imagecreatetruecolor(1600, 1200);
        for ($i = 0; $i < 400000; $i++) {
            imagesetpixel($image, mt_rand(0, 1599), mt_rand(0, 1199), mt_rand(0, 16777215));
        }
        $path = tempnam(sys_get_temp_dir(), 'big').'.jpg';
        imagejpeg($image, $path, 95);
        imagedestroy($image);
        $this->assertGreaterThan(200 * 1024, filesize($path), 'fixture must start over 200KB');

        return new UploadedFile($path, 'phone-photo.jpg', 'image/jpeg', null, true);
    }

    public function test_large_profile_photo_is_stored_under_200kb(): void
    {
        Storage::fake('public');
        $speaker = $this->publishedSpeaker();

        $this->actingAs($speaker->user)
            ->post(route('speaker.profile.update'), ['photo' => $this->bigNoisyJpeg()])
            ->assertRedirect()->assertSessionHasNoErrors();

        $stored = $speaker->fresh()->photo_path;
        $this->assertNotNull($stored);
        Storage::disk('public')->assertExists($stored);
        $bytes = Storage::disk('public')->get($stored);
        $this->assertLessThan(200 * 1024, strlen($bytes));
        $info = getimagesizefromstring($bytes);
        $this->assertNotFalse($info);
        $this->assertLessThanOrEqual(800, max($info[0], $info[1]));
    }

    public function test_small_image_stays_valid_and_is_not_upscaled(): void
    {
        Storage::fake('public');
        $image = imagecreatetruecolor(200, 150);
        imagefill($image, 0, 0, imagecolorallocate($image, 18, 61, 53));
        $path = tempnam(sys_get_temp_dir(), 'small').'.png';
        imagepng($image, $path);
        imagedestroy($image);

        $stored = ImageUpload::storeUnder200Kb(
            new UploadedFile($path, 'small.png', 'image/png', null, true), 'speakers/1', 'photo', 800);

        $info = getimagesizefromstring(Storage::disk('public')->get($stored));
        $this->assertSame([200, 150], [$info[0], $info[1]]);
    }

    public function test_non_image_is_rejected_with_bengali_error(): void
    {
        Storage::fake('public');
        $speaker = $this->publishedSpeaker();
        $path = tempnam(sys_get_temp_dir(), 'notimage');
        file_put_contents($path, 'this is not an image');

        $this->actingAs($speaker->user)
            ->post(route('speaker.profile.update'), [
                'photo' => new UploadedFile($path, 'fake.jpg', 'image/jpeg', null, true),
            ])
            ->assertSessionHasErrors('photo');
        $this->assertNull($speaker->fresh()->photo_path);
    }

    public function test_corrupt_image_fails_cleanly_in_the_processor(): void
    {
        Storage::fake('public');
        $path = tempnam(sys_get_temp_dir(), 'corrupt').'.jpg';
        // Valid JPEG header, truncated body — passes sniffing, fails decode.
        file_put_contents($path, "\xFF\xD8\xFF\xE0".str_repeat("\x00", 64));

        $this->expectException(ValidationException::class);
        ImageUpload::storeUnder200Kb(
            new UploadedFile($path, 'corrupt.jpg', 'image/jpeg', null, true), 'speakers/1');
    }

    public function test_oversize_input_is_rejected_with_bengali_message(): void
    {
        Storage::fake('public');
        $speaker = $this->publishedSpeaker();

        $this->actingAs($speaker->user)
            ->post(route('speaker.profile.update'), [
                'photo' => UploadedFile::fake()->image('huge.jpg')->size(11 * 1024),
            ])
            ->assertSessionHasErrors(['photo' => 'প্রোফাইল ছবি সর্বোচ্চ ১০MB হতে পারে।']);
    }

    public function test_english_toggle_is_gone_and_bengali_is_forced(): void
    {
        // Even with a leftover English session/cookie, Bengali wins.
        $this->withSession(['locale' => 'en'])
            ->withCookie('locale', 'en')
            ->get(route('home'))
            ->assertOk()
            ->assertDontSee('>English</button>', false)
            ->assertDontSee('locale.switch', false);
        $this->assertSame('bn', app()->getLocale());

        $speaker = $this->publishedSpeaker();
        $this->actingAs($speaker->user)->get(route('speaker.dashboard'))
            ->assertOk()
            ->assertDontSee('>English</button>', false);
    }

    public function test_old_locale_switch_url_no_longer_works(): void
    {
        $this->post('/locale', ['locale' => 'en'])->assertNotFound();
        $this->assertSame('bn', app()->getLocale());
    }
}
