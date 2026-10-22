<?php

namespace App\Http\Controllers;

use App\Models\Product;
use Illuminate\Database\Query\Builder;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Validator;
use Illuminate\Validation\Rule;

class ProductController extends Controller
{
    public function index(): JsonResponse
    {
        return response()->json(
            Product::with('variants')->orderBy('id')->get()
        );
    }

    public function show(Product $product): JsonResponse
    {
        return response()->json($product->load('variants'));
    }

    public function store(Request $request): JsonResponse
    {
        $data = $this->validateProduct($request, creating: true);

        $product = DB::transaction(function () use ($data): Product {
            $variants = $data['variants'] ?? [];
            unset($data['variants']);

            $product = Product::create($data);
            $this->replaceVariants($product, $variants);

            return $product->load('variants');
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

            return $product->refresh()->load('variants');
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
            'title' => [...($creating ? ['required'] : ['sometimes', 'required']), 'string', 'max:255'],
            'description' => ['sometimes', 'nullable', 'string'],
            'price' => [...($creating ? ['required'] : ['sometimes', 'required']), 'numeric', 'min:0'],
            'images' => ['sometimes', 'nullable', 'string', 'max:2048'],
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

        return $validator->validate();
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
