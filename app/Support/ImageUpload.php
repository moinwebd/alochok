<?php

namespace App\Support;

use Illuminate\Http\UploadedFile;
use Illuminate\Support\Facades\Storage;
use Illuminate\Support\Str;
use Illuminate\Validation\ValidationException;

/**
 * Stores an uploaded image guaranteed under a byte budget.
 *
 * Speakers upload phone photos that are usually far over 200KB, so
 * instead of rejecting them the image is resized (longest side capped,
 * never upscaled) and re-encoded as WebP, stepping quality — then
 * dimensions — down until the stored file fits the budget.
 */
class ImageUpload
{
    public const MAX_BYTES = 200 * 1024;

    /** Reject decompression bombs before GD decodes a single pixel. */
    public const MAX_DIMENSION_PX = 8000;

    public const MAX_PIXELS = 40_000_000; // 40 MP

    /**
     * @param  string  $field  form field name, for the Bengali error
     * @return string stored path on the public disk
     */
    public static function storeUnder200Kb(
        UploadedFile $file,
        string $directory,
        string $field = 'photo',
        int $maxDimension = 800,
    ): string {
        $path = $file->getRealPath();
        // Header-only size check FIRST: a tiny file can declare
        // enormous dimensions and exhaust memory inside GD.
        $info = $path ? @getimagesize($path) : false;
        if ($info !== false
            && ($info[0] > self::MAX_DIMENSION_PX || $info[1] > self::MAX_DIMENSION_PX
                || $info[0] * $info[1] > self::MAX_PIXELS)) {
            throw ValidationException::withMessages([
                $field => 'ছবিটি অনেক বড় — সর্বোচ্চ ৮০০০×৮০০০ পিক্সেলের ছবি দিন।',
            ]);
        }

        $image = match ($info[2] ?? null) {
            IMAGETYPE_JPEG => @imagecreatefromjpeg($path),
            IMAGETYPE_PNG => @imagecreatefrompng($path),
            IMAGETYPE_WEBP => @imagecreatefromwebp($path),
            default => false,
        };

        if ($image === false) {
            throw ValidationException::withMessages([
                $field => 'ছবিটি পড়া যায়নি — JPEG, PNG বা WebP ছবি দিন।',
            ]);
        }

        if (($info[2] ?? null) === IMAGETYPE_JPEG && function_exists('exif_read_data')) {
            $image = self::applyExifOrientation($image, $path);
        }

        $width = imagesx($image);
        $height = imagesy($image);
        $longest = max($width, $height);
        if ($longest > $maxDimension) {
            $scale = $maxDimension / $longest;
            $image = self::resize($image, (int) round($width * $scale), (int) round($height * $scale));
        }

        $bytes = self::encodeUnderBudget($image);
        imagedestroy($image);

        $stored = trim($directory, '/').'/'.Str::random(40).'.webp';
        Storage::disk('public')->put($stored, $bytes);

        return $stored;
    }

    private static function encodeUnderBudget(\GdImage $image): string
    {
        $current = $image;
        $owned = false;

        while (true) {
            foreach ([82, 72, 62, 52, 42, 32] as $quality) {
                ob_start();
                imagewebp($current, null, $quality);
                $bytes = (string) ob_get_clean();
                if (strlen($bytes) < self::MAX_BYTES) {
                    if ($owned) {
                        imagedestroy($current);
                    }

                    return $bytes;
                }
            }

            // Still too big at lowest quality: shrink and retry.
            $width = imagesx($current);
            $height = imagesy($current);
            if (max($width, $height) <= 160) {
                // Practically unreachable; return the smallest encode
                // rather than failing the whole profile save.
                ob_start();
                imagewebp($current, null, 25);
                $bytes = (string) ob_get_clean();
                if ($owned) {
                    imagedestroy($current);
                }

                return $bytes;
            }
            $smaller = self::resize($current, max(1, (int) ($width * 0.8)), max(1, (int) ($height * 0.8)));
            if ($owned) {
                imagedestroy($current);
            }
            $current = $smaller;
            $owned = true;
        }
    }

    private static function resize(\GdImage $image, int $width, int $height): \GdImage
    {
        $resized = imagecreatetruecolor($width, $height);
        // Preserve transparency (PNG/WebP logos) through the resize.
        imagealphablending($resized, false);
        imagesavealpha($resized, true);
        imagecopyresampled($resized, $image, 0, 0, 0, 0, $width, $height, imagesx($image), imagesy($image));

        return $resized;
    }

    private static function applyExifOrientation(\GdImage $image, string $path): \GdImage
    {
        $exif = @exif_read_data($path);
        $orientation = $exif['Orientation'] ?? 1;

        $rotated = match ($orientation) {
            3 => imagerotate($image, 180, 0),
            6 => imagerotate($image, -90, 0),
            8 => imagerotate($image, 90, 0),
            default => $image,
        };

        return $rotated === false ? $image : $rotated;
    }
}
