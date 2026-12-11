<?php

namespace App\Models;

use App\Models\Concerns\HasImageVariants;
use App\Models\Concerns\RefreshesHomePage;
use App\Support\ProductImages;
use Database\Factories\ProductFactory;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Database\Eloquent\Casts\Attribute;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\BelongsToMany;
use Illuminate\Database\Eloquent\Relations\HasMany;

class Product extends Model
{
    /** @use HasFactory<ProductFactory> */
    use HasFactory, HasImageVariants, RefreshesHomePage;

    public const MAX_IMAGES = 5;

    protected $fillable = [
        'category_id',
        'title',
        'description',
        'price',
        'sale_price',
        'sale_starts_at',
        'sale_ends_at',
        'images',
        'is_featured',
        'featured_position',
    ];

    protected $attributes = [
        'is_featured' => false,
    ];

    protected $appends = [
        'current_price',
        'is_on_sale',
        'discount_percent',
        'photos',
    ];

    protected function casts(): array
    {
        return [
            'price' => 'decimal:2',
            'sale_price' => 'decimal:2',
            'sale_starts_at' => 'datetime',
            'sale_ends_at' => 'datetime',
            'is_featured' => 'boolean',
            'featured_position' => 'integer',
        ];
    }

    /**
     * A product leaving the "coups de cœur" loses its rank; one joining them without a rank goes last.
     */
    protected static function booted(): void
    {
        static::saving(function (Product $product): void {
            if (! $product->is_featured) {
                $product->featured_position = null;
            } elseif ($product->featured_position === null && $product->isDirty('is_featured')) {
                $product->featured_position = (int) static::query()
                    ->where('is_featured', true)
                    ->when($product->exists, fn (Builder $query) => $query->whereKeyNot($product->getKey()))
                    ->max('featured_position') + 1;
            }
        });
    }

    /**
     * A promotion stays private until it starts: while it is not running (planned or over),
     * the JSON shows neither its price nor its dates. The dashboard reads the attributes directly.
     */
    public function toArray(): array
    {
        $array = parent::toArray();

        if (! $this->is_on_sale) {
            foreach (['sale_price', 'sale_starts_at', 'sale_ends_at'] as $field) {
                if (array_key_exists($field, $array)) {
                    $array[$field] = null;
                }
            }
        }

        return $array;
    }

    /**
     * Cart thumbnails, product cards and the product page.
     */
    public function imageSizes(): array
    {
        return ['images' => ['sm' => 200, 'md' => 600, 'lg' => 1600]];
    }

    public function imagePaths(mixed $value): array
    {
        return ProductImages::toDiskPaths($value);
    }

    /**
     * Photos are stored in a JSON list (with or without escaped slashes): a product still shows
     * one when its file name appears in its list.
     */
    protected function imageIsUsed(string $attribute, string $path): bool
    {
        return static::query()->where($attribute, 'like', '%'.basename($path).'%')->exists();
    }

    public function category(): BelongsTo
    {
        return $this->belongsTo(Category::class);
    }

    public function variants(): HasMany
    {
        return $this->hasMany(ProductVariant::class);
    }

    public function collections(): BelongsToMany
    {
        return $this->belongsToMany(ProductCollection::class, 'collection_product', 'product_id', 'collection_id')
            ->withTimestamps();
    }

    /**
     * "Coups de cœur" in the order chosen from the dashboard; unnumbered ones last, latest edited first.
     */
    public function scopeFeatured(Builder $query): void
    {
        $query->where('is_featured', true)
            ->orderByRaw('featured_position IS NULL')
            ->orderBy('featured_position')
            ->orderByDesc('updated_at');
    }

    /**
     * Products customers can still order: at least one size/colour has pieces left.
     */
    public function scopeInStock(Builder $query): void
    {
        $query->whereHas('variants', fn (Builder $query) => $query->where('stock', '>', 0));
    }

    /**
     * Products whose promotion is running right now: the same rule as `is_on_sale`, in SQL.
     */
    public function scopeOnSale(Builder $query): void
    {
        $now = now();

        $query->whereNotNull('sale_price')
            ->where('sale_price', '>', 0)
            ->whereColumn('sale_price', '<', 'price')
            ->where(fn (Builder $query) => $query->whereNull('sale_starts_at')->orWhere('sale_starts_at', '<=', $now))
            ->where(fn (Builder $query) => $query->whereNull('sale_ends_at')->orWhere('sale_ends_at', '>=', $now));
    }

    /**
     * Sorts on `current_price`: the sale price while the promotion runs, the regular price otherwise.
     */
    public function scopeOrderByCurrentPrice(Builder $query, string $direction = 'asc'): void
    {
        $now = now();

        $query->orderByRaw(
            'CASE WHEN sale_price IS NOT NULL AND sale_price > 0 AND sale_price < price'
            .' AND (sale_starts_at IS NULL OR sale_starts_at <= ?)'
            .' AND (sale_ends_at IS NULL OR sale_ends_at >= ?)'
            .' THEN sale_price ELSE price END '.(strtolower($direction) === 'desc' ? 'desc' : 'asc'),
            [$now, $now],
        );
    }

    /**
     * A promotion runs when its price is above 0 and below the regular price, and today is within
     * its optional dates. "Now" is cut to the second, like the stored dates, to agree with `onSale()`.
     *
     * @return Attribute<bool, never>
     */
    protected function isOnSale(): Attribute
    {
        return Attribute::get(function (): bool {
            $now = now()->startOfSecond();

            return $this->sale_price !== null
                && (float) $this->sale_price > 0
                && (float) $this->sale_price < (float) $this->price
                && ($this->sale_starts_at === null || $this->sale_starts_at->lte($now))
                && ($this->sale_ends_at === null || $this->sale_ends_at->gte($now));
        });
    }

    /**
     * Each photo in display order, as `{ sm, md, lg }` URLs.
     *
     * @return Attribute<list<array<string, string>>, never>
     */
    protected function photos(): Attribute
    {
        return Attribute::get(fn (): array => ProductImages::photos($this->images, array_keys($this->imageSizes()['images'])));
    }

    /**
     * The price customers pay today, and the one orders are charged at.
     *
     * @return Attribute<string|null, never>
     */
    protected function currentPrice(): Attribute
    {
        return Attribute::get(fn (): ?string => $this->is_on_sale ? $this->sale_price : $this->price);
    }

    /**
     * Rounded down (past float noise: 8000 / 10000 is -20 %) and kept between 1 and 99,
     * so a promotion never reads "-0 %" or "-100 %".
     *
     * @return Attribute<int|null, never>
     */
    protected function discountPercent(): Attribute
    {
        return Attribute::get(fn (): ?int => $this->is_on_sale
            ? max(1, min(99, (int) floor(round((1 - (float) $this->sale_price / (float) $this->price) * 100, 6))))
            : null);
    }
}
