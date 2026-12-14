<?php

namespace App\Actions\Vessels;

use App\Models\Vessel;

class SearchVesselOptions
{
    /**
     * How many vessels a search returns at most.
     */
    public const int LIMIT = 20;

    /**
     * Get the vessels to choose from in an asynchronous select: the active ones whose name or IMO number matches the
     * search, or, to show a value already chosen, the selected one even if it was deactivated (H58).
     *
     * @param  array<int, int|string>  $selected  The ids already chosen, to show their names.
     * @return array<int, array{id: int, name: string, description: string}>
     */
    public function handle(?string $search, array $selected = []): array
    {
        $search = trim((string) $search);

        $query = $selected !== []
            ? Vessel::withTrashed()->whereKey(array_map('intval', $selected))
            : Vessel::query()->when($search !== '', fn ($query) => $query->where(
                fn ($query) => $query->where('name', 'like', '%'.$search.'%')->orWhere('imo_number', 'like', '%'.$search.'%'),
            ));

        return $query
            ->orderBy('name')
            ->limit(self::LIMIT)
            ->get(['id', 'name', 'type', 'imo_number', 'deleted_at'])
            ->map(fn (Vessel $vessel): array => [
                'id' => $vessel->id,
                'name' => $vessel->trashed() ? "{$vessel->name} (desactivada)" : $vessel->name,
                'description' => collect([$vessel->type?->label(), $vessel->imo_number === null ? null : 'IMO '.$vessel->imo_number])->filter()->implode(' · '),
            ])
            ->all();
    }
}
