@can(\App\Enums\Permission::ProvidersManage->value)
    <x-panel.create-button x-on:click="$openModal('provider-create')">Nuevo</x-panel.create-button>
@endcan
