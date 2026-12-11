<?php

use App\Enums\OrderStatus;
use App\Filament\Resources\Categories\Pages\ManageCategories;
use App\Filament\Resources\Orders\Pages\ListOrders;
use App\Filament\Resources\Orders\Pages\ViewOrder;
use App\Filament\Resources\Products\Pages\CreateProduct;
use App\Filament\Resources\Products\Pages\EditProduct;
use App\Filament\Resources\Products\Pages\ListProducts;
use App\Filament\Widgets\LatestOrders;
use App\Filament\Widgets\LowStockVariants;
use App\Filament\Widgets\ShopOverview;
use App\Models\Category;
use App\Models\Order;
use App\Models\Product;
use App\Models\User;
use App\Support\ProductImages;
use Filament\Facades\Filament;
use Filament\Forms\Components\Repeater;
use Illuminate\Support\Facades\Storage;
use Livewire\Livewire;

function placeOrder(int $stock = 5, int $quantity = 2): Order
{
    $product = Product::create(['title' => 'Jupe plissée', 'price' => 3000]);
    $variant = $product->variants()->create(['size' => 'M', 'color' => 'Noir', 'stock' => $stock]);

    $order = Order::create([
        'first_name' => 'Amina',
        'last_name' => 'Benali',
        'phone' => '0555123456',
        'address' => '12 rue Didouche Mourad, Alger',
        'total' => 3000 * $quantity,
    ]);
    $order->items()->create([
        'product_id' => $product->id,
        'product_variant_id' => $variant->id,
        'title' => $product->title,
        'size' => 'M',
        'color' => 'Noir',
        'unit_price' => 3000,
        'quantity' => $quantity,
        'line_total' => 3000 * $quantity,
    ]);

    return $order;
}

beforeEach(function () {
    Filament::setCurrentPanel('admin');
});

it('sends guests to the login page and keeps non-admins out', function () {
    $this->get('/admin')->assertRedirect('/admin/login');

    $this->actingAs(User::factory()->create())
        ->get('/admin')
        ->assertForbidden();
});

it('shows the dashboard in French to administrators', function () {
    $order = placeOrder(stock: 2);

    $this->actingAs(User::factory()->admin()->create())
        ->get('/admin')
        ->assertOk()
        ->assertSee('lang="fr"', escape: false)
        ->assertSee('Tableau de bord');

    Livewire::test(ShopOverview::class)
        ->assertSee('Commandes à traiter')
        ->assertSee('Ventes du mois');

    Livewire::test(LatestOrders::class)
        ->assertCanSeeTableRecords([$order]);

    Livewire::test(LowStockVariants::class)
        ->assertCanSeeTableRecords($order->items->first()->variant()->get());
});

it('lists orders to process first and opens an order', function () {
    $this->actingAs(User::factory()->admin()->create());
    $order = placeOrder();

    Livewire::test(ListOrders::class)
        ->assertCanSeeTableRecords([$order]);

    Livewire::test(ViewOrder::class, ['record' => $order->getRouteKey()])
        ->assertOk()
        ->assertSee('Amina Benali')
        ->assertActionVisible('confirm')
        ->assertActionHidden('deliver');
});

it('moves an order through its steps from the order page', function () {
    $this->actingAs(User::factory()->admin()->create());
    $order = placeOrder();

    Livewire::test(ViewOrder::class, ['record' => $order->getRouteKey()])
        ->callAction('confirm')
        ->callAction('ship')
        ->callAction('deliver');

    expect($order->fresh()->status)->toBe(OrderStatus::Delivered);
});

it('puts pieces back in stock when an order is cancelled', function () {
    $this->actingAs(User::factory()->admin()->create());
    $order = placeOrder(stock: 1, quantity: 2);

    Livewire::test(ViewOrder::class, ['record' => $order->getRouteKey()])
        ->callAction('cancel');

    expect($order->fresh()->status)->toBe(OrderStatus::Cancelled)
        ->and($order->items->first()->variant->fresh()->stock)->toBe(3);
});

it('refuses impossible status changes', function () {
    $order = placeOrder();
    $order->transitionTo(OrderStatus::Cancelled);

    expect(fn () => $order->transitionTo(OrderStatus::Confirmed))->toThrow(InvalidArgumentException::class);
});

it('creates an article with its sizes, colours and stock', function () {
    $this->actingAs(User::factory()->admin()->create());
    $undoRepeaterFake = Repeater::fake();
    $category = Category::where('slug', 'robes')->firstOrFail();

    Livewire::test(CreateProduct::class)
        ->fillForm([
            'title' => 'Robe longue en lin',
            'category_id' => $category->id,
            'price' => 8500,
            'description' => 'Lin lavé, coupe fluide.',
            'variants' => [
                ['size' => 'M', 'color' => 'Beige', 'color_code' => '#D7CCC8', 'stock' => 4],
                ['size' => 'L', 'color' => 'Beige', 'color_code' => '#D7CCC8', 'stock' => 2],
            ],
        ])
        ->call('create')
        ->assertHasNoFormErrors();

    $undoRepeaterFake();

    $product = Product::where('title', 'Robe longue en lin')->firstOrFail();
    expect($product->category_id)->toBe($category->id)
        ->and($product->variants)->toHaveCount(2)
        ->and($product->variants->sum('stock'))->toBe(6);
});

it('rejects the same size and colour twice', function () {
    $this->actingAs(User::factory()->admin()->create());
    $undoRepeaterFake = Repeater::fake();

    Livewire::test(CreateProduct::class)
        ->fillForm([
            'title' => 'Veste courte',
            'category_id' => Category::first()->id,
            'price' => 6000,
            'variants' => [
                ['size' => 'M', 'color' => 'Noir', 'stock' => 1],
                ['size' => 'm', 'color' => 'Noir', 'stock' => 2],
            ],
        ])
        ->call('create')
        ->assertHasFormErrors(['variants']);

    $undoRepeaterFake();

    expect(Product::where('title', 'Veste courte')->exists())->toBeFalse();
});

it('keeps existing photos when an article is edited', function () {
    $this->actingAs(User::factory()->admin()->create());
    Storage::fake('public')->put('products/a.jpg', 'image');
    $product = Product::create([
        'title' => 'Chemisier',
        'price' => 4000,
        'category_id' => Category::first()->id,
        'images' => ProductImages::fromDiskPaths(['products/a.jpg']),
    ]);

    Livewire::test(EditProduct::class, ['record' => $product->getRouteKey()])
        ->fillForm(['price' => 4500])
        ->call('save')
        ->assertHasNoFormErrors();

    expect((float) $product->fresh()->price)->toBe(4500.0)
        ->and(ProductImages::urls($product->fresh()->images))->toBe(['/storage/products/a.jpg']);
});

it('converts photos between the shop format and the upload field', function () {
    $stored = ProductImages::fromDiskPaths(['products/a.jpg', 'products/b.jpg']);

    expect($stored)->toBe('["/storage/products/a.jpg","/storage/products/b.jpg"]')
        ->and(ProductImages::toDiskPaths($stored))->toBe(['products/a.jpg', 'products/b.jpg'])
        ->and(ProductImages::firstDiskPath($stored))->toBe('products/a.jpg')
        ->and(ProductImages::fromDiskPaths([]))->toBeNull()
        ->and(ProductImages::urls('/images/legacy.jpg'))->toBe(['/images/legacy.jpg']);
});

it('renders the articles and categories pages', function () {
    $this->actingAs(User::factory()->admin()->create());

    Livewire::test(ListProducts::class)->assertOk();
    Livewire::test(ManageCategories::class)
        ->assertOk()
        ->assertCanSeeTableRecords(Category::all());
});
