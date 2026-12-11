<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Builder;
use Illuminate\Database\Eloquent\Casts\Attribute;
use Illuminate\Database\Eloquent\Model;

class Wilaya extends Model
{
    protected $fillable = [
        'delivery_price',
        'delivers',
    ];

    protected function casts(): array
    {
        return [
            'code' => 'integer',
            'delivery_price' => 'decimal:2',
            'delivers' => 'boolean',
        ];
    }

    /**
     * @param  Builder<Wilaya>  $query
     */
    public function scopeDelivered(Builder $query): void
    {
        $query->where('delivers', true);
    }

    /**
     * "16 - Alger", as customers look a wilaya up.
     *
     * @return Attribute<string, never>
     */
    protected function label(): Attribute
    {
        return Attribute::get(fn (): string => sprintf('%02d - %s', $this->code, $this->name));
    }
}
