<?php

use Database\Seeders\ProductSeeder;
use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::table('users', function (Blueprint $table) {
            $table->boolean('is_admin')->default(false)->after('email');
        });

        // Several photos are now stored as a JSON list, which can exceed 255 characters.
        Schema::table('products', function (Blueprint $table) {
            $table->text('images')->nullable()->change();
        });

        $this->moveDemoImagesToStorage();
    }

    public function down(): void
    {
        Schema::table('users', function (Blueprint $table) {
            $table->dropColumn('is_admin');
        });
    }

    /**
     * Demo products pointed at images bundled with the frontend ("/images/product1.jpg").
     * Photos uploaded from the dashboard live in storage, so demo images are copied there
     * too and every product ends up with the same "/storage/..." JSON list format.
     */
    private function moveDemoImagesToStorage(): void
    {
        DB::table('products')
            ->where('images', 'like', '/images/%')
            ->orderBy('id')
            ->each(function (object $product): void {
                $filename = basename($product->images);

                DB::table('products')->where('id', $product->id)->update([
                    'images' => json_encode([ProductSeeder::demoImageUrl($filename)]),
                ]);
            });
    }
};
