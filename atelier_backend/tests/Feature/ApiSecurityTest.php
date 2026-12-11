<?php

use App\Models\Banner;
use App\Models\Category;
use App\Models\Product;
use App\Models\ProductCollection;
use App\Models\Testimonial;
use App\Models\User;
use Illuminate\Testing\TestResponse;

dataset('catalogue changes', [
    'create a product' => ['post', '/api/products'],
    'replace a product' => ['put', '/api/products/{product}'],
    'edit a product' => ['patch', '/api/products/{product}'],
    'delete a product' => ['delete', '/api/products/{product}'],
    'create a category' => ['post', '/api/categories'],
    'replace a category' => ['put', '/api/categories/{category}'],
    'edit a category' => ['patch', '/api/categories/{category}'],
    'delete a category' => ['delete', '/api/categories/{category}'],
]);

/**
 * Sends a catalogue change and checks that nothing was changed.
 */
function attemptCatalogueChange(string $method, string $uri): TestResponse
{
    $product = Product::create(['title' => 'Robe', 'price' => 5000]);
    $category = Category::where('slug', 'robes')->firstOrFail();

    $response = test()->json($method, strtr($uri, ['{product}' => $product->id, '{category}' => $category->id]), [
        'title' => 'Modifiée',
        'name' => 'Modifiée',
        'price' => 1,
    ]);

    expect(Product::pluck('title')->all())->toBe(['Robe'])
        ->and(Category::count())->toBe(6)
        ->and($category->fresh()->name)->toBe('Robes');

    return $response;
}

it('refuses catalogue changes from guests', function (string $method, string $uri) {
    attemptCatalogueChange($method, $uri)->assertUnauthorized();
})->with('catalogue changes');

it('refuses catalogue changes from customers who are not administrators', function (string $method, string $uri) {
    $this->actingAs(User::factory()->create());

    attemptCatalogueChange($method, $uri)->assertForbidden();
})->with('catalogue changes');

it('lets an administrator change the catalogue with an API token', function () {
    $token = User::factory()->admin()->create()->createToken('outil-de-gestion')->plainTextToken;

    $this->withToken($token)
        ->postJson('/api/categories', ['name' => 'Manteaux'])
        ->assertCreated();

    expect(Category::where('slug', 'manteaux')->exists())->toBeTrue();
});

it('refuses catalogue changes made with a customer API token', function () {
    $token = User::factory()->create()->createToken('cliente')->plainTextToken;

    $this->withToken($token)
        ->postJson('/api/categories', ['name' => 'Accessoires'])
        ->assertForbidden();

    expect(Category::where('slug', 'accessoires')->exists())->toBeFalse();
});

it('keeps the shop pages public', function () {
    $product = Product::factory()->create();
    $category = Category::firstOrFail();
    ProductCollection::create(['title' => 'Esprit bohème']);

    $uris = [
        '/api/home',
        '/api/products',
        "/api/products/{$product->id}",
        '/api/categories',
        "/api/categories/{$category->id}",
        '/api/collections',
        '/api/collections/esprit-boheme',
    ];

    foreach ($uris as $uri) {
        $this->getJson($uri)->assertOk();
    }
});

it('offers no way to write reviews, banners or collections through the API, even to administrators', function (string $method, string $uri) {
    $collection = ProductCollection::create(['title' => 'Esprit bohème']);
    $banner = Banner::create(['image' => 'banners/a.jpg']);
    $testimonial = Testimonial::create(['author_name' => 'Amina', 'content' => 'Parfait.']);

    $response = $this->actingAs(User::factory()->admin()->create())->json($method, strtr($uri, [
        '{collection}' => $collection->slug,
        '{banner}' => $banner->id,
        '{testimonial}' => $testimonial->id,
    ]), [
        'title' => 'Piratée',
        'author_name' => 'Faux avis',
        'content' => 'Faux avis',
        'image' => 'banners/b.jpg',
    ]);

    expect($response->status())->toBeIn([404, 405])
        ->and(ProductCollection::pluck('title')->all())->toBe(['Esprit bohème'])
        ->and(Banner::pluck('image')->all())->toBe(['banners/a.jpg'])
        ->and(Testimonial::pluck('author_name')->all())->toBe(['Amina']);
})->with([
    ['post', '/api/testimonials'],
    ['patch', '/api/testimonials/{testimonial}'],
    ['delete', '/api/testimonials/{testimonial}'],
    ['post', '/api/banners'],
    ['patch', '/api/banners/{banner}'],
    ['delete', '/api/banners/{banner}'],
    ['post', '/api/collections'],
    ['put', '/api/collections/{collection}'],
    ['delete', '/api/collections/{collection}'],
    ['post', '/api/home'],
]);
