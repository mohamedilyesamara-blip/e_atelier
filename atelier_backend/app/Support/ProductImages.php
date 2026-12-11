<?php

namespace App\Support;

use Illuminate\Support\Str;
use JsonException;

/**
 * Products store their photos in the `images` column as a JSON list of public URLs
 * ("/storage/products/abc.jpg"), which the shop reads directly. The dashboard upload
 * field works with paths relative to the public disk ("products/abc.jpg").
 */
class ProductImages
{
    private const URL_PREFIX = '/storage/';

    /**
     * @return list<string> Public URLs, in display order.
     */
    public static function urls(?string $stored): array
    {
        $stored = trim((string) $stored);

        if ($stored === '') {
            return [];
        }

        // Throwing leaves json_last_error() alone: this runs while responses are being JSON-encoded.
        try {
            $decoded = json_decode($stored, true, flags: JSON_THROW_ON_ERROR);
        } catch (JsonException) {
            $decoded = null;
        }

        return array_values(array_filter(is_array($decoded) ? $decoded : [$stored], 'is_string'));
    }

    /**
     * The URL of each size of each photo, in display order. Photos outside the public disk
     * (bundled with the frontend) only exist in one size.
     *
     * @param  list<string>  $sizes
     * @return list<array<string, string>>
     */
    public static function photos(?string $stored, array $sizes): array
    {
        return array_map(
            fn (string $url): array => str_starts_with($url, self::URL_PREFIX)
                ? ImageVariants::urls(Str::after($url, self::URL_PREFIX), $sizes)
                : array_fill_keys($sizes, $url),
            self::urls($stored),
        );
    }

    /**
     * @return list<string> Paths on the public disk, for the upload field.
     */
    public static function toDiskPaths(?string $stored): array
    {
        return array_values(array_map(
            fn (string $url): string => Str::after($url, self::URL_PREFIX),
            array_filter(self::urls($stored), fn (string $url): bool => str_starts_with($url, self::URL_PREFIX)),
        ));
    }

    /**
     * @param  array<array-key, string>|string|null  $paths  Paths on the public disk.
     */
    public static function fromDiskPaths(array|string|null $paths): ?string
    {
        $urls = array_map(
            fn (string $path): string => self::URL_PREFIX.ltrim($path, '/'),
            array_values(array_filter((array) $paths)),
        );

        return $urls === [] ? null : json_encode($urls, JSON_UNESCAPED_SLASHES);
    }

    public static function firstDiskPath(?string $stored): ?string
    {
        return self::toDiskPaths($stored)[0] ?? null;
    }
}
