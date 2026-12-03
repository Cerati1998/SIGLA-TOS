@if ($removal !== null)
    <span class="flex max-w-52 flex-col whitespace-normal">
        <span>{{ $removal->happenedAt() }}</span>
        <small class="text-[0.8125rem] text-ink-muted">
            {{ $removal->created_at?->locale('es')->diffForHumans() }} · {{ $removal->user->name }}{{ $removal->removalOrigin() === \App\Enums\GpsDeviceRemovalOrigin::CheckpointAssumed ? ', al cerrar el checkpoint' : '' }}
        </small>
        @if ($removal->reason !== null)
            <small class="truncate text-[0.8125rem] text-ink-muted" title="{{ $removal->reason }}">{{ $removal->reason }}</small>
        @endif
    </span>
@else
    <span class="text-ink-muted">—</span>
@endif
