<?php

use App\Http\Controllers\ProductController;
use Illuminate\Support\Facades\Route;

Route::get('/test', function () {
    return response()->json([
        'message' => 'Laravel fonctionne !',
    ]);
});

Route::apiResource('products', ProductController::class);
