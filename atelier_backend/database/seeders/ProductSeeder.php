<?php

namespace Database\Seeders;

use App\Models\Category;
use App\Models\Product;
use Faker\Factory;
use Illuminate\Database\Seeder;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Storage;
use Illuminate\Support\Str;

class ProductSeeder extends Seeder
{
    private const TARGET_PRODUCTS = 100;

    /**
     * Create enough sample products to reach 100 and give products without
     * variants randomized size, color, and stock examples.
     */
    public function run(): void
    {
        $faker = Factory::create('fr_FR');
        $sizes = ['XS', 'S', 'M', 'L', 'XL', 'XXL', '34', '36', '38', '40', '42', '44', '46'];
        $colors = [
            'Noir' => '#000000',
            'Blanc' => '#FFFFFF',
            'Rouge' => '#D32F2F',
            'Bleu' => '#1976D2',
            'Vert' => '#388E3C',
            'Beige' => '#D7CCC8',
            'Rose' => '#E91E63',
            'Bordeaux' => '#800020',
            'Marron' => '#795548',
            'Gris' => '#757575',
        ];
        // Title prefix => category name.
        $categoryNames = [
            'Robe' => 'Robes',
            'Pantalon' => 'Pantalons',
            'Liquette' => 'Liquettes',
            'Jupe' => 'Jupes',
            'Chemisier' => 'Chemisiers',
            'Veste' => 'Vestes',
        ];

        DB::transaction(function () use ($faker, $sizes, $colors, $categoryNames): void {
            $categories = collect($categoryNames)->map(fn (string $name) => Category::firstOrCreate(
                ['slug' => Str::slug($name)],
                ['name' => $name, 'position' => array_search($name, array_values($categoryNames), true) + 1],
            ));

            Product::query()
                ->doesntHave('variants')
                ->get()
                ->each(fn (Product $product) => $this->createVariants($product, $sizes, $colors));

            $remaining = max(0, self::TARGET_PRODUCTS - Product::query()->count());

            for ($i = 0; $i < $remaining; $i++) {
                $prefix = $faker->randomElement(array_keys($categoryNames));

                $product = Product::create([
                    'category_id' => $categories[$prefix]->id,
                    'title' => $prefix.' '.$faker->words(
                        $faker->numberBetween(1, 3),
                        true,
                    ),
                    'description' => $faker->paragraph(),
                    'price' => $faker->numberBetween(200, 1200) * 10,
                    'images' => json_encode([
                        self::demoImageUrl('product'.$faker->numberBetween(1, 8).'.jpg'),
                    ], JSON_UNESCAPED_SLASHES),
                ]);

                $this->createVariants($product, $sizes, $colors);
            }
        });
    }

    /**
     * Copies a bundled demo image to the public disk (once) and returns its public URL.
     */
    public static function demoImageUrl(string $filename): string
    {
        return '/storage/'.self::demoImagePath($filename, 'products/demo');
    }

    /**
     * Copies a bundled demo image to the public disk (once) and returns its path on the disk.
     */
    public static function demoImagePath(string $filename, string $directory): string
    {
        $path = $directory.'/'.$filename;
        $source = database_path('seeders/images/'.$filename);
        $disk = Storage::disk('public');

        if (! $disk->exists($path) && is_file($source)) {
            $disk->put($path, file_get_contents($source));
        }

        return $path;
    }

    /**
     * @param  array<int, string>  $sizes
     * @param  array<string, string>  $colors
     */
    private function createVariants(Product $product, array $sizes, array $colors): void
    {
        $combinations = [];

        foreach ($sizes as $size) {
            foreach ($colors as $color => $colorCode) {
                $combinations[] = [
                    'size' => $size,
                    'color' => $color,
                    'color_code' => $colorCode,
                ];
            }
        }

        shuffle($combinations);

        $variantCount = random_int(3, 8);

        foreach (array_slice($combinations, 0, $variantCount) as $combination) {
            $product->variants()->create([
                ...$combination,
                'stock' => random_int(0, 30),
            ]);
        }
    }
}
