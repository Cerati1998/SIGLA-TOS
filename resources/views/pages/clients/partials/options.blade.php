@can(\App\Enums\Permission::ClientsManage->value)
    <x-panel.create-button x-on:click="$openModal('client-create')">Nuevo</x-panel.create-button>
@endcan
