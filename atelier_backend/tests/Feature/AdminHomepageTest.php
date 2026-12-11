<?php

use App\Filament\Resources\Banners\Pages\ManageBanners;
use App\Filament\Resources\ProductCollections\Pages\ManageProductCollections;
use App\Filament\Resources\Products\Pages\EditProduct;
use App\Filament\Resources\Products\Pages\ListProducts;
use App\Filament\Resources\Testimonials\Pages\ManageTestimonials;
use App\Models\Banner;
use App\Models\Category;
use App\Models\Product;
use App\Models\ProductCollection;
use App\Models\Testimonial;
use App\Models\User;
use App\Support\HomePage;
use Filament\Actions\Testing\TestAction;
use Filament\Facades\Filament;
use Illuminate\Http\UploadedFile;
use Illuminate\Support\Facades\Storage;
use Livewire\Livewire;

function storedBanner(array $attributes = []): Banner
{
    Storage::disk('public')->put('banners/cover.jpg', 'image');

    return Banner::create(['image' => 'banners/cover.jpg', ...$attributes]);
}

function homeSection(string $section, string $field): array
{
    return collect(HomePage::data()[$section])->pluck($field)->all();
}

beforeEach(function () {
    Filament::setCurrentPanel('admin');
    Storage::fake('public');
});

it('keeps the homepage pages for administrators', function () {
    $this->get('/admin/banners')->assertRedirect('/admin/login');

    $this->actingAs(User::factory()->create());

    foreach (['/admin/banners', '/admin/collections', '/admin/testimonials'] as $url) {
        $this->get($url)->assertForbidden();
    }
});

it('groups the banners, collections and reviews under « Page d’accueil »', function () {
    $this->actingAs(User::factory()->admin()->create());
    $collection = ProductCollection::create(['title' => 'Fêtes et mariages']);
    storedBanner(['title' => 'Nouvelle collection', 'link_url' => "/collections/{$collection->slug}", 'ends_at' => now()->addWeek()]);
    Testimonial::create(['author_name' => 'Sarah', 'author_city' => 'Oran', 'content' => 'Livraison rapide.', 'rating' => 4]);

    $this->get('/admin/banners')
        ->assertOk()
        ->assertSeeInOrder(['Commandes', 'Articles', 'Catégories', 'Page d’accueil', 'Bannières', 'Collections', 'Avis clients'])
        ->assertSee(['Nouvelle collection', 'Fêtes et mariages', 'En ligne jusqu’au']);
    $this->get('/admin/collections')->assertOk()->assertSee('Fêtes et mariages');
    $this->get('/admin/testimonials')->assertOk()->assertSee(['Sarah', 'Oran', '★★★★☆']);
});

it('adds a banner at the end of the carousel', function () {
    $this->actingAs(User::factory()->admin()->create());
    storedBanner(['title' => 'Bienvenue', 'position' => 3]);
    HomePage::data();

    Livewire::test(ManageBanners::class)
        ->callAction('create', data: [
            'image' => UploadedFile::fake()->image('soldes.jpg', 1920, 720),
            'title' => 'Soldes d’hiver',
            'link_url' => '/shop?promo=1',
            'link_label' => 'J’en profite',
            'ends_at' => now()->addWeek()->format('Y-m-d H:i:s'),
        ])
        ->assertHasNoActionErrors();

    $banner = Banner::where('title', 'Soldes d’hiver')->firstOrFail();
    expect($banner->position)->toBe(4)
        ->and($banner->is_active)->toBeTrue()
        ->and($banner->link_url)->toBe('/shop?promo=1')
        ->and($banner->image)->toStartWith('banners/')
        ->and(homeSection('banners', 'title'))->toBe(['Bienvenue', 'Soldes d’hiver']);
    Storage::disk('public')->assertExists($banner->image);
});

it('edits a banner and refuses an end before its start', function () {
    $this->actingAs(User::factory()->admin()->create());
    $banner = storedBanner(['title' => 'Aïd']);

    Livewire::test(ManageBanners::class)
        ->callAction(TestAction::make('edit')->table($banner), data: [
            'starts_at' => '2026-11-10 08:00:00',
            'ends_at' => '2026-11-01 08:00:00',
        ])
        ->assertHasActionErrors(['ends_at' => 'after']);

    expect($banner->fresh()->starts_at)->toBeNull();

    Livewire::test(ManageBanners::class)
        ->callAction(TestAction::make('edit')->table($banner), data: [
            'title' => 'Aïd Moubarak',
            'link_url' => '/shop',
            'starts_at' => '2026-11-01 08:00:00',
            'ends_at' => '2026-11-10 23:59:00',
        ])
        ->assertHasNoActionErrors();

    $banner->refresh();
    expect($banner->title)->toBe('Aïd Moubarak')
        ->and($banner->link_url)->toBe('/shop')
        ->and($banner->starts_at->format('d/m/Y H:i'))->toBe('01/11/2026 08:00')
        ->and($banner->image)->toBe('banners/cover.jpg');
});

it('keeps a banner link that is no longer offered', function () {
    $this->actingAs(User::factory()->admin()->create());
    $banner = storedBanner(['link_url' => '/collections/ancienne-collection']);

    Livewire::test(ManageBanners::class)
        ->callAction(TestAction::make('edit')->table($banner), data: ['title' => 'Dernières pièces'])
        ->assertHasNoActionErrors();

    expect($banner->fresh()->link_url)->toBe('/collections/ancienne-collection');
});

it('reorders the carousel and switches a banner off from the list', function () {
    $this->actingAs(User::factory()->admin()->create());
    $first = storedBanner(['title' => 'Première', 'position' => 1]);
    $second = storedBanner(['title' => 'Deuxième', 'position' => 2]);
    HomePage::data();

    Livewire::test(ManageBanners::class)
        ->call('reorderTable', [(string) $second->getKey(), (string) $first->getKey()]);

    expect(homeSection('banners', 'title'))->toBe(['Deuxième', 'Première']);

    Livewire::test(ManageBanners::class)
        ->call('updateTableColumnState', 'is_active', (string) $first->getKey(), false);

    expect($first->fresh()->is_active)->toBeFalse()
        ->and(homeSection('banners', 'title'))->toBe(['Deuxième']);
});

it('creates a collection with its articles', function () {
    $this->actingAs(User::factory()->admin()->create());
    $dress = Product::factory()->create(['title' => 'Robe de soirée']);
    $jacket = Product::factory()->create(['title' => 'Veste brodée']);
    ProductCollection::create(['title' => 'Fêtes et mariages', 'position' => 2]);

    Livewire::test(ManageProductCollections::class)
        ->callAction('create', data: [
            'title' => 'Été 2026',
            'description' => 'Lin et coton pour les beaux jours.',
            'image' => UploadedFile::fake()->image('ete.jpg', 1200, 800),
            'products' => [$dress->id, $jacket->id],
        ])
        ->assertHasNoActionErrors();

    $collection = ProductCollection::where('title', 'Été 2026')->firstOrFail();
    expect($collection->slug)->toBe('ete-2026')
        ->and($collection->position)->toBe(3)
        ->and($collection->is_active)->toBeTrue()
        ->and($collection->show_on_home)->toBeTrue()
        ->and($collection->products->pluck('id')->sort()->values()->all())->toBe([$dress->id, $jacket->id])
        ->and($collection->image)->toStartWith('collections/')
        ->and(homeSection('collections', 'slug'))->toContain('ete-2026');
    Storage::disk('public')->assertExists($collection->image);
});

it('refuses a collection whose name gives an address already used', function () {
    $this->actingAs(User::factory()->admin()->create());
    ProductCollection::create(['title' => 'Été 2026']);

    Livewire::test(ManageProductCollections::class)
        ->callAction('create', data: ['title' => 'Ete 2026'])
        ->assertHasActionErrors(['title' => 'L’adresse /collections/ete-2026 est déjà utilisée par « Été 2026 ».']);

    expect(ProductCollection::count())->toBe(1);
});

it('edits a collection without changing its address', function () {
    $this->actingAs(User::factory()->admin()->create());
    $collection = ProductCollection::create(['title' => 'Été 2026']);
    $collection->products()->attach(Product::factory()->create());
    $newDress = Product::factory()->create();

    Livewire::test(ManageProductCollections::class)
        ->callAction(TestAction::make('edit')->table($collection), data: [
            'title' => 'Été 2026 : les essentiels',
            'products' => [$newDress->id],
            'show_on_home' => false,
        ])
        ->assertHasNoActionErrors();

    $collection->refresh();
    expect($collection->title)->toBe('Été 2026 : les essentiels')
        ->and($collection->slug)->toBe('ete-2026')
        ->and($collection->products->pluck('id')->all())->toBe([$newDress->id])
        ->and($collection->show_on_home)->toBeFalse()
        ->and(homeSection('collections', 'slug'))->not->toContain('ete-2026');
});

it('adds a customer review at the end of the list', function () {
    $this->actingAs(User::factory()->admin()->create());
    $dress = Product::factory()->create(['title' => 'Robe longue en lin']);
    Testimonial::create(['author_name' => 'Sarah', 'content' => 'Parfait.', 'position' => 5]);

    Livewire::test(ManageTestimonials::class)
        ->callAction('create', data: [
            'author_name' => 'Amina B.',
            'author_city' => 'Oran',
            'content' => 'Robe magnifique, livrée en deux jours.',
            'rating' => 4,
            'product_id' => $dress->id,
            'photo' => UploadedFile::fake()->image('amina.jpg', 500, 500),
        ])
        ->assertHasNoActionErrors();

    $review = Testimonial::where('author_name', 'Amina B.')->firstOrFail();
    expect($review->position)->toBe(6)
        ->and($review->rating)->toBe(4)
        ->and($review->is_published)->toBeTrue()
        ->and($review->photo)->toStartWith('testimonials/');
    Storage::disk('public')->assertExists($review->photo);

    expect(collect(HomePage::data()['testimonials'])->firstWhere('author_name', 'Amina B.'))
        ->toMatchArray(['author_city' => 'Oran', 'rating' => 4, 'product' => ['id' => $dress->id, 'title' => 'Robe longue en lin']]);
});

it('requires a name, a text and a rating from 1 to 5 for a review', function () {
    $this->actingAs(User::factory()->admin()->create());

    Livewire::test(ManageTestimonials::class)
        ->callAction('create', data: ['author_name' => '', 'content' => '', 'rating' => 6])
        ->assertHasActionErrors(['author_name' => 'required', 'content' => 'required', 'rating' => 'in']);

    expect(Testimonial::count())->toBe(0);
});

it('edits a review and takes it off the site from the list', function () {
    $this->actingAs(User::factory()->admin()->create());
    $review = Testimonial::create(['author_name' => 'Lina', 'content' => 'Très contente.', 'rating' => 5]);

    Livewire::test(ManageTestimonials::class)
        ->callAction(TestAction::make('edit')->table($review), data: ['content' => 'Très contente de mon pantalon.', 'rating' => 3])
        ->assertHasNoActionErrors()
        ->assertTableColumnFormattedStateSet('rating', '★★★☆☆', $review);

    expect($review->fresh()->content)->toBe('Très contente de mon pantalon.')
        ->and(homeSection('testimonials', 'author_name'))->toBe(['Lina']);

    Livewire::test(ManageTestimonials::class)
        ->call('updateTableColumnState', 'is_published', (string) $review->getKey(), false);

    expect($review->fresh()->is_published)->toBeFalse()
        ->and(homeSection('testimonials', 'author_name'))->toBe([]);
});

it('puts an article forward from the list of articles', function () {
    $this->actingAs(User::factory()->admin()->create());
    $product = Product::factory()->inStock()->create();
    HomePage::data();

    Livewire::test(ListProducts::class)
        ->call('updateTableColumnState', 'is_featured', (string) $product->getKey(), true);

    expect($product->fresh()->is_featured)->toBeTrue()
        ->and(homeSection('featured', 'id'))->toBe([$product->id]);
});

it('filters the articles put forward or on sale', function () {
    $this->actingAs(User::factory()->admin()->create());
    $featured = Product::factory()->featured()->create();
    $onSale = Product::factory()->state(['price' => 8000])->onSale(25)->create();
    $regular = Product::factory()->create();

    Livewire::test(ListProducts::class)
        ->filterTable('featured')
        ->assertCanSeeTableRecords([$featured])
        ->assertCanNotSeeTableRecords([$onSale, $regular]);

    Livewire::test(ListProducts::class)
        ->filterTable('on_sale')
        ->assertCanSeeTableRecords([$onSale])
        ->assertCanNotSeeTableRecords([$featured, $regular])
        ->assertTableColumnFormattedStateSet('price', '6 000 DA', $onSale)
        ->assertSee('-25 % · au lieu de 8 000 DA');
});

it('sorts the articles on the price customers pay', function () {
    $this->actingAs(User::factory()->admin()->create());
    $promo = Product::factory()->create(['price' => 9000, 'sale_price' => 4000]);
    $regular = Product::factory()->create(['price' => 6000]);
    $planned = Product::factory()->create(['price' => 5000, 'sale_price' => 1000, 'sale_starts_at' => now()->addWeek()]);

    Livewire::test(ListProducts::class)
        ->sortTable('price')
        ->assertCanSeeTableRecords([$promo, $planned, $regular], inOrder: true)
        ->sortTable('price', 'desc')
        ->assertCanSeeTableRecords([$regular, $planned, $promo], inOrder: true);
});

it('asks what a banner image says when the banner has no title', function () {
    $this->actingAs(User::factory()->admin()->create());

    Livewire::test(ManageBanners::class)
        ->callAction('create', data: ['image' => UploadedFile::fake()->image('soldes.jpg', 1920, 720)])
        ->assertHasActionErrors(['image_alt' => 'required']);

    Livewire::test(ManageBanners::class)
        ->callAction('create', data: [
            'image' => UploadedFile::fake()->image('soldes.jpg', 1920, 720),
            'image_alt' => 'Soldes d’été : jusqu’à -50 %',
        ])
        ->assertHasNoActionErrors();

    expect(Banner::sole()->image_alt)->toBe('Soldes d’été : jusqu’à -50 %');
});

it('sets a promotion, the « coup de cœur » and the collections of an article', function () {
    $this->actingAs(User::factory()->admin()->create());
    $collection = ProductCollection::create(['title' => 'Soldes d’hiver']);
    $product = Product::factory()->inStock()->create(['price' => 8000, 'category_id' => Category::first()->id]);

    Livewire::test(EditProduct::class, ['record' => $product->getRouteKey()])
        ->fillForm([
            'is_featured' => true,
            'featured_position' => 1,
            'sale_price' => 6000,
            'sale_starts_at' => now()->subDay()->format('Y-m-d H:i:s'),
            'sale_ends_at' => now()->addWeek()->format('Y-m-d H:i:s'),
            'collections' => [$collection->id],
        ])
        ->call('save')
        ->assertHasNoFormErrors();

    $product->refresh();
    expect($product->is_featured)->toBeTrue()
        ->and($product->featured_position)->toBe(1)
        ->and($product->is_on_sale)->toBeTrue()
        ->and($product->current_price)->toBe('6000.00')
        ->and($product->discount_percent)->toBe(25)
        ->and($product->collections->pluck('id')->all())->toBe([$collection->id])
        ->and(homeSection('on_sale', 'id'))->toBe([$product->id]);
});

it('refuses a sale price that is not below the price', function () {
    $this->actingAs(User::factory()->admin()->create());
    $product = Product::factory()->create(['price' => 5000, 'category_id' => Category::first()->id]);

    Livewire::test(EditProduct::class, ['record' => $product->getRouteKey()])
        ->fillForm(['sale_price' => 5000])
        ->call('save')
        ->assertHasFormErrors(['sale_price' => 'lt'])
        ->assertSee('Le prix promotionnel doit être inférieur au prix de vente.');

    expect($product->fresh()->sale_price)->toBeNull();
});

it('refuses a promotion that ends before it starts', function () {
    $this->actingAs(User::factory()->admin()->create());
    $product = Product::factory()->create(['price' => 5000, 'category_id' => Category::first()->id]);

    Livewire::test(EditProduct::class, ['record' => $product->getRouteKey()])
        ->fillForm([
            'sale_price' => 4000,
            'sale_starts_at' => '2026-11-10 00:00:00',
            'sale_ends_at' => '2026-11-01 00:00:00',
        ])
        ->call('save')
        ->assertHasFormErrors(['sale_ends_at' => 'after'])
        ->assertSee('La fin de la promotion doit être après son début.');

    expect($product->fresh()->sale_price)->toBeNull();
});

it('refuses a sale price of 0 DA', function () {
    $this->actingAs(User::factory()->admin()->create());
    $product = Product::factory()->create(['price' => 5000, 'category_id' => Category::first()->id]);

    Livewire::test(EditProduct::class, ['record' => $product->getRouteKey()])
        ->fillForm(['sale_price' => 0])
        ->call('save')
        ->assertHasFormErrors(['sale_price' => 'min'])
        ->assertSee('Le prix promotionnel doit être supérieur à 0 DA. Laissez vide s’il n’y a pas de promotion.');

    expect($product->fresh()->sale_price)->toBeNull();
});

it('refuses an SVG image for a banner', function () {
    $this->actingAs(User::factory()->admin()->create());

    Livewire::test(ManageBanners::class)
        ->callAction('create', data: [
            'image' => UploadedFile::fake()->create('soldes.svg', 10, 'image/svg+xml'),
            'title' => 'Soldes',
        ])
        ->assertHasActionErrors(['image']);

    expect(Banner::count())->toBe(0);
});

it('explains validation errors in French in the dashboard', function () {
    $this->actingAs(User::factory()->admin()->create());
    // As SetAdminLocale does for every dashboard request.
    app()->setLocale('fr');

    Livewire::test(ManageBanners::class)
        ->callAction('create', data: ['title' => 'Sans image'])
        ->assertHasActionErrors(['image' => fn (array $rules, array $messages): bool => $rules === ['required']
            && str_contains($messages[0], 'est obligatoire')]);

    expect(Banner::count())->toBe(0);
});

it('refuses a collection name without any letter or digit', function () {
    $this->actingAs(User::factory()->admin()->create());

    Livewire::test(ManageProductCollections::class)
        ->callAction('create', data: ['title' => '★ ★ ★'])
        ->assertHasActionErrors(['title' => 'Le nom doit contenir au moins une lettre ou un chiffre.']);

    expect(ProductCollection::count())->toBe(0);
});
