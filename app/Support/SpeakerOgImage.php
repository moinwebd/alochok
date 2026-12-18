<?php

namespace App\Support;

use App\Models\Speaker;
use Illuminate\Support\Facades\Storage;

/**
 * Branded 1200x630 Open Graph image for a speaker profile:
 * the speaker's photo beside the Alochok logo on deep emerald,
 * so a Facebook/WhatsApp share shows the person and the brand.
 *
 * Bengali text is deliberately not drawn with GD (no shaping and
 * no guaranteed Bengali font on the server); the logo image
 * carries the brand name, and og:title carries the speaker name.
 * Generated once and cached on the public disk; the cache key
 * changes when the photo or profile changes.
 */
class SpeakerOgImage
{
    public const WIDTH = 1200;

    public const HEIGHT = 630;

    /** Public-disk path of the cached image, generating it if needed. */
    public static function path(Speaker $speaker): string
    {
        $hash = substr(md5(implode('|', [
            $speaker->photo_path ?? '',
            $speaker->name,
            (string) $speaker->updated_at?->timestamp,
        ])), 0, 12);
        $path = "og/speaker-{$speaker->id}-{$hash}.jpg";

        if (! Storage::disk('public')->exists($path)) {
            self::generate($speaker, $path);
            // Drop stale versions for this speaker.
            foreach (Storage::disk('public')->files('og') as $file) {
                if (str_starts_with(basename($file), "speaker-{$speaker->id}-") && $file !== $path) {
                    Storage::disk('public')->delete($file);
                }
            }
        }

        return $path;
    }

    private static function generate(Speaker $speaker, string $path): void
    {
        $img = imagecreatetruecolor(self::WIDTH, self::HEIGHT);
        $emerald = imagecolorallocate($img, 0x12, 0x3D, 0x35);
        $emeraldLight = imagecolorallocate($img, 0x1B, 0x54, 0x48);
        $gold = imagecolorallocate($img, 0xC9, 0x96, 0x2C);
        $ivory = imagecolorallocate($img, 0xF7, 0xF3, 0xEA);
        imagefilledrectangle($img, 0, 0, self::WIDTH, self::HEIGHT, $emerald);
        // Soft panel behind the brand side and a gold base bar.
        imagefilledrectangle($img, 620, 0, self::WIDTH, self::HEIGHT, $emeraldLight);
        imagefilledrectangle($img, 0, self::HEIGHT - 14, self::WIDTH, self::HEIGHT, $gold);

        $photo = self::loadPhoto($speaker);
        if ($photo) {
            // Cover-crop the photo into a 500x500 rounded square.
            $size = 500;
            $x = 60;
            $y = (self::HEIGHT - $size) / 2 - 7;
            self::drawCover($img, $photo, $x, (int) $y, $size, $size);
            imagerectangle($img, $x, (int) $y, $x + $size - 1, (int) $y + $size - 1, $gold);
            imagedestroy($photo);
        }

        // Brand logo (light version) on the right panel.
        $logoPath = public_path('images/logo-light.png');
        $logo = is_file($logoPath) ? @imagecreatefrompng($logoPath) : false;
        if ($logo) {
            imagealphablending($img, true);
            $logoW = $photo ? 440 : 640;
            $logoH = (int) (imagesy($logo) * $logoW / imagesx($logo));
            $logoX = $photo ? 680 : (self::WIDTH - $logoW) / 2;
            $logoY = (self::HEIGHT - $logoH) / 2 - 40;
            imagecopyresampled($img, $logo, (int) $logoX, (int) $logoY, 0, 0, $logoW, $logoH, imagesx($logo), imagesy($logo));
            imagedestroy($logo);

            // Gold divider + domain under the logo.
            $divY = (int) $logoY + $logoH + 34;
            imagefilledrectangle($img, (int) $logoX + 4, $divY, (int) $logoX + 124, $divY + 5, $gold);
            self::drawDomain($img, (int) $logoX + 4, $divY + 26, $ivory);
        }

        ob_start();
        imagejpeg($img, null, 88);
        $jpeg = ob_get_clean();
        imagedestroy($img);

        Storage::disk('public')->put($path, $jpeg);
    }

    private static function loadPhoto(Speaker $speaker): \GdImage|false
    {
        if (! $speaker->photo_path || ! Storage::disk('public')->exists($speaker->photo_path)) {
            return false;
        }
        $binary = Storage::disk('public')->get($speaker->photo_path);

        return $binary ? @imagecreatefromstring($binary) : false;
    }

    private static function drawCover(\GdImage $canvas, \GdImage $photo, int $x, int $y, int $w, int $h): void
    {
        $srcW = imagesx($photo);
        $srcH = imagesy($photo);
        $scale = max($w / $srcW, $h / $srcH);
        $cropW = (int) ($w / $scale);
        $cropH = (int) ($h / $scale);
        $cropX = (int) (($srcW - $cropW) / 2);
        $cropY = (int) (($srcH - $cropH) / 2);
        imagecopyresampled($canvas, $photo, $x, $y, $cropX, $cropY, $w, $h, $cropW, $cropH);
    }

    private static function drawDomain(\GdImage $img, int $x, int $y, int $color): void
    {
        $text = 'alochok.com';
        foreach ([
            '/usr/share/fonts/truetype/dejavu/DejaVuSans-Bold.ttf',
            '/usr/share/fonts/truetype/liberation/LiberationSans-Bold.ttf',
            '/usr/share/fonts/truetype/noto/NotoSans-Bold.ttf',
        ] as $font) {
            if (is_file($font)) {
                imagettftext($img, 34, 0, $x, $y + 34, $color, $font, $text);

                return;
            }
        }
        imagestring($img, 5, $x, $y, $text, $color);
    }
}
