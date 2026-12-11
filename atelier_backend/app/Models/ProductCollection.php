<?php

namespace App\Models;

use App\Models\Concerns\HasImageVariants;
use App\Models\Concerns\RefreshesHomePage;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Database\Eloquent\Casts\Attribute;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsToMany;
use Illuminate\Support\Str;

/**
 * A themed selection of products ("Automne-Hiver 2026", "Fêtes et mariages"…). A product can
 * belong to several collections. Named so it doesn't clash with Laravel's Collection classes.
 */
class ProductCollection extends Model
{
    use HasImageVariants, RefreshesHomePage;

    protected $table = 'collections';

    protected $fillable = [
        'title',
        'slug',
        'description',
        'image',
        'is_active',
        'show_on_home',
        'position',
    ];

    protected $attributes = [
        'is_active' => true,
        'show_on_home' => true,
        'position' => 0,
    ];

    protected $appends = [
        'image_urls',
    ];

    protected function casts(): array
    {
        return [
            'is_active' => 'boolean',
            'show_on_home' => 'boolean',
            'position' => 'integer',
        ];
    }

    protected static function booted(): void
    {
        static::saving(function (ProductCollection $collection): void {
            if (blank($collection->slug)) {
                $collection->slug = Str::slug($collection->title);
            }
        });
    }

    public function products(): BelongsToMany
    {
        return $this->belongsToMany(Product::class, 'collection_product', 'collection_id', 'product_id')
            ->withTimestamps();
    }

    public function scopeActive(Builder $query): void
    {
        $query->where('is_active', true);
    }

    /**
     * Homepage cards and the collection page.
     */
    public function imageSizes(): array
    {
        return ['image' => ['md' => 600, 'lg' => 1600]];
    }

    /**
     * @return Attribute<array<string, string>|null, never>
     */
    protected function imageUrls(): Attribute
    {
        return Attribute::get(fn (): ?array => $this->imageSizeUrls('image'));
    }
}
