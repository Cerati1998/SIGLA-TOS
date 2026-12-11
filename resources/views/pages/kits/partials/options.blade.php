@can(\App\Enums\Permission::KitsCreate->value)
    <x-panel.create-button :href="route('intranet.kits.create')" wire:navigate>Nuevo</x-panel.create-button>
@endcan
