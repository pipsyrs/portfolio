<?php

namespace App\Support;

use Illuminate\Http\UploadedFile;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Storage;
use Illuminate\Support\Str;

/**
 * Stores validated uploads on the public disk; images are downscaled and re-encoded to WebP.
 * Inside a database transaction, replaced files are deleted only after the commit and new files
 * are deleted again on a rollback, so a failed save never loses or leaks a file.
 */
final class Uploads
{
    private const DISK = 'public';

    private const IMAGE_EXTENSIONS = ['webp', 'png', 'jpg', 'jpeg', 'gif'];

    public static function image(UploadedFile $file, string $dir, int $maxSize = 1600): string
    {
        $encoded = self::toWebp($file, $maxSize);
        if ($encoded === null) {
            return $file->store($dir, self::DISK);
        }

        $path = $dir.'/'.Str::uuid().'.webp';
        Storage::disk(self::DISK)->put($path, $encoded);

        return self::stored($path);
    }

    public static function file(UploadedFile $file, string $dir): string
    {
        return self::stored($file->store($dir, self::DISK));
    }

    /** Replace $old with a new upload; the previous file is removed once the save commits. */
    public static function replace(?string $old, string $new): string
    {
        self::deleteAfterSave($old);

        return $new;
    }

    /**
     * The stored path of a file column after a form save: the new upload, null when the file was
     * removed, otherwise unchanged. $store saves the upload and returns its path.
     *
     * @param  callable(UploadedFile): string  $store
     */
    public static function sync(?string $current, ?UploadedFile $upload, bool $remove, callable $store): ?string
    {
        if ($upload) {
            return self::replace($current, $store($upload));
        }
        if ($remove) {
            self::deleteAfterSave($current);

            return null;
        }

        return $current;
    }

    /** Deletes $path after the surrounding transaction commits (at once outside a transaction). */
    public static function deleteAfterSave(?string $path): void
    {
        if ($path) {
            DB::afterCommit(fn () => self::delete($path));
        }
    }

    public static function isImage(?string $path): bool
    {
        return in_array(strtolower(pathinfo((string) $path, PATHINFO_EXTENSION)), self::IMAGE_EXTENSIONS, true);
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

    /** A new file is removed again if the transaction it was stored in rolls back. */
    private static function stored(string $path): string
    {
        DB::afterRollBack(fn () => self::delete($path));

        return $path;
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
