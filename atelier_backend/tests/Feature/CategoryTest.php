<?php

use App\Models\Category;
use App\Models\Product;
use Database\Seeders\ProductSeeder;

it('ships default categories ordered by position', function () {
    $this->getJson('/api/categories')
        ->assertOk()
        ->assertJsonPath('0.slug', 'robes')
        ->assertJsonPath('0.products_count', 0)
        ->assertJsonCount(6);
});

it('creates a category with a generated slug and rejects duplicates', function () {
    asAdmin();

    $this->postJson('/api/categories', ['name' => 'Manteaux longs'])
        ->assertCreated()
        ->assertJsonPath('slug', 'manteaux-longs');

    $this->postJson('/api/categories', ['name' => 'Autre', 'slug' => 'manteaux-longs'])
        ->assertUnprocessable()
        ->assertJsonValidationErrors('slug');
});

it('updates and deletes a category, keeping its products', function () {
    asAdmin();
    $category = Category::create(['name' => 'Accessoires']);
    $product = Product::create(['title' => 'Foulard', 'price' => 10, 'category_id' => $category->id]);

    $this->patchJson("/api/categories/{$category->id}", ['name' => 'Accessoires mode'])
        ->assertOk()
        ->assertJsonPath('name', 'Accessoires mode')
        ->assertJsonPath('products_count', 1);

    $this->deleteJson("/api/categories/{$category->id}")->assertNoContent();

    expect($product->fresh())->not->toBeNull()
        ->and($product->fresh()->category_id)->toBeNull();
});

it('assigns a category to a product and filters products by category slug', function () {
    asAdmin();
    $jupes = Category::where('slug', 'jupes')->firstOrFail();

    $this->postJson('/api/products', [
        'title' => 'Jupe plissée',
        'price' => 40,
        'category_id' => $jupes->id,
    ])
        ->assertCreated()
        ->assertJsonPath('category.slug', 'jupes');

    Product::create(['title' => 'Robe fleurie', 'price' => 60]);

    $this->getJson('/api/products?category=jupes')
        ->assertOk()
        ->assertJsonCount(1)
        ->assertJsonPath('0.title', 'Jupe plissée');

    $this->postJson('/api/products', ['title' => 'X', 'price' => 1, 'category_id' => 9999])
        ->assertUnprocessable()
        ->assertJsonValidationErrors('category_id');
});

it('seeds every product into a category', function () {
    app(ProductSeeder::class)->run();

    expect(Product::whereNull('category_id')->count())->toBe(0);
});
