<?php

namespace App\Http\Controllers;

use App\Models\ProductCollection;
use Illuminate\Http\JsonResponse;

/**
 * Collections are managed from the dashboard only: the API just reads the active ones.
 */
class CollectionController extends Controller
{
    public function index(): JsonResponse
    {
        $collections = ProductCollection::active()
            ->has('products')
            ->withCount('products')
            ->orderBy('position')
            ->orderBy('title')
            ->get()
            ->map(fn (ProductCollection $collection): array => $collection->only(['id', 'title', 'slug', 'description', 'image_urls', 'products_count']));

        return response()->json($collections);
    }

    public function show(string $slug): JsonResponse
    {
        $collection = ProductCollection::active()
            ->where('slug', $slug)
            ->with(['products' => fn ($query) => $query->with(['category', 'variants'])->orderBy('products.id')])
            ->firstOrFail();

        // Products have the same shape as in /api/products.
        $collection->products->makeHidden('pivot');

        return response()->json($collection);
    }
}
