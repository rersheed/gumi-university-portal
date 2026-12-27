<?php

namespace App\Http\Controllers;

use App\Models\Lga;
use Illuminate\Http\JsonResponse;

class LookupController extends Controller
{
    public function lgas(int $state): JsonResponse
    {
        return response()->json(
            Lga::query()->where('state_id', $state)->orderBy('name')->get(['id', 'name'])
        );
    }
}
