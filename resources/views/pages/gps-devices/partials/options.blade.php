@can(\App\Enums\Permission::GpsDevicesManage->value)
    <x-panel.create-button x-on:click="$openModal('gps-device-create')">Nuevo</x-panel.create-button>
@endcan
