<?php

use App\Http\Controllers\CategoryController;
use App\Http\Controllers\CollectionController;
use App\Http\Controllers\ContactController;
use App\Http\Controllers\HomeController;
use App\Http\Controllers\OrderController;
use App\Http\Controllers\ProductController;
use App\Http\Controllers\WilayaController;
use Illuminate\Support\Facades\Route;

Route::get('/test', function () {
    return response()->json([
        'message' => 'Laravel fonctionne !',
    ]);
});

Route::get('home', HomeController::class);

Route::apiResource('categories', CategoryController::class)->only(['index', 'show']);
Route::apiResource('products', ProductController::class)->only(['index', 'show']);
Route::get('products/{product}/related', [ProductController::class, 'related']);

// Collections, banners and customer reviews are only created from the dashboard.
Route::get('collections', [CollectionController::class, 'index']);
Route::get('collections/{slug}', [CollectionController::class, 'show']);

Route::get('wilayas', [WilayaController::class, 'index']);
Route::post('orders', [OrderController::class, 'store'])->middleware('throttle:10,1');

Route::post('contact', [ContactController::class, 'store'])->middleware('throttle:5,1');

// Changing the catalogue through the API is reserved to administrators.
Route::middleware(['auth:sanctum', 'admin'])->group(function () {
    Route::apiResource('categories', CategoryController::class)->except(['index', 'show']);
    Route::apiResource('products', ProductController::class)->except(['index', 'show']);
});
