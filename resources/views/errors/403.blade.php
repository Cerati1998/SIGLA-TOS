{{-- The page of a user who opens a screen their role does not include (H24, criterion 9). --}}
@auth
    <x-layouts::app title="Sin permiso">
        <section class="mx-auto mt-18 flex w-full max-w-130 flex-col items-center gap-3.5 rounded-card bg-white px-8 py-10 text-center shadow-card max-md:mt-6 max-md:px-5">
            <span class="flex size-20 items-center justify-center rounded-full bg-badge-info text-brand">
                <x-feather name="lock" class="size-10" />
            </span>
            <span class="text-sm text-ink-muted">Error 403</span>
            <x-page-title>No tienes permiso para ver esta página</x-page-title>
            <p class="m-0 text-base text-ink-muted">Tu rol no incluye esta pantalla. Si la necesitas para tu trabajo, pídele al administrador que revise tu rol.</p>
            <flux:button variant="primary" :href="route('intranet.dashboard')" wire:navigate class="mt-2 h-11 text-base max-md:w-full">Ir al inicio</flux:button>
        </section>
    </x-layouts::app>
@else
    @section('title', 'Sin permiso')
    @section('code', '403')
    @section('message', 'No tienes permiso para ver esta página')
    @include('errors::minimal')
@endauth
