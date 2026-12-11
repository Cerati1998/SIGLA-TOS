<x-layouts::app title="Checkpoints" :breadcrumbs="[
    ['name' => 'Inicio', 'route' => route('intranet.dashboard')],
    ['name' => 'Checkpoints'],
]">
    @cannot(\App\Enums\Permission::CheckpointsViewAll->value)
        <p class="m-0 rounded-card bg-badge-info px-4 py-3 text-base text-badge-info-ink">Ves solo los checkpoints que hiciste tú.</p>
    @endcannot

    <x-panel.list-card>
        <livewire:tables.checkpoints-table />
    </x-panel.list-card>
</x-layouts::app>
