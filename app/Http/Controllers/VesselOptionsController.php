<?php

namespace App\Http\Controllers;

use App\Actions\Vessels\SearchVesselOptions;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;

class VesselOptionsController extends Controller
{
    /**
     * Return the vessels for the asynchronous select of the vessel calls (H58).
     */
    public function __invoke(Request $request, SearchVesselOptions $searchVesselOptions): JsonResponse
    {
        $validated = $request->validate([
            'search' => ['nullable', 'string', 'max:100'],
            'selected' => ['nullable', 'array'],
            'selected.*' => ['integer'],
        ]);

        return response()->json($searchVesselOptions->handle($validated['search'] ?? null, $validated['selected'] ?? []));
    }
}
