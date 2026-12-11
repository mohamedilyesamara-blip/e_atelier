<?php

namespace App\Models;

use App\Models\Concerns\HasImageVariants;
use App\Models\Concerns\RefreshesHomePage;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Database\Eloquent\Casts\Attribute;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

/**
 * A customer review shown on the homepage. Reviews are only written from the dashboard.
 */
class Testimonial extends Model
{
    use HasImageVariants, RefreshesHomePage;

    protected $fillable = [
        'author_name',
        'author_city',
        'content',
        'rating',
        'photo',
        'product_id',
        'is_published',
        'position',
    ];

    protected $attributes = [
        'rating' => 5,
        'is_published' => true,
        'position' => 0,
    ];

    protected $appends = [
        'photo_url',
    ];

    protected function casts(): array
    {
        return [
            'rating' => 'integer',
            'is_published' => 'boolean',
            'position' => 'integer',
        ];
    }

    /**
     * The article the customer bought, if the shop linked one.
     */
    public function product(): BelongsTo
    {
        return $this->belongsTo(Product::class);
    }

    public function scopePublished(Builder $query): void
    {
        $query->where('is_published', true)
            ->orderBy('position')
            ->orderBy('id');
    }

    public function imageSizes(): array
    {
        return ['photo' => ['sm' => 200]];
    }

    /**
     * @return Attribute<string|null, never>
     */
    protected function photoUrl(): Attribute
    {
        return Attribute::get(fn (): ?string => $this->imageSizeUrls('photo')['sm'] ?? null);
    }
}
