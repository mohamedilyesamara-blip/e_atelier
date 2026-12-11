<?php

use App\Models\Banner;
use App\Models\Product;
use App\Models\ProductCollection;
use App\Models\Testimonial;
use App\Models\User;
use App\Support\ProductImages;
use Illuminate\Http\UploadedFile;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Storage;

function uploadPhoto(string $path, int $width = 2400, int $height = 1800): string
{
    Storage::disk('public')->put($path, UploadedFile::fake()->image(basename($path), $width, $height)->getContent());

    return $path;
}

/**
 * @return array{0: int, 1: int}
 */
function photoSize(string $path): array
{
    return array_slice(getimagesizefromstring(Storage::disk('public')->get($path)), 0, 2);
}

it('resizes a product photo into the three sizes, in WebP', function () {
    uploadPhoto('products/robe.jpg');

    $product = Product::factory()->create(['images' => ProductImages::fromDiskPaths(['products/robe.jpg'])]);

    expect(photoSize('products/robe-sm.webp'))->toBe([200, 150])
        ->and(photoSize('products/robe-md.webp'))->toBe([600, 450])
        ->and(photoSize('products/robe-lg.webp'))->toBe([1600, 1200])
        ->and(getimagesizefromstring(Storage::disk('public')->get('products/robe-lg.webp'))['mime'])->toBe('image/webp')
        ->and($product->photos)->toBe([[
            'sm' => '/storage/products/robe-sm.webp',
            'md' => '/storage/products/robe-md.webp',
            'lg' => '/storage/products/robe-lg.webp',
        ]]);
});

it('never enlarges a small photo', function () {
    uploadPhoto('products/petite.jpg', 400, 300);

    Product::factory()->create(['images' => ProductImages::fromDiskPaths(['products/petite.jpg'])]);

    expect(photoSize('products/petite-sm.webp'))->toBe([200, 150])
        ->and(photoSize('products/petite-md.webp'))->toBe([400, 300])
        ->and(photoSize('products/petite-lg.webp'))->toBe([400, 300]);
});

it('serves the original while a size is missing, and frontend images as they are', function () {
    $product = Product::factory()->create(['images' => '["/storage/products/absente.jpg","/images/product1.jpg"]']);

    expect($product->photos)->toBe([
        ['sm' => '/storage/products/absente.jpg', 'md' => '/storage/products/absente.jpg', 'lg' => '/storage/products/absente.jpg'],
        ['sm' => '/images/product1.jpg', 'md' => '/images/product1.jpg', 'lg' => '/images/product1.jpg'],
    ]);
});

it('deletes the files of a photo removed from a product, unless another product shows it', function () {
    uploadPhoto('products/a.jpg');
    uploadPhoto('products/b.jpg');
    uploadPhoto('products/demo/product1.jpg');

    $product = Product::factory()->create(['images' => ProductImages::fromDiskPaths(['products/a.jpg', 'products/b.jpg', 'products/demo/product1.jpg'])]);
    Product::factory()->create(['images' => ProductImages::fromDiskPaths(['products/demo/product1.jpg'])]);

    $product->update(['images' => ProductImages::fromDiskPaths(['products/b.jpg'])]);

    $disk = Storage::disk('public');
    expect($disk->exists('products/a.jpg'))->toBeFalse()
        ->and($disk->exists('products/a-sm.webp'))->toBeFalse()
        ->and($disk->exists('products/a-lg.webp'))->toBeFalse()
        ->and($disk->exists('products/b-md.webp'))->toBeTrue()
        ->and($disk->exists('products/demo/product1.jpg'))->toBeTrue()
        ->and($disk->exists('products/demo/product1-md.webp'))->toBeTrue();

    $product->delete();

    expect($disk->exists('products/b.jpg'))->toBeFalse()
        ->and($disk->exists('products/b-md.webp'))->toBeFalse();
});

it('keeps the files when the change is rolled back', function () {
    uploadPhoto('products/a.jpg');
    $product = Product::factory()->create(['images' => ProductImages::fromDiskPaths(['products/a.jpg'])]);

    try {
        DB::transaction(function () use ($product): void {
            $product->delete();

            throw new RuntimeException('Annulé');
        });
    } catch (RuntimeException) {
    }

    expect(Storage::disk('public')->exists('products/a.jpg'))->toBeTrue()
        ->and(Storage::disk('public')->exists('products/a-lg.webp'))->toBeTrue();
});

it('only creates the sizes each kind of photo needs', function () {
    Banner::create(['image' => uploadPhoto('banners/soldes.jpg', 2400, 900)]);
    $collection = ProductCollection::create(['title' => 'Été', 'image' => uploadPhoto('collections/ete.jpg')]);
    $review = Testimonial::create(['author_name' => 'Amina', 'content' => 'Parfait', 'photo' => uploadPhoto('testimonials/amina.jpg', 600, 600)]);

    expect(Storage::disk('public')->allFiles())->toEqualCanonicalizing([
        'banners/soldes.jpg', 'banners/soldes-lg.webp',
        'collections/ete.jpg', 'collections/ete-md.webp', 'collections/ete-lg.webp',
        'testimonials/amina.jpg', 'testimonials/amina-sm.webp',
    ])
        ->and(photoSize('banners/soldes-lg.webp'))->toBe([1920, 720])
        ->and($collection->image_urls)->toBe(['md' => '/storage/collections/ete-md.webp', 'lg' => '/storage/collections/ete-lg.webp'])
        ->and($review->photo_url)->toBe('/storage/testimonials/amina-sm.webp')
        ->and(Banner::first()->image_url)->toBe('/storage/banners/soldes-lg.webp');
});

it('creates the missing sizes of photos uploaded before', function () {
    uploadPhoto('products/ancienne.jpg');
    Product::withoutEvents(fn () => Product::factory()->create(['images' => ProductImages::fromDiskPaths(['products/ancienne.jpg'])]));

    expect(Storage::disk('public')->exists('products/ancienne-md.webp'))->toBeFalse();

    $this->artisan('images:regenerate')->assertSuccessful();

    expect(photoSize('products/ancienne-md.webp'))->toBe([600, 450]);
});

it('refuses more than five photos for a product', function () {
    $this->actingAs(User::factory()->admin()->create());

    $images = json_encode(array_map(fn (int $i): string => "/storage/products/{$i}.jpg", range(1, 6)));

    $this->postJson('/api/products', ['title' => 'Robe', 'price' => 5000, 'images' => $images])
        ->assertUnprocessable()
        ->assertJsonValidationErrors(['images']);
});
