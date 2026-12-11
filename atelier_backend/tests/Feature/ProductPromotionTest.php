<?php

use App\Models\Product;

beforeEach(function () {
    $this->travelTo('2026-10-25 12:00:00');
});

it('saves a promotion and a featured spot through the admin API', function () {
    asAdmin()->postJson('/api/products', [
        'title' => 'Robe fluide',
        'price' => 6000,
        'sale_price' => 4500,
        'sale_starts_at' => '2026-10-20 00:00:00',
        'sale_ends_at' => '2026-11-30 23:59:59',
        'is_featured' => true,
        'featured_position' => 1,
    ])
        ->assertCreated()
        ->assertJsonPath('price', '6000.00')
        ->assertJsonPath('sale_price', '4500.00')
        // Dates are entered in shop time (Africa/Algiers, UTC+1) and serialized in UTC.
        ->assertJsonPath('sale_ends_at', '2026-11-30T22:59:59.000000Z')
        ->assertJsonPath('current_price', '4500.00')
        ->assertJsonPath('is_on_sale', true)
        ->assertJsonPath('discount_percent', 25)
        ->assertJsonPath('is_featured', true)
        ->assertJsonPath('featured_position', 1);

    expect(Product::featured()->onSale()->value('title'))->toBe('Robe fluide');
});

it('keeps the sale price below the price', function () {
    asAdmin();

    $this->postJson('/api/products', ['title' => 'Robe', 'price' => 5000, 'sale_price' => 5000])
        ->assertUnprocessable()
        ->assertJsonValidationErrors(['sale_price' => 'inférieur au prix de vente']);

    $product = Product::factory()->create(['price' => 5000]);

    // A field left out of the request is compared with its stored value.
    $this->patchJson("/api/products/{$product->id}", ['sale_price' => 6000])
        ->assertUnprocessable()
        ->assertJsonValidationErrors('sale_price');

    $this->patchJson("/api/products/{$product->id}", ['sale_price' => 4000])
        ->assertOk()
        ->assertJsonPath('current_price', '4000.00');

    $this->patchJson("/api/products/{$product->id}", ['price' => 3000])
        ->assertUnprocessable()
        ->assertJsonValidationErrors('sale_price');

    $this->patchJson("/api/products/{$product->id}", ['price' => 3000, 'sale_price' => null])
        ->assertOk()
        ->assertJsonPath('is_on_sale', false)
        ->assertJsonPath('current_price', '3000.00');
});

it('requires a promotion to end after it starts', function () {
    asAdmin();

    $this->postJson('/api/products', [
        'title' => 'Robe',
        'price' => 5000,
        'sale_price' => 4000,
        'sale_starts_at' => '2026-11-10',
        'sale_ends_at' => '2026-11-01',
    ])
        ->assertUnprocessable()
        ->assertJsonValidationErrors(['sale_ends_at' => 'après son début']);

    $product = Product::factory()->create(['price' => 5000, 'sale_price' => 4000, 'sale_starts_at' => '2026-11-10']);

    $this->patchJson("/api/products/{$product->id}", ['sale_ends_at' => '2026-11-09'])
        ->assertUnprocessable()
        ->assertJsonValidationErrors('sale_ends_at');

    $this->patchJson("/api/products/{$product->id}", ['sale_ends_at' => '2026-11-20'])
        ->assertOk()
        ->assertJsonPath('is_on_sale', false);
});

it('keeps a planned promotion out of the public JSON until it starts', function () {
    $product = Product::factory()->create([
        'price' => 5000,
        'sale_price' => 4000,
        'sale_starts_at' => '2026-11-01 00:00:00',
        'sale_ends_at' => '2026-11-07 23:59:59',
    ]);

    foreach (["/api/products/{$product->id}", '/api/products'] as $url) {
        $this->getJson($url)
            ->assertOk()
            ->assertJsonFragment(['id' => $product->id, 'sale_price' => null, 'sale_starts_at' => null, 'sale_ends_at' => null]);
    }

    $this->travelTo('2026-11-01 00:00:00');

    $this->getJson("/api/products/{$product->id}")
        ->assertJsonPath('sale_price', '4000.00')
        ->assertJsonPath('is_on_sale', true);
});

it('refuses a sale price of 0 and never puts such a product on sale', function () {
    asAdmin()->postJson('/api/products', ['title' => 'Robe', 'price' => 5000, 'sale_price' => 0])
        ->assertUnprocessable()
        ->assertJsonValidationErrors('sale_price');

    // Saved directly, without the validation of the dashboard or the API.
    $product = Product::factory()->create(['price' => 5000, 'sale_price' => 0]);

    expect($product->is_on_sale)->toBeFalse()
        ->and($product->current_price)->toBe('5000.00')
        ->and($product->discount_percent)->toBeNull()
        ->and(Product::onSale()->exists())->toBeFalse();
});

it('rounds the discount down and keeps it between 1 and 99 %', function (int $salePrice, int $discount) {
    expect(Product::factory()->make(['price' => 10000, 'sale_price' => $salePrice])->discount_percent)->toBe($discount);
})->with([
    'a tiny discount' => [9990, 1],
    'an almost free article' => [10, 99],
    'a round discount' => [8000, 20],
]);

it('shows a quarter off as -25 %', function () {
    expect(Product::factory()->make(['price' => 6000, 'sale_price' => 4500])->discount_percent)->toBe(25);
});

it('agrees with the promotions query during the last second of a promotion', function () {
    $product = Product::factory()->create(['price' => 5000, 'sale_price' => 4000, 'sale_ends_at' => '2026-10-25 12:00:00']);
    $this->travelTo(now()->addMilliseconds(500));

    expect($product->is_on_sale)->toBeTrue()
        ->and(Product::onSale()->exists())->toBeTrue();

    $this->travelTo(now()->addSecond());

    expect($product->is_on_sale)->toBeFalse()
        ->and(Product::onSale()->exists())->toBeFalse();
});

it('puts a new « coup de cœur » last and clears the rank of one that is no longer featured', function () {
    Product::factory()->featured(3)->create();
    $product = Product::factory()->create();

    $product->update(['is_featured' => true]);
    expect($product->featured_position)->toBe(4);

    $product->update(['is_featured' => false]);
    expect($product->refresh()->featured_position)->toBeNull();

    // A rank chosen from the dashboard is kept, and the first « coup de cœur » is number 1.
    expect(Product::factory()->featured(1)->create()->featured_position)->toBe(1);
    Product::query()->update(['is_featured' => false, 'featured_position' => null]);
    expect(Product::factory()->featured()->create()->featured_position)->toBe(1);
});
