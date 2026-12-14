@can(\App\Enums\Permission::VesselsManage->value)
    <x-panel.create-button x-on:click="$openModal('vessel-create')">Nueva nave</x-panel.create-button>
@endcan
