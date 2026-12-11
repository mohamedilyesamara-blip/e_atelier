<?php

namespace App\Http\Controllers;

use App\Enums\OrderStatus;
use App\Models\OrderItem;
use App\Models\Product;
use App\Support\ProductImages;
use Closure;
use Illuminate\Contracts\Validation\Validator as ValidatorContract;
use Illuminate\Database\Query\Builder;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Date;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Validator;
use Illuminate\Validation\Rule;

class ProductController extends Controller
{
    private const RELATED_PRODUCTS = 4;

    public function index(Request $request): JsonResponse
    {
        $products = Product::with(['category', 'variants'])
            ->when($request->query('category'), fn ($query, $slug) => $query
                ->whereHas('category', fn ($category) => $category->where('slug', $slug)))
            ->when($request->query('collection'), fn ($query, $slug) => $query
                ->whereHas('collections', fn ($collection) => $collection->active()->where('slug', $slug)))
            ->when($request->boolean('promo'), fn ($query) => $query->onSale())
            ->orderBy('id')
            ->get();

        return response()->json($products);
    }

    public function show(Product $product): JsonResponse
    {
        return response()->json($product->load(['category', 'variants']));
    }

    /**
     * Other products of the same category: best sellers first (cancelled orders excluded),
     * then the ones with the most pieces in stock.
     */
    public function related(Product $product): JsonResponse
    {
        if ($product->category_id === null) {
            return response()->json([]);
        }

        $related = Product::query()
            ->where('category_id', $product->category_id)
            ->whereKeyNot($product->getKey())
            ->addSelect(['sold_quantity' => OrderItem::query()
                ->selectRaw('COALESCE(SUM(order_items.quantity), 0)')
                ->join('orders', 'orders.id', '=', 'order_items.order_id')
                ->whereColumn('order_items.product_id', 'products.id')
                ->where('orders.status', '!=', OrderStatus::Cancelled)])
            ->withSum('variants as stock_quantity', 'stock')
            ->orderByDesc('sold_quantity')
            ->orderByDesc('stock_quantity')
            ->orderByDesc('id')
            ->limit(self::RELATED_PRODUCTS)
            ->get()
            ->makeHidden(['sold_quantity', 'stock_quantity']);

        return response()->json($related);
    }

    public function store(Request $request): JsonResponse
    {
        $data = $this->validateProduct($request, creating: true);

        $product = DB::transaction(function () use ($data): Product {
            $variants = $data['variants'] ?? [];
            unset($data['variants']);

            $product = Product::create($data);
            $this->replaceVariants($product, $variants);

            return $product->load(['category', 'variants']);
        });

        return response()->json($product, 201);
    }

    public function update(Request $request, Product $product): JsonResponse
    {
        $data = $this->validateProduct($request, product: $product);

        $product = DB::transaction(function () use ($data, $product): Product {
            $variants = $data['variants'] ?? null;
            unset($data['variants']);

            $product->update($data);

            if ($variants !== null) {
                $this->replaceVariants($product, $variants);
            }

            return $product->refresh()->load(['category', 'variants']);
        });

        return response()->json($product);
    }

    public function destroy(Product $product): JsonResponse
    {
        $product->delete();

        return response()->json(null, 204);
    }

    /**
     * @return array<string, mixed>
     */
    private function validateProduct(Request $request, bool $creating = false, ?Product $product = null): array
    {
        $rules = [
            'category_id' => ['sometimes', 'nullable', 'integer', 'exists:categories,id'],
            'title' => [...($creating ? ['required'] : ['sometimes', 'required']), 'string', 'max:255'],
            'description' => ['sometimes', 'nullable', 'string'],
            'price' => [...($creating ? ['required'] : ['sometimes', 'required']), 'numeric', 'min:0'],
            'sale_price' => ['sometimes', 'nullable', 'numeric', 'gt:0'],
            'sale_starts_at' => ['sometimes', 'nullable', 'date'],
            'sale_ends_at' => ['sometimes', 'nullable', 'date'],
            'is_featured' => ['sometimes', 'boolean'],
            'featured_position' => ['sometimes', 'nullable', 'integer', 'min:0'],
            'images' => [
                'sometimes', 'nullable', 'string', 'max:2048',
                function (string $attribute, mixed $value, Closure $fail): void {
                    if (is_string($value) && count(ProductImages::urls($value)) > Product::MAX_IMAGES) {
                        $fail('Un article peut avoir '.Product::MAX_IMAGES.' photos au maximum.');
                    }
                },
            ],
            'variants' => ['sometimes', 'array'],
            'variants.*.id' => ['sometimes', 'integer', 'distinct'],
            'variants.*.size' => ['required_with:variants', 'string', 'max:20'],
            'variants.*.color' => ['required_with:variants', 'string', 'max:50'],
            'variants.*.color_code' => ['sometimes', 'nullable', 'regex:/^#[0-9A-Fa-f]{6}$/'],
            'variants.*.stock' => ['required_with:variants', 'integer', 'min:0'],
        ];

        if ($creating) {
            $rules['variants.*.id'][] = 'prohibited';
        } elseif ($product !== null) {
            $rules['variants.*.id'][] = Rule::exists('product_variants', 'id')
                ->where(fn (Builder $query) => $query->where('product_id', $product->id));
        }

        $validator = Validator::make($request->all(), $rules);
        $validator->after(function ($validator) use ($request): void {
            $seen = [];

            foreach ($request->input('variants', []) as $index => $variant) {
                if (! isset($variant['size'], $variant['color'])) {
                    continue;
                }

                $key = mb_strtolower(trim($variant['size'])."\0".trim($variant['color']));

                if (isset($seen[$key])) {
                    $validator->errors()->add(
                        "variants.{$index}.color",
                        'La combinaison taille/couleur doit être unique pour ce produit.'
                    );
                }

                $seen[$key] = true;
            }
        });
        $validator->after(fn ($validator) => $this->validatePromotion($validator, $request, $product));

        return $validator->validate();
    }

    /**
     * The sale price must stay below the price and the promotion must end after it starts.
     * On update, a field left out of the request keeps its stored value.
     */
    private function validatePromotion(ValidatorContract $validator, Request $request, ?Product $product): void
    {
        if ($validator->errors()->hasAny(['price', 'sale_price', 'sale_starts_at', 'sale_ends_at'])) {
            return;
        }

        $value = fn (string $field): mixed => $request->has($field) ? $request->input($field) : $product?->getAttribute($field);

        $price = $value('price');
        $salePrice = $value('sale_price');

        if ($salePrice !== null && $price !== null && (float) $salePrice >= (float) $price) {
            $validator->errors()->add('sale_price', 'Le prix promotionnel doit être inférieur au prix de vente.');
        }

        $startsAt = $value('sale_starts_at');
        $endsAt = $value('sale_ends_at');

        if ($startsAt !== null && $endsAt !== null && Date::parse($endsAt)->lte(Date::parse($startsAt))) {
            $validator->errors()->add('sale_ends_at', 'La fin de la promotion doit être après son début.');
        }
    }

    /**
     * Replaces the product's full variant list with the supplied list.
     *
     * @param  array<int, array{id?: int, size: string, color: string, color_code?: ?string, stock: int}>  $variants
     */
    private function replaceVariants(Product $product, array $variants): void
    {
        $variantIds = collect($variants)
            ->pluck('id')
            ->filter()
            ->all();

        if ($variantIds === []) {
            $product->variants()->delete();
        } else {
            $product->variants()->whereNotIn('id', $variantIds)->delete();
        }

        foreach ($variants as $variant) {
            $attributes = [
                'size' => $variant['size'],
                'color' => $variant['color'],
                'color_code' => $variant['color_code'] ?? null,
                'stock' => $variant['stock'],
            ];

            if (isset($variant['id'])) {
                $product->variants()
                    ->whereKey($variant['id'])
                    ->update($attributes);
            } else {
                $product->variants()->create($attributes);
            }
        }
    }
}
