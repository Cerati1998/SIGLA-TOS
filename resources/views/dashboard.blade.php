<x-layouts::app title="Inicio" :breadcrumbs="[['name' => 'Inicio']]">
    @can(\App\Enums\Permission::DashboardView->value)
        <livewire:dashboard.overview />
    @else
        <flux:card class="flex min-h-70 items-center justify-center text-center text-base text-ink-muted">
            Bienvenido a SIGLA 2.0.
        </flux:card>
    @endcan
</x-layouts::app>
