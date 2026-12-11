@can(\App\Enums\Permission::AnnouncementsCreate->value)
    <x-panel.create-button :href="route('intranet.security-device-announcements.create')" wire:navigate>Nuevo</x-panel.create-button>
@endcan
