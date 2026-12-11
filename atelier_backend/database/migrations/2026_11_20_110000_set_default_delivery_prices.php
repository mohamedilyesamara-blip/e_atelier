<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Support\Facades\DB;

return new class extends Migration
{
    /**
     * Starting delivery prices (DA) by wilaya code. Every wilaya not listed costs DEFAULT_PRICE.
     * They can then be changed from the dashboard (Livraison).
     */
    private const PRICES = [
        16 => 400, // Alger
        // Hauts plateaux and north of the Sahara.
        8 => 850, 32 => 850, 17 => 850, 30 => 850, 45 => 850, 7 => 850, 47 => 850, 3 => 850, 39 => 850,
        // Far south.
        49 => 1200, 53 => 1200, 33 => 1200, 11 => 1200, 1 => 1200,
    ];

    private const DEFAULT_PRICE = 700;

    /**
     * Only wilayas without a price yet: a price already set in the dashboard is kept.
     */
    public function up(): void
    {
        $unpriced = DB::table('wilayas')->whereNull('delivery_price');

        foreach (self::PRICES as $code => $price) {
            (clone $unpriced)->where('code', $code)->update(['delivery_price' => $price, 'updated_at' => now()]);
        }

        (clone $unpriced)->update(['delivery_price' => self::DEFAULT_PRICE, 'updated_at' => now()]);
    }

    public function down(): void
    {
        // Prices may have been edited since: they are left as they are.
    }
};
