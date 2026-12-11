<?php

namespace App\Http\Controllers;

use App\Models\Wilaya;
use Illuminate\Http\JsonResponse;

class WilayaController extends Controller
{
    /**
     * The wilayas the shop delivers to, with their delivery price (null: quoted by phone).
     */
    public function index(): JsonResponse
    {
        return response()->json(
            Wilaya::delivered()->orderBy('code')->get(['id', 'code', 'name', 'delivery_price'])
        );
    }
}
