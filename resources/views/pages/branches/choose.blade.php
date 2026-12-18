<x-layouts::auth title="Cambiar sucursal" wide>
    <div class="flex flex-col items-center gap-6">
        <x-auth-header
            title="¿Con qué sucursal deseas trabajar?"
            :description="session('company.name').' · Las listas, los reportes y lo que registres usarán la sucursal que elijas.'"
        />

        <ul class="flex w-full flex-wrap justify-center gap-4 max-md:flex-col" aria-label="Sucursales">
            @foreach ($branches as $branch)
                @php($isCurrent = $branch->id === $currentBranchId)
                <li class="md:w-45">
                    <form method="POST" action="{{ route('intranet.branches.switch', $branch) }}">
                        @csrf
                        <button
                            type="submit"
                            @disabled($isCurrent)
                            @if ($isCurrent) aria-current="true" @endif
                            aria-label="{{ $branch->name }}{{ $isCurrent ? ', sucursal actual' : '' }}"
                            @class([
                                'relative flex w-full items-center gap-3.5 rounded-card border bg-white px-3.5 py-3 text-start text-base text-ink md:min-h-37.5 md:flex-col md:justify-center md:gap-3 md:px-3.5 md:py-5 md:text-center',
                                'cursor-pointer border-ink-muted hover:border-brand' => ! $isCurrent,
                                'border-2 border-brand bg-brand/5' => $isCurrent,
                            ])
                        >
                            @if ($isCurrent)
                                <span class="rounded-full bg-brand px-2 py-px text-xs font-medium text-white max-md:order-last max-md:ms-auto md:absolute md:end-2 md:top-2">Actual</span>
                            @endif
                            <i @class(['fa-solid fa-building text-3xl md:text-4xl', 'text-brand' => $isCurrent, 'text-ink' => ! $isCurrent]) aria-hidden="true"></i>
                            <span class="flex flex-col">
                                <span class="font-semibold">{{ $branch->name }}</span>
                                <small class="text-sm text-ink-muted">{{ $branch->code }}</small>
                            </span>
                        </button>
                    </form>
                </li>
            @endforeach
        </ul>

        <div class="flex items-center gap-6 text-base">
            <a href="{{ route('intranet.dashboard') }}" wire:navigate class="inline-flex min-h-11 items-center text-brand hover:text-highlight">Volver al inicio</a>
            <form method="POST" action="{{ route('logout') }}">
                @csrf
                <button type="submit" class="inline-flex min-h-11 cursor-pointer items-center text-brand hover:text-highlight">Cerrar sesión</button>
            </form>
        </div>
    </div>
</x-layouts::auth>
