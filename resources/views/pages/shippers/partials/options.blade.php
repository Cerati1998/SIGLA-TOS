@can(\App\Enums\Permission::ShippersManage->value)
    <x-panel.create-button x-on:click="$openModal('shipper-create')">Nuevo embarcador</x-panel.create-button>
@endcan
