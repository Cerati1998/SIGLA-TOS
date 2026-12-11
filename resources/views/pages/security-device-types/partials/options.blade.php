@can(\App\Enums\Permission::SecurityDeviceTypesManage->value)
    <x-panel.create-button x-on:click="$openModal('security-device-type-create')">Nuevo</x-panel.create-button>
@endcan
