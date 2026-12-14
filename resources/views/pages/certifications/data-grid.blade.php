@props(['data'])

<dl class="m-0 grid grid-cols-2 gap-4 md:grid-cols-4">
    @foreach ($data as $label => $detail)
        <div wire:key="data-{{ $loop->index }}" class="flex min-w-0 flex-col gap-0.5">
            <dt class="text-xs tracking-wider text-ink-muted uppercase">{{ $label }}</dt>
            {{-- A detail given as a pair shows its second part below, smaller, as the RUC under a business name. --}}
            @if (is_array($detail))
                <dd class="m-0 break-words">{{ $detail[0] }}<span class="block text-sm text-ink-muted">{{ $detail[1] }}</span></dd>
            @else
                <dd class="m-0 break-words">{{ $detail }}</dd>
            @endif
        </div>
    @endforeach
</dl>
