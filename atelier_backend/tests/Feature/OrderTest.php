<?php

use App\Enums\OrderStatus;
use App\Filament\Resources\Orders\OrderResource;
use App\Filament\Resources\Orders\Pages\EditOrder;
use App\Filament\Resources\Wilayas\WilayaResource;
use App\Mail\NewOrderReceived;
use App\Mail\OrderConfirmation;
use App\Models\Order;
use App\Models\Product;
use App\Models\ProductVariant;
use App\Models\User;
use App\Models\Wilaya;
use Illuminate\Support\Facades\Mail;
use Livewire\Livewire;

function makeVariant(int $stock = 5, float $price = 2500): ProductVariant
{
    $product = Product::create(['title' => 'Robe d’été', 'price' => $price]);

    return $product->variants()->create(['size' => 'M', 'color' => 'Rouge', 'stock' => $stock]);
}

// Each test sets the delivery prices it needs: the default ones are covered in DeliveryPricesTest.
beforeEach(fn () => Wilaya::query()->update(['delivery_price' => null]));

function wilaya(int $code): Wilaya
{
    return Wilaya::where('code', $code)->firstOrFail();
}

function customer(array $overrides = []): array
{
    return [
        'first_name' => 'Amina',
        'last_name' => 'Benali',
        'phone' => '0555 12 34 56',
        'wilaya_id' => wilaya(16)->id,
        'commune' => 'Alger-Centre',
        'address' => '12 rue Didouche Mourad',
        ...$overrides,
    ];
}

it('places a cash on delivery order using database prices and decrements stock', function () {
    $variant = makeVariant(stock: 5, price: 2500);

    $response = $this->postJson('/api/orders', customer([
        'email' => 'amina@example.com',
        'items' => [['variant_id' => $variant->id, 'quantity' => 2, 'price' => 1]],
    ]));

    $response->assertCreated()
        ->assertJsonPath('status', OrderStatus::Processing->value)
        ->assertJsonPath('payment_method', Order::PAYMENT_CASH_ON_DELIVERY)
        ->assertJsonPath('phone', '0555123456')
        ->assertJsonPath('total', '5000.00')
        ->assertJsonPath('items.0.title', 'Robe d’été')
        ->assertJsonPath('items.0.quantity', 2);

    expect($response->json('reference'))->toStartWith('CMD-')
        ->and($variant->fresh()->stock)->toBe(3)
        ->and(Order::count())->toBe(1);
});

it('charges the sale price while a promotion is running', function () {
    $onSale = makeVariant(price: 2500);
    $onSale->product->update(['sale_price' => 2000, 'sale_ends_at' => now()->addDay()]);
    $saleOver = makeVariant(price: 2500);
    $saleOver->product->update(['sale_price' => 1000, 'sale_ends_at' => now()->subMinute()]);

    $this->postJson('/api/orders', customer([
        'items' => [
            ['variant_id' => $onSale->id, 'quantity' => 2],
            ['variant_id' => $saleOver->id, 'quantity' => 1],
        ],
    ]))
        ->assertCreated()
        ->assertJsonPath('items.0.unit_price', '2000.00')
        ->assertJsonPath('items.0.line_total', '4000.00')
        ->assertJsonPath('items.1.unit_price', '2500.00')
        ->assertJsonPath('total', '6500.00');
});

it('makes the email optional', function () {
    $variant = makeVariant();

    $this->postJson('/api/orders', customer([
        'email' => '',
        'items' => [['variant_id' => $variant->id, 'quantity' => 1]],
    ]))
        ->assertCreated()
        ->assertJsonPath('email', null);
});

it('keeps the optional note the customer leaves with the order', function () {
    $variant = makeVariant();

    $this->postJson('/api/orders', customer([
        'note' => 'Livrer après 17h, sonner deux fois.',
        'items' => [['variant_id' => $variant->id, 'quantity' => 1]],
    ]))
        ->assertCreated()
        ->assertJsonPath('note', 'Livrer après 17h, sonner deux fois.');

    $this->postJson('/api/orders', customer([
        'note' => '',
        'items' => [['variant_id' => $variant->id, 'quantity' => 1]],
    ]))
        ->assertCreated()
        ->assertJsonPath('note', null);

    $this->postJson('/api/orders', customer([
        'note' => str_repeat('a', 1001),
        'items' => [['variant_id' => $variant->id, 'quantity' => 1]],
    ]))
        ->assertUnprocessable()
        ->assertJsonValidationErrors('note');
});

it('validates customer details and the cart', function () {
    $this->postJson('/api/orders', ['phone' => 'abc', 'email' => 'pas-un-email', 'items' => []])
        ->assertUnprocessable()
        ->assertJsonValidationErrors(['first_name', 'last_name', 'phone', 'email', 'wilaya_id', 'commune', 'items']);
});

it('refuses an order when stock is insufficient and leaves stock untouched', function () {
    $variant = makeVariant(stock: 1);

    $this->postJson('/api/orders', customer([
        'items' => [['variant_id' => $variant->id, 'quantity' => 3]],
    ]))
        ->assertUnprocessable()
        ->assertJsonValidationErrors('items.0.quantity');

    expect($variant->fresh()->stock)->toBe(1)
        ->and(Order::count())->toBe(0);
});

it('refuses an order at a price the customer did not see and leaves stock untouched', function () {
    $variant = makeVariant(stock: 5, price: 2500);
    // The promotion ended while the article was in the cart, shown at 2 000 DA.
    $variant->product->update(['sale_price' => 2000, 'sale_ends_at' => now()->subMinute()]);

    $this->postJson('/api/orders', customer([
        'items' => [['variant_id' => $variant->id, 'quantity' => 2, 'expected_price' => 2000]],
    ]))
        ->assertUnprocessable()
        ->assertJsonValidationErrors(['items.0.price' => 'Le prix de Robe d’été a changé : 2 500 DA au lieu de 2 000 DA.']);

    expect($variant->fresh()->stock)->toBe(5)
        ->and(Order::count())->toBe(0);
});

it('places the order when the price seen in the cart is still the current one', function () {
    $variant = makeVariant(stock: 5, price: 2500);

    $this->postJson('/api/orders', customer([
        'items' => [['variant_id' => $variant->id, 'quantity' => 1, 'expected_price' => '2500.00']],
    ]))
        ->assertCreated()
        ->assertJsonPath('total', '2500.00');

    expect($variant->fresh()->stock)->toBe(4);
});

it('emails the shop and confirms the order to the customer', function () {
    Mail::fake();
    config(['mail.contact_address' => 'boutique@example.com']);
    $variant = makeVariant();

    $reference = $this->postJson('/api/orders', customer([
        'email' => 'amina@example.com',
        'items' => [['variant_id' => $variant->id, 'quantity' => 1]],
    ]))->assertCreated()->json('reference');

    Mail::assertSent(NewOrderReceived::class, fn (NewOrderReceived $mail) => $mail->hasTo('boutique@example.com')
        && $mail->hasReplyTo('amina@example.com')
        && $mail->order->reference === $reference);
    Mail::assertSent(OrderConfirmation::class, fn (OrderConfirmation $mail) => $mail->hasTo('amina@example.com')
        && $mail->hasReplyTo('boutique@example.com'));
});

it('only emails the shop when the customer left no email', function () {
    Mail::fake();
    $variant = makeVariant();

    $this->postJson('/api/orders', customer([
        'items' => [['variant_id' => $variant->id, 'quantity' => 1]],
    ]))->assertCreated();

    Mail::assertSent(NewOrderReceived::class);
    Mail::assertNotSent(OrderConfirmation::class);
});

it('keeps the order when the mail server fails', function () {
    Mail::shouldReceive('to')->andThrow(new RuntimeException('SMTP down'));
    $variant = makeVariant(stock: 5);

    $this->postJson('/api/orders', customer([
        'email' => 'amina@example.com',
        'items' => [['variant_id' => $variant->id, 'quantity' => 1]],
    ]))->assertCreated();

    expect(Order::count())->toBe(1)
        ->and($variant->fresh()->stock)->toBe(4);
});

it('renders both order emails with the items and total', function () {
    $variant = makeVariant(price: 2500);
    $order = Order::create(customer([
        'email' => 'amina@example.com', 'note' => 'Après 17h', 'wilaya_name' => '16 - Alger',
        'address' => 'https://maps.app.goo.gl/abc123', 'delivery_price' => 400, 'total' => 5400,
    ]));
    $order->items()->create([
        'product_id' => $variant->product_id, 'product_variant_id' => $variant->id, 'title' => 'Robe d’été',
        'size' => 'M', 'color' => 'Rouge', 'unit_price' => 2500, 'quantity' => 2, 'line_total' => 5000,
    ]);
    $order->load('items');

    (new NewOrderReceived($order))->assertSeeInHtml($order->reference)
        ->assertSeeInHtml('0555 12 34 56')
        ->assertSeeInHtml('Après 17h')
        ->assertSeeInHtml('16 - Alger')
        ->assertSeeInHtml('Alger-Centre')
        ->assertSeeInHtml('href="https://maps.app.goo.gl/abc123"', false)
        ->assertSeeInHtml('400 DA')
        ->assertSeeInHtml('5 400 DA');
    (new OrderConfirmation($order))->assertSeeInHtml('Merci pour votre commande, Amina')
        ->assertSeeInHtml('Robe d’été')
        ->assertSeeInHtml('5 400 DA')
        ->assertDontSeeInHtml('vous seront communiqués');
});

it('lists the 69 wilayas with their delivery price, without those the shop does not deliver to', function () {
    wilaya(16)->update(['delivery_price' => 400]);
    wilaya(33)->update(['delivers' => false]);

    $response = $this->getJson('/api/wilayas')->assertOk();

    expect(Wilaya::count())->toBe(69)
        ->and($response->json())->toHaveCount(68)
        ->and(collect($response->json())->firstWhere('code', 16))->toMatchArray(['name' => 'Alger', 'delivery_price' => '400.00'])
        ->and(collect($response->json())->firstWhere('code', 69)['name'])->toBe('El Abiodh Sidi Cheikh')
        ->and(collect($response->json())->pluck('code'))->not->toContain(33);
});

it('adds the wilaya delivery price to the total and keeps a snapshot of the wilaya', function () {
    wilaya(16)->update(['delivery_price' => 400]);
    $variant = makeVariant(price: 2500);

    $this->postJson('/api/orders', customer([
        'expected_delivery_price' => '400.00',
        'items' => [['variant_id' => $variant->id, 'quantity' => 2]],
    ]))
        ->assertCreated()
        ->assertJsonPath('wilaya_name', '16 - Alger')
        ->assertJsonPath('commune', 'Alger-Centre')
        ->assertJsonPath('delivery_price', '400.00')
        ->assertJsonPath('total', '5400.00');

    wilaya(16)->update(['delivery_price' => 600]);
    expect(Order::first()->delivery_price)->toBe('400.00')
        ->and(Order::first()->subtotal)->toBe(5000.0);
});

it('leaves delivery out of the total while the wilaya has no price', function () {
    $variant = makeVariant(price: 2500);

    $this->postJson('/api/orders', customer([
        'expected_delivery_price' => null,
        'items' => [['variant_id' => $variant->id, 'quantity' => 1]],
    ]))
        ->assertCreated()
        ->assertJsonPath('delivery_price', null)
        ->assertJsonPath('total', '2500.00');
});

it('refuses an order when the delivery price changed since the customer saw it', function () {
    wilaya(16)->update(['delivery_price' => 600]);
    $variant = makeVariant(stock: 5);

    $this->postJson('/api/orders', customer([
        'expected_delivery_price' => 400,
        'items' => [['variant_id' => $variant->id, 'quantity' => 1]],
    ]))
        ->assertUnprocessable()
        ->assertJsonValidationErrors(['wilaya_id' => 'Les frais de livraison pour Alger ont changé : 600 DA.']);

    expect($variant->fresh()->stock)->toBe(5)
        ->and(Order::count())->toBe(0);
});

it('refuses a wilaya the shop does not deliver to', function () {
    wilaya(33)->update(['delivers' => false]);
    $variant = makeVariant();

    $this->postJson('/api/orders', customer([
        'wilaya_id' => wilaya(33)->id,
        'items' => [['variant_id' => $variant->id, 'quantity' => 1]],
    ]))
        ->assertUnprocessable()
        ->assertJsonValidationErrors(['wilaya_id' => 'Nous ne livrons pas dans cette wilaya.']);
});

it('makes the address optional and accepts a map link instead', function () {
    $variant = makeVariant();

    $this->postJson('/api/orders', customer([
        'address' => '',
        'items' => [['variant_id' => $variant->id, 'quantity' => 1]],
    ]))
        ->assertCreated()
        ->assertJsonPath('address', null);

    $this->postJson('/api/orders', customer([
        'address' => 'https://maps.app.goo.gl/abc123',
        'items' => [['variant_id' => $variant->id, 'quantity' => 1]],
    ]))->assertCreated();

    expect(Order::latest('id')->first()->address_is_link)->toBeTrue();
});

it('shows the delivery prices page in the dashboard', function () {
    $admin = User::factory()->create();
    $admin->forceFill(['is_admin' => true])->save();

    $this->actingAs($admin)
        ->get(WilayaResource::getUrl('index'))
        ->assertOk()
        ->assertSee('Frais de livraison par wilaya')
        ->assertSee('Bordj Badji Mokhtar');
});

it('shows the wilaya and the map link of an order in the dashboard, and reprices it when the wilaya changes', function () {
    $admin = User::factory()->create();
    $admin->forceFill(['is_admin' => true])->save();
    wilaya(31)->update(['delivery_price' => 700]);
    $order = Order::create(customer([
        'wilaya_name' => '16 - Alger', 'address' => 'https://maps.app.goo.gl/abc123',
        'delivery_price' => 400, 'total' => 5400,
    ]));

    $this->actingAs($admin)
        ->get(OrderResource::getUrl('view', ['record' => $order]))
        ->assertOk()
        ->assertSee('16 - Alger')
        ->assertSee('Alger-Centre')
        ->assertSee('Ouvrir la localisation')
        ->assertSee('https://maps.app.goo.gl/abc123');

    Livewire::actingAs($admin)
        ->test(EditOrder::class, ['record' => $order->getRouteKey()])
        ->fillForm(['wilaya_id' => wilaya(31)->id, 'commune' => 'Bir El Djir'])
        ->call('save')
        ->assertHasNoFormErrors();

    expect($order->fresh())
        ->wilaya_name->toBe('31 - Oran')
        ->commune->toBe('Bir El Djir')
        ->delivery_price->toBe('700.00')
        ->total->toBe('5700.00');
});
