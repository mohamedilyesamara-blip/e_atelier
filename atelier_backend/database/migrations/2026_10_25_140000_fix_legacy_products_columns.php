<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    /**
     * Databases created from an early version of the products migration have a required
     * description and a whole-number price. The admin form treats the description as
     * optional and prices can have cents, so both columns are brought in line with
     * create_products_table. On a database that already matches, nothing changes.
     */
    public function up(): void
    {
        Schema::table('products', function (Blueprint $table) {
            $table->text('description')->nullable()->change();
            $table->decimal('price', 10, 2)->change();
        });
    }

    public function down(): void
    {
        // The legacy column types were never part of this project's migrations.
    }
};
