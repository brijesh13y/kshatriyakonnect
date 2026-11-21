<?php

namespace App\Http\Controllers;

use App\Models\Country;
use App\Models\State;
use Illuminate\Http\JsonResponse;

class LocationController extends Controller
{
    public function countries(): JsonResponse
    {
        return response()->json(
            Country::query()
                ->where('is_active', true)
                ->orderBy('name')
                ->get(['id', 'name', 'code']),
        );
    }

    public function states(Country $country): JsonResponse
    {
        abort_unless($country->is_active, 404);

        return response()->json(
            $country->states()
                ->where('is_active', true)
                ->orderBy('name')
                ->get(['id', 'name']),
        );
    }

    public function districts(State $state): JsonResponse
    {
        abort_unless($state->is_active && $state->country->is_active, 404);

        return response()->json(
            $state->districts()
                ->where('is_active', true)
                ->orderBy('name')
                ->get(['id', 'name']),
        );
    }
}
