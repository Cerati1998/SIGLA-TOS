@php([$day, $time] = explode(' ', $movement->happenedAt()))
<span class="flex flex-col">
    <span>{{ $day }}</span>
    <small class="text-caption text-ink-muted">{{ $time }}</small>
</span>
