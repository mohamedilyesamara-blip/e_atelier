<?php

namespace App\Http\Controllers;

use App\Support\HomePage;
use Illuminate\Http\JsonResponse;

class HomeController extends Controller
{
    /**
     * Everything the shop homepage shows, in a single call.
     */
    public function __invoke(): JsonResponse
    {
        return response()->json(HomePage::data());
    }
}
