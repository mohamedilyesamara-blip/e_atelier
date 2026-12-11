<?php

use App\Models\Category;
use App\Models\Product;
use App\Models\ProductCollection;

it('lists the active collections in order with their product count', function () {
    $boheme = ProductCollection::create([
        'title' => 'Esprit bohème',
        'image' => 'collections/boheme.jpg',
        'position' => 2,
        'show_on_home' => false,
    ]);
    $fetes = ProductCollection::create(['title' => 'Fêtes et mariages', 'position' => 1]);
    ProductCollection::create(['title' => 'Archivée', 'is_active' => false]);
    // A collection without articles is not listed.
    ProductCollection::create(['title' => 'Encore vide', 'position' => 0]);
    $boheme->products()->attach(Product::factory()->count(2)->create());
    $fetes->products()->attach(Product::factory()->create());

    $this->getJson('/api/collections')
        ->assertOk()
        ->assertJsonCount(2)
        ->assertJsonPath('0.slug', 'fetes-et-mariages')
        ->assertJsonPath('0.products_count', 1)
        ->assertJsonPath('0.image_urls', null)
        ->assertJsonPath('1.slug', 'esprit-boheme')
        ->assertJsonPath('1.image_urls', ['md' => '/storage/collections/boheme.jpg', 'lg' => '/storage/collections/boheme.jpg'])
        ->assertJsonPath('1.products_count', 2)
        ->assertJsonStructure([['id', 'title', 'slug', 'description', 'image_urls', 'products_count']])
        ->assertJsonMissingPath('0.image')
        ->assertJsonMissingPath('0.is_active');
});

it('shows an active collection with its products, shaped like the shop products', function () {
    $robes = Category::where('slug', 'robes')->firstOrFail();
    $collection = ProductCollection::create(['title' => 'Fêtes et mariages', 'description' => 'Pour toutes les cérémonies.']);
    $dress = Product::factory()->create(['category_id' => $robes->id, 'price' => 9000, 'sale_price' => 7200]);
    $dress->variants()->create(['size' => 'M', 'color' => 'Bordeaux', 'stock' => 2]);
    $collection->products()->attach($dress);
    Product::factory()->create();

    $this->getJson('/api/collections/fetes-et-mariages')
        ->assertOk()
        ->assertJsonPath('title', 'Fêtes et mariages')
        ->assertJsonPath('description', 'Pour toutes les cérémonies.')
        ->assertJsonCount(1, 'products')
        ->assertJsonPath('products.0.id', $dress->id)
        ->assertJsonPath('products.0.category.slug', 'robes')
        ->assertJsonPath('products.0.variants.0.color', 'Bordeaux')
        ->assertJsonPath('products.0.price', '9000.00')
        ->assertJsonPath('products.0.current_price', '7200.00')
        ->assertJsonPath('products.0.discount_percent', 20)
        ->assertJsonMissingPath('products.0.pivot');
});

it('hides inactive and unknown collections', function () {
    ProductCollection::create(['title' => 'Archivée', 'is_active' => false]);

    $this->getJson('/api/collections/archivee')->assertNotFound();
    $this->getJson('/api/collections/inconnue')->assertNotFound();
});

it('filters the shop by collection and by running promotion', function () {
    $boheme = ProductCollection::create(['title' => 'Esprit bohème']);
    $archived = ProductCollection::create(['title' => 'Archivée', 'is_active' => false]);
    $inCollection = Product::factory()->create();
    $onSale = Product::factory()->onSale(25)->create();
    Product::factory()->create(['price' => 5000, 'sale_price' => 4000, 'sale_ends_at' => now()->subDay()]);
    $boheme->products()->attach($inCollection);
    $archived->products()->attach($onSale);

    $this->getJson('/api/products?collection=esprit-boheme')
        ->assertOk()
        ->assertJsonCount(1)
        ->assertJsonPath('0.id', $inCollection->id);

    $this->getJson('/api/products?collection=archivee')->assertOk()->assertJsonCount(0);

    $this->getJson('/api/products?promo=1')
        ->assertOk()
        ->assertJsonCount(1)
        ->assertJsonPath('0.id', $onSale->id)
        ->assertJsonPath('0.is_on_sale', true)
        ->assertJsonPath('0.discount_percent', 25);

    $this->getJson('/api/products')
        ->assertOk()
        ->assertJsonCount(3)
        ->assertJsonPath('0.is_featured', false)
        ->assertJsonPath('0.is_on_sale', false)
        ->assertJsonPath('2.is_on_sale', false)
        ->assertJsonPath('2.current_price', '5000.00');
});
