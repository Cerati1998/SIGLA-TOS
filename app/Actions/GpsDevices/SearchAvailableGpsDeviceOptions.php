<?php

namespace App\Actions\GpsDevices;

use App\Enums\GpsDeviceStatus;
use App\Models\GpsDevice;
use App\Models\User;
use Illuminate\Database\Eloquent\Builder;

class SearchAvailableGpsDeviceOptions
{
    /**
     * How many devices a search returns at most.
     */
    public const int LIMIT = 20;

    /**
     * Get the GPS devices to choose from as the lock of a kit (H44, criteria 2 and 3): the available ones of the branch
     * of the user, of any category, searched by code, with their connectivity by their last report saved. The ones
     * already chosen for other kits are not offered. To show a value already chosen, the selected ones.
     *
     * @param  array<int, int|string>  $selected  The ids already chosen, to show their names.
     * @param  array<int, int|string>  $taken  The ids chosen for other kits of the same dispatch.
     * @return array<int, array{id: int, name: string, description: string}>
     */
    public function handle(User $user, ?string $search, array $selected = [], array $taken = []): array
    {
        $search = mb_strtoupper(trim((string) $search));

        return GpsDevice::query()
            ->with('gpsDeviceModel')
            ->where('branch_id', $user->branch_id)
            ->when(
                $selected !== [],
                fn (Builder $query) => $query->whereKey(array_map('intval', $selected)),
                fn (Builder $query) => $query
                    ->where('status', GpsDeviceStatus::Available)
                    ->whereKeyNot(array_map('intval', $taken))
                    ->when($search !== '', fn (Builder $query) => $query->where('code', 'like', "%{$search}%")),
            )
            ->orderBy('code')
            ->limit(self::LIMIT)
            ->get()
            ->map(fn (GpsDevice $gpsDevice): array => [
                'id' => $gpsDevice->id,
                'name' => "{$gpsDevice->code} · {$gpsDevice->gpsDeviceModel->name}",
                'description' => $gpsDevice->gpsDeviceModel->category->label().' · '.$gpsDevice->connectivity()->label(),
            ])
            ->all();
    }
}
