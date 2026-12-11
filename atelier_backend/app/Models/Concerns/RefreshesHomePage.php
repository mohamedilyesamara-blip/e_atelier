<?php

namespace App\Models\Concerns;

use App\Support\HomePage;

/**
 * For models shown on the shop homepage: any change clears its cached content.
 */
trait RefreshesHomePage
{
    protected static function bootRefreshesHomePage(): void
    {
        static::saved(fn () => HomePage::forget());
        static::deleted(fn () => HomePage::forget());
    }
}
