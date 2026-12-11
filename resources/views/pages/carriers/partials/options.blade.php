@can(\App\Enums\Permission::CarriersManage->value)
    <x-panel.create-button x-on:click="$openModal('carrier-create')">Nuevo</x-panel.create-button>
@endcan
