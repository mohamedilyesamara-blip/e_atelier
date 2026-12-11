<?php

use App\Enums\OrderStatus;
use App\Models\Banner;
use App\Models\Category;
use App\Models\Order;
use App\Models\Product;
use App\Models\ProductCollection;
use App\Models\Testimonial;
use App\Models\Wilaya;
use App\Support\HomePage;
use Carbon\CarbonInterface;
use Database\Seeders\HomepageSeeder;
use Database\Seeders\ProductSeeder;
use Illuminate\Support\Facades\Cache;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Storage;

function recordSale(Product $product, int $quantity, OrderStatus $status = OrderStatus::Delivered, ?CarbonInterface $placedAt = null): Order
{
    $order = new Order([
        'status' => $status,
        'first_name' => 'Amina',
        'last_name' => 'Benali',
        'phone' => '0555123456',
        'address' => '12 rue Didouche Mourad, Alger',
        'total' => $product->price * $quantity,
    ]);
    $order->created_at = $placedAt ?? now();
    $order->save();

    $order->items()->create([
        'product_id' => $product->id,
        'title' => $product->title,
        'size' => 'M',
        'color' => 'Noir',
        'unit_price' => $product->price,
        'quantity' => $quantity,
        'line_total' => $product->price * $quantity,
    ]);

    return $order;
}

/**
 * @return list<int>
 */
function homeIds(string $section): array
{
    return array_column(test()->getJson('/api/home')->assertOk()->json($section), 'id');
}

it('returns every homepage section, empty while nothing is set up', function () {
    $this->getJson('/api/home')
        ->assertOk()
        ->assertExactJson([
            'banners' => [],
            'featured' => [],
            'collections' => [],
            'on_sale' => [],
            'new_arrivals' => [],
            'popular' => [],
            'testimonials' => [],
        ]);
});

it('shows the visible banners in carousel order', function () {
    $second = Banner::create([
        'image' => 'banners/promo.jpg',
        'title' => 'Jusqu’à -30 %',
        'link_url' => '/shop?promo=1',
        'link_label' => 'Voir les promos',
        'position' => 2,
        'ends_at' => now()->addWeek(),
    ]);
    $first = Banner::create(['image' => 'banners/collection.jpg', 'position' => 1]);
    Banner::create(['image' => 'banners/off.jpg', 'is_active' => false]);
    Banner::create(['image' => 'banners/later.jpg', 'starts_at' => now()->addDay()]);
    Banner::create(['image' => 'banners/over.jpg', 'ends_at' => now()->subMinute()]);

    $this->getJson('/api/home')
        ->assertOk()
        ->assertJsonCount(2, 'banners')
        ->assertJsonPath('banners.0.id', $first->id)
        ->assertJsonPath('banners.1', [
            'id' => $second->id,
            'title' => 'Jusqu’à -30 %',
            'subtitle' => null,
            'image_alt' => null,
            'image_url' => '/storage/banners/promo.jpg',
            'link_url' => '/shop?promo=1',
            'link_label' => 'Voir les promos',
        ]);
});

it('keeps a banner but drops its link to a collection that was deleted or hidden', function () {
    $boheme = ProductCollection::create(['title' => 'Esprit bohème']);
    $fetes = ProductCollection::create(['title' => 'Fêtes et mariages']);
    Banner::create(['image' => 'banners/a.jpg', 'link_url' => '/collections/esprit-boheme', 'position' => 1]);
    Banner::create(['image' => 'banners/b.jpg', 'link_url' => '/collections/fetes-et-mariages', 'position' => 2]);
    Banner::create(['image' => 'banners/c.jpg', 'link_url' => '/shop?promo=1', 'position' => 3]);

    expect(array_column($this->getJson('/api/home')->json('banners'), 'link_url'))
        ->toBe(['/collections/esprit-boheme', '/collections/fetes-et-mariages', '/shop?promo=1']);

    $boheme->delete();
    $fetes->update(['is_active' => false]);

    expect(array_column($this->getJson('/api/home')->json('banners'), 'link_url'))
        ->toBe([null, null, '/shop?promo=1']);
});

it('lists up to 8 featured products in the chosen order', function () {
    $robes = Category::where('slug', 'robes')->firstOrFail();
    $second = Product::factory()->inStock()->featured(2)->create();
    $first = Product::factory()->inStock()->featured(1)->create([
        'title' => 'Robe longue en lin',
        'price' => 8500,
        'category_id' => $robes->id,
        'images' => '["/storage/products/lin.jpg"]',
    ]);
    Product::factory()->inStock()->featured()->count(8)->create();
    Product::factory()->inStock()->create();

    $response = $this->getJson('/api/home')
        ->assertOk()
        ->assertJsonCount(8, 'featured')
        ->assertJsonPath('featured.0.id', $first->id)
        ->assertJsonPath('featured.1.id', $second->id)
        ->assertJsonPath('featured.0.title', 'Robe longue en lin')
        ->assertJsonPath('featured.0.price', '8500.00')
        ->assertJsonPath('featured.0.current_price', '8500.00')
        ->assertJsonPath('featured.0.is_on_sale', false)
        ->assertJsonPath('featured.0.discount_percent', null)
        ->assertJsonPath('featured.0.sale_ends_at', null)
        ->assertJsonPath('featured.0.images', '["/storage/products/lin.jpg"]')
        ->assertJsonPath('featured.0.photos', [['sm' => '/storage/products/lin.jpg', 'md' => '/storage/products/lin.jpg', 'lg' => '/storage/products/lin.jpg']])
        ->assertJsonPath('featured.0.category', ['id' => $robes->id, 'name' => 'Robes', 'slug' => 'robes']);

    expect(array_keys($response->json('featured.0')))->toEqualCanonicalizing([
        'id', 'title', 'description', 'price', 'current_price', 'is_on_sale', 'discount_percent', 'sale_ends_at', 'images', 'photos', 'category',
    ]);
});

it('shows the running promotions, biggest discount first', function () {
    $minus10 = Product::factory()->inStock()->create(['price' => 10000, 'sale_price' => 9000]);
    $minus30 = Product::factory()->inStock()->create(['price' => 10000, 'sale_price' => 7000, 'sale_ends_at' => now()->addWeek()]);
    Product::factory()->inStock()->create(['price' => 10000, 'sale_price' => 8000, 'sale_starts_at' => now()->addDay()]);
    Product::factory()->inStock()->create(['price' => 10000, 'sale_price' => 8000, 'sale_ends_at' => now()->subMinute()]);
    Product::factory()->inStock()->create(['price' => 10000, 'sale_price' => 10000]);

    $this->getJson('/api/home')
        ->assertOk()
        ->assertJsonCount(2, 'on_sale')
        ->assertJsonPath('on_sale.0.id', $minus30->id)
        ->assertJsonPath('on_sale.0.price', '10000.00')
        ->assertJsonPath('on_sale.0.current_price', '7000.00')
        ->assertJsonPath('on_sale.0.is_on_sale', true)
        ->assertJsonPath('on_sale.0.discount_percent', 30)
        ->assertJsonPath('on_sale.0.sale_ends_at', $minus30->sale_ends_at->toJSON())
        ->assertJsonPath('on_sale.1.id', $minus10->id)
        ->assertJsonPath('on_sale.1.discount_percent', 10);
});

it('applies a promotion only between its start and end dates', function () {
    $product = Product::factory()->inStock()->create([
        'price' => 5000,
        'sale_price' => 4000,
        'sale_starts_at' => '2026-11-01 00:00:00',
        'sale_ends_at' => '2026-11-07 23:59:59',
    ]);

    $moments = [
        '2026-10-31 23:59:59' => false,
        '2026-11-01 00:00:00' => true,
        '2026-11-07 23:59:59' => true,
        '2026-11-08 00:00:00' => false,
    ];

    foreach ($moments as $moment => $onSale) {
        $this->travelTo($moment);

        expect($product->is_on_sale)->toBe($onSale, $moment)
            ->and($product->current_price)->toBe($onSale ? '4000.00' : '5000.00')
            ->and($product->discount_percent)->toBe($onSale ? 20 : null)
            ->and(Product::onSale()->exists())->toBe($onSale, $moment)
            // The cached homepage expires exactly when the promotion starts or ends.
            ->and(homeIds('on_sale'))->toBe($onSale ? [$product->id] : [], $moment);
    }
});

it('lists the 8 newest products first', function () {
    $products = Product::factory()->inStock()
        ->count(9)
        ->sequence(fn ($sequence) => ['created_at' => now()->subDays(9 - $sequence->index)])
        ->create();

    expect(homeIds('new_arrivals'))->toBe($products->reverse()->take(8)->pluck('id')->all());
});

it('ranks the best sellers of the last 30 days, ignoring cancelled orders', function () {
    [$top, $second, $cancelled, $old] = Product::factory()->inStock()->count(4)->create();

    recordSale($top, 2);
    recordSale($top, 2, OrderStatus::Processing);
    recordSale($second, 3);
    recordSale($cancelled, 10, OrderStatus::Cancelled);
    recordSale($old, 10, placedAt: now()->subDays(31));

    // Products that only sold in cancelled or older orders come after, as newest products.
    expect(homeIds('popular'))->toBe([$top->id, $second->id, $old->id, $cancelled->id]);
});

it('tops up the best sellers with products shown nowhere else first, then featured and new ones', function () {
    $others = Product::factory()->inStock()->count(6)->create(['created_at' => now()->subDays(10)]);
    $bestSeller = Product::factory()->inStock()->featured(1)->create(['created_at' => now()->subDays(5)]);
    $featured = Product::factory()->inStock()->featured(2)->create(['created_at' => now()->subDays(4)]);
    $older = Product::factory()->inStock()->create(['created_at' => now()->subDays(3)]);
    $newest = Product::factory()->inStock()->create(['created_at' => now()->subDay()]);
    recordSale($bestSeller, 1);

    // The 8 newest are already in « Nouveautés »: only the 2 oldest products appear in no other section.
    expect(homeIds('new_arrivals'))->not->toContain($others[0]->id, $others[1]->id)
        ->and(homeIds('popular'))->toBe([
            $bestSeller->id,
            $others[1]->id,
            $others[0]->id,
            $featured->id,
            $newest->id,
            $older->id,
            $others[5]->id,
            $others[4]->id,
        ]);
});

it('shows up to 4 active collections chosen for the homepage', function () {
    ProductCollection::create(['title' => 'Fêtes et mariages', 'image' => 'collections/fetes.jpg', 'position' => 2]);
    ProductCollection::create(['title' => 'Esprit bohème', 'position' => 1]);
    ProductCollection::create(['title' => 'Archivée', 'is_active' => false]);
    ProductCollection::create(['title' => 'Page seulement', 'show_on_home' => false]);
    foreach (['Basiques', 'Bureau', 'Plage'] as $index => $title) {
        ProductCollection::create(['title' => $title, 'position' => $index + 3]);
    }
    $dress = Product::factory()->inStock()->create();
    ProductCollection::all()->each(fn (ProductCollection $collection) => $collection->products()->attach($dress));
    // A collection without articles is never presented.
    ProductCollection::create(['title' => 'Encore vide', 'position' => 0]);

    $response = $this->getJson('/api/home')
        ->assertOk()
        ->assertJsonPath('collections.1', [
            'id' => ProductCollection::where('slug', 'fetes-et-mariages')->value('id'),
            'title' => 'Fêtes et mariages',
            'slug' => 'fetes-et-mariages',
            'description' => null,
            'image_urls' => ['md' => '/storage/collections/fetes.jpg', 'lg' => '/storage/collections/fetes.jpg'],
        ]);

    expect(array_column($response->json('collections'), 'slug'))->toBe(['esprit-boheme', 'fetes-et-mariages', 'basiques', 'bureau']);
});

it('shows up to 9 published customer reviews in order', function () {
    $dress = Product::factory()->inStock()->create(['title' => 'Robe longue en lin']);
    Testimonial::create(['author_name' => 'Sarah', 'content' => 'Livraison rapide.', 'position' => 2]);
    $amina = Testimonial::create([
        'author_name' => 'Amina',
        'author_city' => 'Alger',
        'content' => 'Superbe robe, très bien coupée.',
        'rating' => 4,
        'photo' => 'testimonials/amina.jpg',
        'product_id' => $dress->id,
        'position' => 1,
    ]);
    Testimonial::create(['author_name' => 'Brouillon', 'content' => 'Pas encore relu.', 'is_published' => false]);
    foreach (range(1, 8) as $index) {
        Testimonial::create(['author_name' => "Cliente {$index}", 'content' => 'Très satisfaite.', 'position' => 3]);
    }

    $this->getJson('/api/home')
        ->assertOk()
        ->assertJsonCount(9, 'testimonials')
        ->assertJsonPath('testimonials.0', [
            'id' => $amina->id,
            'author_name' => 'Amina',
            'author_city' => 'Alger',
            'content' => 'Superbe robe, très bien coupée.',
            'rating' => 4,
            'photo_url' => '/storage/testimonials/amina.jpg',
            'product' => ['id' => $dress->id, 'title' => 'Robe longue en lin'],
        ])
        ->assertJsonPath('testimonials.1.author_name', 'Sarah')
        ->assertJsonPath('testimonials.1.rating', 5)
        ->assertJsonPath('testimonials.1.photo_url', null)
        ->assertJsonPath('testimonials.1.product', null);
});

it('serves the homepage from the cache until something shown on it changes', function () {
    expect(homeIds('featured'))->toBe([]);

    // Written without model events: the cached homepage is kept.
    $id = DB::table('products')->insertGetId(['title' => 'Robe', 'price' => 5000, 'is_featured' => true, 'created_at' => now(), 'updated_at' => now()]);
    DB::table('product_variants')->insert(['product_id' => $id, 'size' => 'M', 'color' => 'Noir', 'stock' => 3, 'created_at' => now(), 'updated_at' => now()]);
    expect(homeIds('featured'))->toBe([]);

    $product = Product::factory()->inStock()->featured()->create();
    expect(homeIds('featured'))->toHaveCount(2);

    $product->update(['is_featured' => false]);
    expect(homeIds('featured'))->toHaveCount(1);

    // And without any change, the cache only lasts 10 minutes.
    DB::table('products')->update(['is_featured' => false]);
    $this->travel(9)->minutes();
    expect(homeIds('featured'))->toHaveCount(1);
    $this->travel(2)->minutes();
    expect(homeIds('featured'))->toBe([]);
});

it('refreshes the homepage when the dashboard changes its content', function () {
    $category = Category::where('slug', 'robes')->firstOrFail();
    Product::factory()->inStock()->featured()->create(['category_id' => $category->id]);
    $this->getJson('/api/home')->assertJsonPath('featured.0.category.name', 'Robes');

    $category->update(['name' => 'Robes de soirée']);
    $this->getJson('/api/home')->assertJsonPath('featured.0.category.name', 'Robes de soirée');

    $banner = Banner::create(['image' => 'banners/a.jpg']);
    $collection = ProductCollection::create(['title' => 'Esprit bohème']);
    $collection->products()->attach(Product::query()->value('id'));
    $testimonial = Testimonial::create(['author_name' => 'Amina', 'content' => 'Parfait.']);
    $this->getJson('/api/home')
        ->assertJsonCount(1, 'banners')
        ->assertJsonCount(1, 'collections')
        ->assertJsonCount(1, 'testimonials');

    $banner->delete();
    $collection->update(['show_on_home' => false]);
    $testimonial->update(['is_published' => false]);
    $this->getJson('/api/home')
        ->assertJsonCount(0, 'banners')
        ->assertJsonCount(0, 'collections')
        ->assertJsonCount(0, 'testimonials');
});

it('updates the best sellers when an order is placed or cancelled', function () {
    $dress = Product::factory()->inStock()->create(['created_at' => now()->subDays(2)]);
    $skirt = Product::factory()->create(['created_at' => now()->subDay()]);
    $variant = $skirt->variants()->create(['size' => 'M', 'color' => 'Noir', 'stock' => 5]);
    recordSale($dress, 1);
    expect(homeIds('popular'))->toBe([$dress->id, $skirt->id]);

    $this->postJson('/api/orders', [
        'first_name' => 'Sarah',
        'last_name' => 'Kaci',
        'phone' => '0661234567',
        'wilaya_id' => Wilaya::where('code', 31)->value('id'),
        'commune' => 'Oran',
        'address' => '5 boulevard de la Soummam',
        'items' => [['variant_id' => $variant->id, 'quantity' => 2]],
    ])->assertCreated();
    expect(homeIds('popular'))->toBe([$skirt->id, $dress->id]);

    Order::latest('id')->first()->transitionTo(OrderStatus::Cancelled);
    expect(homeIds('popular'))->toBe([$dress->id, $skirt->id]);
});

it('leaves sold-out products off the homepage until they are restocked', function () {
    $soldOut = Product::factory()->inStock(0)->featured()->create(['price' => 10000, 'sale_price' => 8000]);
    Product::factory()->featured()->create(); // no size or colour: it cannot be ordered either
    recordSale($soldOut, 3);
    $available = Product::factory()->inStock()->featured()->create();

    foreach (['featured', 'on_sale', 'new_arrivals', 'popular'] as $section) {
        expect(homeIds($section))->not->toContain($soldOut->id);
    }
    expect(homeIds('featured'))->toBe([$available->id]);

    $soldOut->variants()->first()->update(['stock' => 2]);
    expect(homeIds('on_sale'))->toBe([$soldOut->id])
        ->and(homeIds('popular'))->toContain($soldOut->id);
});

it('stores a page read before a change under a version nobody reads any more', function () {
    $product = Product::factory()->inStock()->featured()->create();
    $before = HomePage::data();

    // Same as a visit that read the old content and stores it after the change cleared the cache.
    $staleKey = 'home-page:'.Cache::get('home-page-version');
    $product->update(['is_featured' => false]);
    Cache::put($staleKey, $before, now()->addMinutes(10));

    expect(homeIds('featured'))->toBe([]);
});

it('gives the text written on a banner image to screen readers', function () {
    Banner::create(['image' => 'banners/soldes.jpg', 'image_alt' => 'Soldes d’été : jusqu’à -50 %']);

    $this->getJson('/api/home')->assertJsonPath('banners.0.image_alt', 'Soldes d’été : jusqu’à -50 %');
});

it('seeds a complete demo homepage without duplicating it', function () {
    Storage::fake('public');
    app(ProductSeeder::class)->run();
    app(HomepageSeeder::class)->run();
    app(HomepageSeeder::class)->run();

    expect(Banner::count())->toBe(2)
        ->and(ProductCollection::count())->toBe(2)
        ->and(Testimonial::count())->toBe(5)
        ->and(Product::where('is_featured', true)->count())->toBe(6)
        ->and(Product::onSale()->count())->toBe(3);

    Storage::disk('public')->assertExists([
        'banners/demo/cover1.jpg',
        'banners/demo/cover2.jpg',
        'collections/demo/cover3.jpg',
        'testimonials/demo/temoin1.jpg',
    ]);

    $this->getJson('/api/home')
        ->assertOk()
        ->assertJsonCount(2, 'banners')
        ->assertJsonCount(6, 'featured')
        ->assertJsonCount(2, 'collections')
        ->assertJsonCount(3, 'on_sale')
        ->assertJsonCount(8, 'new_arrivals')
        ->assertJsonCount(8, 'popular')
        ->assertJsonCount(5, 'testimonials')
        ->assertJsonPath('banners.0.link_url', '/shop');

    $this->getJson('/api/collections/esprit-boheme')->assertOk()->assertJsonCount(12, 'products');
});
