<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::table('products', function (Blueprint $table) {
            // Promotion: the sale price only applies between the optional start and end dates.
            $table->decimal('sale_price', 10, 2)->nullable()->after('price');
            $table->dateTime('sale_starts_at')->nullable()->after('sale_price');
            $table->dateTime('sale_ends_at')->nullable()->after('sale_starts_at');

            // "Coups de cœur" shown on the homepage, in the order chosen by the shop.
            $table->boolean('is_featured')->default(false)->index()->after('images');
            $table->unsignedInteger('featured_position')->nullable()->after('is_featured');
        });
    }

    public function down(): void
    {
        Schema::table('products', function (Blueprint $table) {
            $table->dropIndex(['is_featured']);
            $table->dropColumn(['sale_price', 'sale_starts_at', 'sale_ends_at', 'is_featured', 'featured_position']);
        });
    }
};
