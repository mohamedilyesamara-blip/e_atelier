<?php

namespace App\Support;

use App\Enums\OrderStatus;
use App\Models\Banner;
use App\Models\OrderItem;
use App\Models\Product;
use App\Models\ProductCollection;
use App\Models\Testimonial;
use Carbon\CarbonInterface;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Database\Eloquent\Collection;
use Illuminate\Support\Arr;
use Illuminate\Support\Facades\Cache;
use Illuminate\Support\Facades\Date;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Str;

/**
 * Everything the shop homepage shows, as chosen from the dashboard, in one cached payload
 * (`GET /api/home`). Models shown on the page clear the cache whenever they change.
 */
class HomePage
{
    private const CACHE_KEY = 'home-page';

    private const VERSION_KEY = 'home-page-version';

    private const CACHE_MINUTES = 10;

    private const PRODUCTS_PER_SECTION = 8;

    private const MAX_COLLECTIONS = 4;

    private const MAX_TESTIMONIALS = 9;

    private const POPULAR_DAYS = 30;

    /**
     * Product fields the homepage cards need, serialized as in `/api/products`.
     */
    private const PRODUCT_FIELDS = [
        'id',
        'title',
        'description',
        'price',
        'current_price',
        'is_on_sale',
        'discount_percent',
        'sale_ends_at',
        'images',
        'photos',
    ];

    /**
     * @return array<string, list<array<string, mixed>>>
     */
    public static function data(): array
    {
        $key = self::CACHE_KEY.':'.Cache::rememberForever(self::VERSION_KEY, fn (): string => Str::random(16));

        return Cache::remember($key, fn (): CarbonInterface => self::expiresAt(), fn (): array => self::build());
    }

    /**
     * Starts a new version of the cached page instead of deleting it: a visit that read the old
     * content just before a change then stores it under the old version, which nobody reads any
     * more (it expires on its own). Inside a transaction, only once it is committed.
     */
    public static function forget(): void
    {
        DB::afterCommit(fn () => Cache::forever(self::VERSION_KEY, Str::random(16)));
    }

    /**
     * @return array<string, list<array<string, mixed>>>
     */
    private static function build(): array
    {
        $featured = Product::featured()->inStock()->limit(self::PRODUCTS_PER_SECTION)->get();
        $newArrivals = self::newest()->limit(self::PRODUCTS_PER_SECTION)->get();

        return [
            'banners' => self::banners(),
            'featured' => self::products($featured),
            'collections' => ProductCollection::active()
                ->has('products')
                ->where('show_on_home', true)
                ->orderBy('position')
                ->orderBy('id')
                ->limit(self::MAX_COLLECTIONS)
                ->get()
                ->map(fn (ProductCollection $collection): array => $collection->only(['id', 'title', 'slug', 'description', 'image_urls']))
                ->all(),
            'on_sale' => self::products(Product::onSale()
                ->inStock()
                // Biggest discount first ("* 1.0" avoids an integer division on SQLite).
                ->orderByRaw('sale_price * 1.0 / price')
                ->orderByDesc('id')
                ->limit(self::PRODUCTS_PER_SECTION)
                ->get()),
            'new_arrivals' => self::products($newArrivals),
            'popular' => self::products(self::popular([...$featured->modelKeys(), ...$newArrivals->modelKeys()])),
            'testimonials' => Testimonial::published()
                ->with('product:id,title')
                ->limit(self::MAX_TESTIMONIALS)
                ->get()
                ->map(fn (Testimonial $testimonial): array => [
                    ...$testimonial->only(['id', 'author_name', 'author_city', 'content', 'rating', 'photo_url']),
                    'product' => $testimonial->product?->only(['id', 'title']),
                ])
                ->all(),
        ];
    }

    /**
     * Best sellers of the last 30 days, cancelled orders excluded. While there are only a few
     * orders, the list is topped up with products not already shown in the other sections (newest
     * first), and only then with the featured products and the newest ones.
     *
     * @param  list<int>  $shownIds  products of the "coups de cœur" and "nouveautés" sections
     * @return Collection<int, Product>
     */
    private static function popular(array $shownIds): Collection
    {
        $bestSellerIds = OrderItem::query()
            ->join('orders', 'orders.id', '=', 'order_items.order_id')
            ->where('orders.status', '!=', OrderStatus::Cancelled)
            ->where('orders.created_at', '>=', now()->subDays(self::POPULAR_DAYS))
            ->whereNotNull('order_items.product_id')
            ->groupBy('order_items.product_id')
            ->orderByRaw('SUM(order_items.quantity) DESC')
            ->orderByDesc('order_items.product_id')
            ->limit(self::PRODUCTS_PER_SECTION)
            ->pluck('order_items.product_id')
            ->all();

        $popular = Product::inStock()->findMany($bestSellerIds)
            ->sortBy(fn (Product $product): int => array_search($product->id, $bestSellerIds))
            ->values();

        foreach ([self::newest()->whereKeyNot($shownIds), Product::featured()->inStock(), self::newest()] as $fallback) {
            $missing = self::PRODUCTS_PER_SECTION - $popular->count();

            if ($missing <= 0) {
                break;
            }

            $popular = $popular->concat($fallback->whereKeyNot($popular->modelKeys())->limit($missing)->get());
        }

        return $popular;
    }

    /**
     * Visible banners, without a link to a collection that was deleted or hidden since
     * (the banner itself stays: only its button goes).
     *
     * @return list<array<string, mixed>>
     */
    private static function banners(): array
    {
        $activeSlugs = ProductCollection::active()->pluck('slug')->flip();

        return Banner::visible()
            ->get()
            ->map(function (Banner $banner) use ($activeSlugs): array {
                $data = $banner->only(['id', 'title', 'subtitle', 'image_alt', 'image_url', 'link_url', 'link_label']);

                if (preg_match('#^/collections/([^/?\#]+)#', (string) $data['link_url'], $match) && ! $activeSlugs->has(rawurldecode($match[1]))) {
                    $data['link_url'] = null;
                }

                return $data;
            })
            ->all();
    }

    /**
     * @return Builder<Product>
     */
    private static function newest(): Builder
    {
        return Product::query()->inStock()->orderByDesc('created_at')->orderByDesc('id');
    }

    /**
     * @param  Collection<int, Product>  $products
     * @return list<array<string, mixed>>
     */
    private static function products(Collection $products): array
    {
        return $products
            ->load('category')
            ->map(fn (Product $product): array => [
                ...Arr::only($product->toArray(), self::PRODUCT_FIELDS),
                'category' => $product->category?->only(['id', 'name', 'slug']),
            ])
            ->all();
    }

    /**
     * The cache lasts 10 minutes, or less when a promotion or a banner starts or ends sooner,
     * so scheduled content appears and disappears on time.
     */
    private static function expiresAt(): CarbonInterface
    {
        $now = now();

        $starts = [
            Product::where('sale_starts_at', '>', $now)->min('sale_starts_at'),
            Banner::where('starts_at', '>', $now)->min('starts_at'),
        ];

        // Promotions and banners are still shown at their exact end time, and hidden right after.
        $ends = [
            Product::where('sale_ends_at', '>=', $now)->min('sale_ends_at'),
            Banner::where('ends_at', '>=', $now)->min('ends_at'),
        ];

        return collect($starts)
            ->filter()
            ->map(fn (string $date): CarbonInterface => Date::parse($date))
            ->merge(collect($ends)->filter()->map(fn (string $date): CarbonInterface => Date::parse($date)->addSecond()))
            ->push($now->addMinutes(self::CACHE_MINUTES))
            ->min();
    }
}
