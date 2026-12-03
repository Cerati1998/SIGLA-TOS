@php([$day, $time] = explode(' ', $movement->happenedAt()))
<span class="flex flex-col">
    <span>{{ $day }}</span>
    <small class="text-[0.8125rem] text-ink-muted">{{ $time }}</small>
</span>
