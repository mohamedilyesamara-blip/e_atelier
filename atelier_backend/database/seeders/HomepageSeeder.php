<?php

namespace Database\Seeders;

use App\Models\Banner;
use App\Models\Category;
use App\Models\Product;
use App\Models\ProductCollection;
use App\Models\Testimonial;
use App\Support\HomePage;
use Illuminate\Database\Seeder;
use Illuminate\Support\Arr;
use Illuminate\Support\Facades\DB;

/**
 * Fills the demo homepage: "coups de cœur", a few promotions, two collections, the carousel
 * and customer reviews. Running it again changes nothing, and what the shop has edited
 * from the dashboard is never overwritten.
 */
class HomepageSeeder extends Seeder
{
    public function run(): void
    {
        DB::transaction(function (): void {
            $this->featureProducts();
            $this->putProductsOnSale();
            $this->createCollections();
            $this->createBanners();
            $this->createTestimonials();
        });

        // DatabaseSeeder runs without model events, so the cached homepage is cleared here.
        HomePage::forget();
    }

    /**
     * The first article of each category becomes a "coup de cœur".
     */
    private function featureProducts(): void
    {
        if (Product::where('is_featured', true)->exists()) {
            return;
        }

        Category::orderBy('position')->get()->each(function (Category $category, int $index): void {
            $category->products()->orderBy('id')->first()?->update([
                'is_featured' => true,
                'featured_position' => $index + 1,
            ]);
        });
    }

    /**
     * Three articles at -30 %, -20 % and -15 % for the next three weeks.
     */
    private function putProductsOnSale(): void
    {
        if (Product::whereNotNull('sale_price')->exists()) {
            return;
        }

        $discounts = [30, 20, 15];

        Product::where('is_featured', false)
            ->orderByDesc('id')
            ->limit(count($discounts))
            ->get()
            ->each(fn (Product $product, int $index) => $product->update([
                // Rounded to 10 DA, like the regular prices.
                'sale_price' => round($product->price * (100 - $discounts[$index]) / 1000) * 10,
                'sale_starts_at' => now()->startOfDay(),
                'sale_ends_at' => now()->addWeeks(3)->endOfDay(),
            ]));
    }

    private function createCollections(): void
    {
        $collections = [
            [
                'slug' => 'esprit-boheme',
                'title' => 'Esprit bohème',
                'description' => 'Imprimés fleuris, matières légères et couleurs franches : des tenues fluides à porter de la ville à la plage.',
                'image' => ProductSeeder::demoImagePath('cover3.jpg', 'collections/demo'),
                'categories' => ['liquettes', 'jupes', 'pantalons', 'chemisiers'],
            ],
            [
                'slug' => 'fetes-et-mariages',
                'title' => 'Fêtes et mariages',
                'description' => 'Robes longues et vestes habillées pour briller à toutes les cérémonies.',
                'image' => ProductSeeder::demoImagePath('product6.jpg', 'collections/demo'),
                'categories' => ['robes', 'vestes'],
            ],
        ];

        foreach ($collections as $index => $collection) {
            $model = ProductCollection::firstOrCreate(
                ['slug' => $collection['slug']],
                [...Arr::except($collection, ['slug', 'categories']), 'position' => $index + 1],
            );

            if ($model->products()->doesntExist()) {
                $model->products()->attach(
                    Product::whereHas('category', fn ($query) => $query->whereIn('slug', $collection['categories']))
                        ->orderBy('id')
                        ->limit(12)
                        ->pluck('id')
                );
            }
        }
    }

    /**
     * The demo covers already carry their text, so the slides only need a link.
     */
    private function createBanners(): void
    {
        $banners = [
            ['image' => 'cover2.jpg', 'link_url' => '/shop', 'link_label' => 'Découvrir la boutique'],
            ['image' => 'cover1.jpg', 'link_url' => '/collections/esprit-boheme', 'link_label' => 'Voir la nouvelle collection'],
        ];

        foreach ($banners as $index => $banner) {
            Banner::firstOrCreate(
                ['image' => ProductSeeder::demoImagePath($banner['image'], 'banners/demo')],
                [...Arr::except($banner, 'image'), 'position' => $index + 1],
            );
        }
    }

    /**
     * Example reviews so the section can be seen: replace them with real customer reviews
     * from the dashboard before opening the shop.
     */
    private function createTestimonials(): void
    {
        $dress = Product::whereHas('category', fn ($query) => $query->where('slug', 'robes'))->orderBy('id')->first();

        $testimonials = [
            [
                'author_name' => 'Amina',
                'author_city' => 'Alger',
                'rating' => 5,
                'content' => 'Ma robe est arrivée très vite, exactement comme sur les photos. Le tissu est de belle qualité et la taille correspond parfaitement. Je recommande !',
                'photo' => ProductSeeder::demoImagePath('temoin1.jpg', 'testimonials/demo'),
                'product_id' => $dress?->id,
            ],
            [
                'author_name' => 'Sarah',
                'author_city' => 'Oran',
                'rating' => 5,
                'content' => 'C’est devenu ma boutique préférée pour trouver des pièces originales. Le paiement à la livraison est vraiment pratique.',
            ],
            [
                'author_name' => 'Lina',
                'author_city' => 'Constantine',
                'rating' => 4,
                'content' => 'Très contente de mon pantalon : la coupe est flatteuse et le tissu agréable à porter. J’attends déjà les nouveautés de l’hiver.',
            ],
            [
                'author_name' => 'Meriem',
                'author_city' => 'Annaba',
                'rating' => 5,
                'content' => 'Des tenues élégantes à des prix raisonnables. Je trouve toujours quelque chose pour les fêtes de famille et les mariages.',
            ],
            [
                'author_name' => 'Yasmine',
                'author_city' => 'Blida',
                'rating' => 5,
                'content' => 'Commande confirmée par téléphone, colis soigné et conforme à la description. Ma veste a reçu plein de compliments !',
            ],
        ];

        foreach ($testimonials as $index => $testimonial) {
            Testimonial::firstOrCreate(
                Arr::only($testimonial, ['author_name', 'content']),
                [...$testimonial, 'position' => $index + 1],
            );
        }
    }
}
