<?php

namespace App\Support;

use Illuminate\Support\Facades\Storage;
use Intervention\Image\ImageManager;
use Throwable;

/**
 * Photos uploaded from the dashboard are kept as sent ("products/abc.jpg") and resized into WebP
 * copies next to them ("products/abc-sm.webp"), one per size the shop displays. The original is only
 * kept to rebuild the copies if the sizes change (`php artisan images:regenerate`).
 */
class ImageVariants
{
    /**
     * Every size name a copy can have, so deleting a photo removes all of them.
     */
    public const SIZES = ['sm', 'md', 'lg'];

    private const QUALITY = 80;

    /**
     * A decoded photo takes about 4 bytes per pixel: ~50 MB for 12 Mpx, ~200 MB for 48 Mpx.
     */
    private const MEMORY_LIMIT = '512M';

    /**
     * Creates the missing copies (all of them with `$force`). Photos are never enlarged, and turned
     * upright from their EXIF orientation, which the WebP copies don't keep.
     *
     * @param  array<string, int>  $sizes  Width of each size, in pixels.
     */
    public static function generate(string $path, array $sizes, bool $force = false): void
    {
        $disk = Storage::disk('public');

        $missing = $force ? $sizes : array_filter(
            $sizes,
            fn (string $size): bool => ! $disk->exists(self::path($path, $size)),
            ARRAY_FILTER_USE_KEY,
        );

        if ($missing === [] || ! $disk->exists($path)) {
            return;
        }

        // From the largest size down, each copy being resized from the previous one.
        arsort($sizes);
        self::raiseMemoryLimit();

        try {
            $image = ImageManager::gd()->read($disk->get($path));

            foreach ($sizes as $size => $width) {
                $image->scaleDown(width: $width);

                if (isset($missing[$size])) {
                    $disk->put(self::path($path, $size), (string) $image->toWebp(self::QUALITY));
                }
            }
        } catch (Throwable $exception) {
            // An unreadable photo keeps being served as uploaded.
            report($exception);
        }
    }

    /**
     * Deletes the photo and its copies.
     */
    public static function delete(string $path): void
    {
        Storage::disk('public')->delete([
            $path,
            ...array_map(fn (string $size): string => self::path($path, $size), self::SIZES),
        ]);
    }

    /**
     * Public URL of each size, or of the original while its copy doesn't exist.
     *
     * @param  list<string>  $sizes
     * @return array<string, string>
     */
    public static function urls(string $path, array $sizes): array
    {
        $disk = Storage::disk('public');
        $urls = [];

        foreach ($sizes as $size) {
            $copy = self::path($path, $size);
            $urls[$size] = PublicStorage::url($disk->exists($copy) ? $copy : $path);
        }

        return $urls;
    }

    private static function raiseMemoryLimit(): void
    {
        $limit = (string) ini_get('memory_limit');

        if ($limit !== '-1' && ini_parse_quantity($limit) < ini_parse_quantity(self::MEMORY_LIMIT)) {
            ini_set('memory_limit', self::MEMORY_LIMIT);
        }
    }

    public static function path(string $path, string $size): string
    {
        $info = pathinfo($path);
        $directory = $info['dirname'] === '.' ? '' : $info['dirname'].'/';

        return $directory.$info['filename'].'-'.$size.'.webp';
    }
}
