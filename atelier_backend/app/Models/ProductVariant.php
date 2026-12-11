<?php

namespace App\Models;

use App\Models\Concerns\RefreshesHomePage;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

class ProductVariant extends Model
{
    use RefreshesHomePage;

    protected $fillable = [
        'product_id',
        'size',
        'color',
        'color_code',
        'stock',
    ];

    protected function casts(): array
    {
        return [
            'stock' => 'integer',
        ];
    }

    public function product(): BelongsTo
    {
        return $this->belongsTo(Product::class);
    }
}
