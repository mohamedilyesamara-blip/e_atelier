<?php

namespace Database\Seeders;

use App\Models\Product;
use Faker\Factory;
use Illuminate\Database\Seeder;
use Illuminate\Support\Facades\DB;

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
        $categories = ['Robe', 'Pantalon', 'Liquette', 'Jupe', 'Chemisier', 'Veste'];

        DB::transaction(function () use ($faker, $sizes, $colors, $categories): void {
            Product::query()
                ->doesntHave('variants')
                ->get()
                ->each(fn (Product $product) => $this->createVariants($product, $sizes, $colors));

            $remaining = max(0, self::TARGET_PRODUCTS - Product::query()->count());

            for ($i = 0; $i < $remaining; $i++) {
                $product = Product::create([
                    'title' => $faker->randomElement($categories).' '.$faker->words(
                        $faker->numberBetween(1, 3),
                        true,
                    ),
                    'description' => $faker->paragraph(),
                    'price' => $faker->numberBetween(200, 1200) * 10,
                    'images' => '/images/product'.$faker->numberBetween(1, 8).'.jpg',
                ]);

                $this->createVariants($product, $sizes, $colors);
            }
        });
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
