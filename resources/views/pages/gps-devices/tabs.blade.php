<nav class="flex gap-1 overflow-x-auto border-b border-line" aria-label="Vistas de dispositivos GPS">
    @foreach (['intranet.gps-devices.index' => 'Inventario', 'intranet.gps-devices.removed' => 'Retirados', 'intranet.gps-devices.movements' => 'Movimientos'] as $route => $label)
        <a
            href="{{ route($route) }}"
            wire:navigate
            wire:key="{{ $route }}"
            @if ($route === $current) aria-current="page" @endif
            @class([
                'inline-flex min-h-11 items-center gap-2 border-b-3 px-4 text-base whitespace-nowrap max-md:px-2.25 max-md:text-[0.9375rem]',
                'border-highlight font-semibold text-brand' => $route === $current,
                'border-transparent text-ink-muted hover:text-brand' => $route !== $current,
            ])
        >
            {{ $label }}
            @if ($route === 'intranet.gps-devices.removed' && $removedCount > 0)
                <x-status-badge variant="highlight">{{ $removedCount }}</x-status-badge>
            @endif
        </a>
    @endforeach
</nav>
