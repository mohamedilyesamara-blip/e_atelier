<?php

namespace App\Support;

/**
 * Files uploaded from the dashboard are stored as paths on the public disk ("banners/abc.jpg")
 * and served to the shop under "/storage/".
 */
class PublicStorage
{
    public static function url(?string $path): ?string
    {
        return blank($path) ? null : '/storage/'.ltrim($path, '/');
    }
}
