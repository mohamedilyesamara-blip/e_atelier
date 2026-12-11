<?php

use App\Enums\OrderStatus;
use App\Models\Category;
use App\Models\Order;
use App\Models\Product;

function sellRelated(Product $product, int $quantity, OrderStatus $status = OrderStatus::Delivered): void
{
    $order = Order::create([
        'status' => $status,
        'first_name' => 'Amina',
        'last_name' => 'Benali',
        'phone' => '0555123456',
        'address' => '12 rue Didouche Mourad, Alger',
        'total' => $product->price * $quantity,
    ]);

    $order->items()->create([
        'product_id' => $product->id,
        'title' => $product->title,
        'size' => 'M',
        'color' => 'Noir',
        'unit_price' => $product->price,
        'quantity' => $quantity,
        'line_total' => $product->price * $quantity,
    ]);
}

function relatedProduct(Category $category, string $title, int $stock): Product
{
    $product = Product::create(['category_id' => $category->id, 'title' => $title, 'price' => 3000]);
    $product->variants()->create(['size' => 'M', 'color' => 'Noir', 'stock' => $stock]);

    return $product;
}

it('lists 4 products of the same category, best sellers first then the most in stock', function () {
    $robes = Category::create(['name' => 'Robes de test', 'slug' => 'robes-de-test']);
    $vestes = Category::create(['name' => 'Vestes de test', 'slug' => 'vestes-de-test']);

    $current = relatedProduct($robes, 'Robe affichée', 50);
    $bestSeller = relatedProduct($robes, 'Meilleure vente', 1);
    $sold = relatedProduct($robes, 'Vendue', 2);
    $bigStock = relatedProduct($robes, 'Gros stock', 40);
    $smallStock = relatedProduct($robes, 'Petit stock', 10);
    relatedProduct($robes, 'Presque épuisée', 1);
    $cancelled = relatedProduct($robes, 'Commande annulée', 0);
    $otherCategory = relatedProduct($vestes, 'Veste', 100);

    sellRelated($bestSeller, 5);
    sellRelated($sold, 2, OrderStatus::Processing);
    sellRelated($cancelled, 20, OrderStatus::Cancelled);
    sellRelated($otherCategory, 30);
    sellRelated($current, 30);

    $response = $this->getJson("/api/products/{$current->id}/related")->assertOk();

    expect($response->json('*.id'))->toBe([$bestSeller->id, $sold->id, $bigStock->id, $smallStock->id])
        ->and($response->json('0'))->not->toHaveKeys(['sold_quantity', 'stock_quantity'])
        ->and($response->json('0'))->toHaveKeys(['photos', 'current_price']);
});

it('has no related products without a category', function () {
    $product = Product::create(['title' => 'Sans catégorie', 'price' => 3000]);
    Product::create(['title' => 'Autre sans catégorie', 'price' => 3000]);

    $this->getJson("/api/products/{$product->id}/related")
        ->assertOk()
        ->assertExactJson([]);
});
