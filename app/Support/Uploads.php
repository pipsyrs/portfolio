<?php

namespace App\Support;

use Illuminate\Http\UploadedFile;
use Illuminate\Support\Facades\Storage;
use Illuminate\Support\Str;

/** Stores validated uploads on the public disk; images are downscaled and re-encoded to WebP. */
final class Uploads
{
    private const DISK = 'public';

    public static function image(UploadedFile $file, string $dir, int $maxSize = 1600): string
    {
        $encoded = self::toWebp($file, $maxSize);
        if ($encoded === null) {
            return $file->store($dir, self::DISK);
        }

        $path = $dir.'/'.Str::uuid().'.webp';
        Storage::disk(self::DISK)->put($path, $encoded);

        return $path;
    }

    public static function file(UploadedFile $file, string $dir): string
    {
        return $file->store($dir, self::DISK);
    }

    /** Replace $old with a new upload, removing the previous file. */
    public static function replace(?string $old, string $new): string
    {
        self::delete($old);

        return $new;
    }

    public static function delete(?string $path): void
    {
        if ($path) {
            Storage::disk(self::DISK)->delete($path);
        }
    }

    public static function url(?string $path): ?string
    {
        return $path ? Storage::disk(self::DISK)->url($path) : null;
    }

    private static function toWebp(UploadedFile $file, int $maxSize): ?string
    {
        if (! function_exists('imagewebp') || ! function_exists('imagecreatefromstring')) {
            return null;
        }

        $source = @imagecreatefromstring((string) file_get_contents($file->getRealPath()));
        if ($source === false) {
            return null;
        }

        $width = imagesx($source);
        $height = imagesy($source);
        $scale = min(1, $maxSize / max($width, $height));
        $image = $scale < 1 ? imagescale($source, (int) round($width * $scale), (int) round($height * $scale)) : $source;

        imagepalettetotruecolor($image);
        imagealphablending($image, false);
        imagesavealpha($image, true);

        ob_start();
        $ok = imagewebp($image, null, 82);
        $data = ob_get_clean();

        return $ok ? $data : null;
    }
}
