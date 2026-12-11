@if ($user->roles->isEmpty())
    <x-status-badge variant="neutral">Sin rol</x-status-badge>
@else
    {{ $user->roles->first()->name }}
@endif
