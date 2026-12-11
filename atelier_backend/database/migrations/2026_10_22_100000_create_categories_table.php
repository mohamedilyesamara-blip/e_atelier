<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;
use Illuminate\Support\Str;

return new class extends Migration
{
    /**
     * Default categories, keyed by the word product titles start with.
     *
     * @var array<string, string>
     */
    private const DEFAULT_CATEGORIES = [
        'robe' => 'Robes',
        'jupe' => 'Jupes',
        'pantalon' => 'Pantalons',
        'chemisier' => 'Chemisiers',
        'liquette' => 'Liquettes',
        'veste' => 'Vestes',
    ];

    public function up(): void
    {
        Schema::create('categories', function (Blueprint $table) {
            $table->id();
            $table->string('name', 100);
            $table->string('slug', 120)->unique();
            $table->text('description')->nullable();
            $table->unsignedSmallInteger('position')->default(0);
            $table->timestamps();
        });

        Schema::table('products', function (Blueprint $table) {
            $table->foreignId('category_id')
                ->nullable()
                ->after('id')
                ->constrained()
                ->nullOnDelete();
        });

        $this->seedDefaultCategories();
    }

    public function down(): void
    {
        Schema::table('products', function (Blueprint $table) {
            $table->dropConstrainedForeignId('category_id');
        });

        Schema::dropIfExists('categories');
    }

    /**
     * Creates the default categories and files existing products under them by title.
     */
    private function seedDefaultCategories(): void
    {
        $now = now();
        $position = 0;

        foreach (self::DEFAULT_CATEGORIES as $keyword => $name) {
            $categoryId = DB::table('categories')->insertGetId([
                'name' => $name,
                'slug' => Str::slug($name),
                'position' => ++$position,
                'created_at' => $now,
                'updated_at' => $now,
            ]);

            DB::table('products')
                ->whereNull('category_id')
                ->whereRaw('LOWER(title) LIKE ?', [$keyword.'%'])
                ->update(['category_id' => $categoryId]);
        }
    }
};
