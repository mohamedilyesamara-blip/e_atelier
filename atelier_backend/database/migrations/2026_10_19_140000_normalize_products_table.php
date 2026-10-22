<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        if (Schema::hasColumn('products', 'name') && ! Schema::hasColumn('products', 'title')) {
            Schema::table('products', function (Blueprint $table) {
                $table->renameColumn('name', 'title');
            });
        }

        if (Schema::hasColumn('products', 'image') && ! Schema::hasColumn('products', 'images')) {
            Schema::table('products', function (Blueprint $table) {
                $table->renameColumn('image', 'images');
            });
        }

        if (Schema::hasColumn('products', 'slug')) {
            Schema::table('products', function (Blueprint $table) {
                $table->dropUnique('products_slug_unique');
                $table->dropColumn('slug');
            });
        }

        $legacyColumns = array_values(array_filter(
            ['stock', 'is_active'],
            fn (string $column): bool => Schema::hasColumn('products', $column),
        ));

        if ($legacyColumns !== []) {
            Schema::table('products', function (Blueprint $table) use ($legacyColumns) {
                $table->dropColumn($legacyColumns);
            });
        }
    }

    public function down(): void
    {
        // Product stock is now stored per size/color variant and cannot be safely restored.
    }
};
