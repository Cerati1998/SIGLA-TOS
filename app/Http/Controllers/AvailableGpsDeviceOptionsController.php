<?php

namespace App\Http\Controllers;

use App\Actions\GpsDevices\SearchAvailableGpsDeviceOptions;
use App\Models\User;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;

class AvailableGpsDeviceOptionsController extends Controller
{
    /**
     * Return the available GPS devices for the asynchronous select of the lock of a kit (H44). It is a POST, like the
     * other selects.
     */
    public function __invoke(Request $request, SearchAvailableGpsDeviceOptions $searchAvailableGpsDeviceOptions): JsonResponse
    {
        $validated = $request->validate([
            'search' => ['nullable', 'string', 'max:50'],
            'selected' => ['nullable', 'array'],
            'selected.*' => ['integer'],
            'taken' => ['nullable', 'array'],
            'taken.*' => ['integer'],
        ]);

        /** @var User $user */
        $user = $request->user();

        return response()->json($searchAvailableGpsDeviceOptions->handle(
            $user,
            $validated['search'] ?? null,
            $validated['selected'] ?? [],
            $validated['taken'] ?? [],
        ));
    }
}
