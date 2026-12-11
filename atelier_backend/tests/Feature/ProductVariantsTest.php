<?php

use App\Models\Product;
use Database\Seeders\ProductSeeder;

it('returns product variants with size color and stock', function () {
    $product = Product::create([
        'title' => 'Robe de test',
        'description' => 'Robe en coton',
        'price' => 49.90,
    ]);

    $product->variants()->create([
        'size' => 'M',
        'color' => 'Rouge',
        'color_code' => '#FF0000',
        'stock' => 3,
    ]);

    $this->getJson('/api/products')
        ->assertOk()
        ->assertJsonPath('0.title', 'Robe de test')
        ->assertJsonPath('0.variants.0.size', 'M')
        ->assertJsonPath('0.variants.0.color', 'Rouge')
        ->assertJsonPath('0.variants.0.color_code', '#FF0000')
        ->assertJsonPath('0.variants.0.stock', 3);
});

it('creates a product and its variants', function () {
    asAdmin();

    $this->postJson('/api/products', [
        'title' => 'Robe rouge',
        'description' => 'Robe de soirée',
        'price' => 59.90,
        'images' => '/images/robe-rouge.jpg',
        'variants' => [
            ['size' => 'M', 'color' => 'Rouge', 'color_code' => '#FF0000', 'stock' => 4],
            ['size' => 'L', 'color' => 'Rouge', 'color_code' => '#FF0000', 'stock' => 2],
        ],
    ])
        ->assertCreated()
        ->assertJsonPath('title', 'Robe rouge')
        ->assertJsonCount(2, 'variants');

    expect(Product::where('title', 'Robe rouge')->first()->variants)->toHaveCount(2);
});

it('updates products and replaces variants only when provided', function () {
    asAdmin();
    $product = Product::create([
        'title' => 'Robe',
        'price' => 50,
    ]);
    $variant = $product->variants()->create([
        'size' => 'M',
        'color' => 'Rouge',
        'stock' => 2,
    ]);

    $this->patchJson("/api/products/{$product->id}", [
        'title' => 'Robe longue',
    ])
        ->assertOk()
        ->assertJsonPath('title', 'Robe longue')
        ->assertJsonCount(1, 'variants');

    $this->putJson("/api/products/{$product->id}", [
        'title' => 'Robe longue',
        'price' => 55,
        'variants' => [
            ['id' => $variant->id, 'size' => 'M', 'color' => 'Rouge', 'stock' => 5],
            ['size' => 'L', 'color' => 'Rouge', 'stock' => 1],
        ],
    ])
        ->assertOk()
        ->assertJsonCount(2, 'variants')
        ->assertJsonFragment([
            'size' => 'M',
            'color' => 'Rouge',
            'stock' => 5,
        ]);

    expect($product->fresh()->variants)->toHaveCount(2);
});

it('rejects duplicate size and color variants', function () {
    asAdmin();

    $this->postJson('/api/products', [
        'title' => 'Pantalon',
        'price' => 30,
        'variants' => [
            ['size' => 'M', 'color' => 'Noir', 'stock' => 1],
            ['size' => 'M', 'color' => 'Noir', 'stock' => 2],
        ],
    ])
        ->assertUnprocessable()
        ->assertJsonValidationErrors('variants.1.color');
});

it('shows and deletes a product', function () {
    asAdmin();
    $product = Product::create([
        'title' => 'Liquette',
        'price' => 25,
    ]);
    $product->variants()->create([
        'size' => 'S',
        'color' => 'Bleu',
        'stock' => 1,
    ]);

    $this->getJson("/api/products/{$product->id}")
        ->assertOk()
        ->assertJsonPath('title', 'Liquette')
        ->assertJsonCount(1, 'variants');

    $this->deleteJson("/api/products/{$product->id}")
        ->assertNoContent();

    expect(Product::find($product->id))->toBeNull();
});

it('seeds 100 products with randomized variants without duplicating them', function () {
    app(ProductSeeder::class)->run();

    expect(Product::query()->count())->toBe(100)
        ->and(Product::query()->whereDoesntHave('variants')->count())->toBe(0)
        ->and(Product::query()->withCount('variants')->get()->min('variants_count'))->toBeGreaterThanOrEqual(3);

    app(ProductSeeder::class)->run();

    expect(Product::query()->count())->toBe(100);
});
