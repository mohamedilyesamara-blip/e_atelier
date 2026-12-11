<?php

namespace App\Models;

use App\Models\Concerns\HasImageVariants;
use App\Models\Concerns\RefreshesHomePage;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Database\Eloquent\Casts\Attribute;
use Illuminate\Database\Eloquent\Model;

/**
 * A slide of the homepage carousel, optionally scheduled (e.g. for the length of a promotion).
 */
class Banner extends Model
{
    use HasImageVariants, RefreshesHomePage;

    protected $fillable = [
        'title',
        'subtitle',
        'image',
        'image_alt',
        'link_url',
        'link_label',
        'is_active',
        'starts_at',
        'ends_at',
        'position',
    ];

    protected $attributes = [
        'is_active' => true,
        'position' => 0,
    ];

    protected $appends = [
        'image_url',
    ];

    protected function casts(): array
    {
        return [
            'is_active' => 'boolean',
            'starts_at' => 'datetime',
            'ends_at' => 'datetime',
            'position' => 'integer',
        ];
    }

    /**
     * Banners shown right now, in carousel order.
     */
    public function scopeVisible(Builder $query): void
    {
        $now = now();

        $query->where('is_active', true)
            ->where(fn (Builder $query) => $query->whereNull('starts_at')->orWhere('starts_at', '<=', $now))
            ->where(fn (Builder $query) => $query->whereNull('ends_at')->orWhere('ends_at', '>=', $now))
            ->orderBy('position')
            ->orderBy('id');
    }

    public function imageSizes(): array
    {
        return ['image' => ['lg' => 1920]];
    }

    /**
     * @return Attribute<string|null, never>
     */
    protected function imageUrl(): Attribute
    {
        return Attribute::get(fn (): ?string => $this->imageSizeUrls('image')['lg'] ?? null);
    }
}
