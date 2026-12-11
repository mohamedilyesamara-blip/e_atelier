<?php

namespace App\Models;

use App\Enums\OrderStatus;
use App\Support\HomePage;
use Illuminate\Database\Eloquent\Casts\Attribute;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\HasMany;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Str;
use InvalidArgumentException;

class Order extends Model
{
    public const PAYMENT_CASH_ON_DELIVERY = 'cash_on_delivery';

    protected $fillable = [
        'reference',
        'status',
        'payment_method',
        'first_name',
        'last_name',
        'phone',
        'email',
        'address',
        'wilaya_id',
        'wilaya_name',
        'commune',
        'note',
        'delivery_price',
        'total',
    ];

    protected $attributes = [
        'status' => 'processing',
        'payment_method' => self::PAYMENT_CASH_ON_DELIVERY,
    ];

    protected function casts(): array
    {
        return [
            'status' => OrderStatus::class,
            'delivery_price' => 'decimal:2',
            'total' => 'decimal:2',
        ];
    }

    protected static function booted(): void
    {
        static::creating(function (Order $order): void {
            $order->reference ??= self::generateReference();
        });

        // Orders feed the homepage best sellers, where cancelled ones don't count.
        static::created(fn () => HomePage::forget());
        static::updated(function (Order $order): void {
            if ($order->wasChanged('status')) {
                HomePage::forget();
            }
        });
    }

    public static function generateReference(): string
    {
        do {
            $reference = 'CMD-'.now()->format('ymd').'-'.Str::upper(Str::random(5));
        } while (self::where('reference', $reference)->exists());

        return $reference;
    }

    public function items(): HasMany
    {
        return $this->hasMany(OrderItem::class);
    }

    public function wilaya(): BelongsTo
    {
        return $this->belongsTo(Wilaya::class);
    }

    /**
     * Price of the articles alone: the total also includes delivery.
     *
     * @return Attribute<float, never>
     */
    protected function subtotal(): Attribute
    {
        return Attribute::get(fn (): float => round((float) $this->total - (float) $this->delivery_price, 2));
    }

    /**
     * Whether the customer gave a map link (Google Maps…) rather than a written address.
     *
     * @return Attribute<bool, never>
     */
    protected function addressIsLink(): Attribute
    {
        return Attribute::get(fn (): bool => (bool) preg_match('#^https?://\S+$#i', (string) $this->address));
    }

    /**
     * @return Attribute<string, never>
     */
    protected function customerName(): Attribute
    {
        return Attribute::get(fn (): string => trim("{$this->first_name} {$this->last_name}"));
    }

    /**
     * Moves the order to a new status. Cancelling puts the ordered pieces back in stock.
     */
    public function transitionTo(OrderStatus $status): void
    {
        if (! $this->status->canMoveTo($status)) {
            throw new InvalidArgumentException(
                "Une commande « {$this->status->getLabel()} » ne peut pas passer à « {$status->getLabel()} »."
            );
        }

        DB::transaction(function () use ($status): void {
            if ($status === OrderStatus::Cancelled) {
                $this->items()->with('variant')->get()->each(
                    fn (OrderItem $item) => $item->variant?->increment('stock', $item->quantity)
                );
            }

            $this->update(['status' => $status]);
        });
    }
}
