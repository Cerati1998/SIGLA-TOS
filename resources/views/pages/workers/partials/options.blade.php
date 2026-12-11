@can(\App\Enums\Permission::WorkersManage->value)
    <x-panel.create-button x-on:click="$openModal('worker-create')">Nuevo</x-panel.create-button>
@endcan
