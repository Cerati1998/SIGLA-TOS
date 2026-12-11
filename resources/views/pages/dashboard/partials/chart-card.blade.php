<section class="flex min-w-0 flex-col gap-3 rounded-card bg-white p-5.25 shadow-card max-md:p-4">
    <div>
        <h3 class="m-0 font-heading text-h3 font-normal text-ink">{{ $title }}</h3>
        <p class="m-0 mt-1 text-sm text-ink-muted">{{ $subtitle }}</p>
    </div>

    @if ($empty)
        <div class="flex h-70 items-center justify-center rounded-card border border-dashed border-line text-sm text-ink-muted max-md:h-60">
            Sin datos en este período
        </div>
    @else
        <div
            wire:ignore
            wire:key="chart-{{ $kind }}-{{ md5(json_encode($data)) }}"
            x-data="dashboardChart"
            data-kind="{{ $kind }}"
            data-chart="{{ json_encode($data) }}"
            role="img"
            aria-label="{{ $title }}"
            class="h-70 w-full max-md:h-60"
        ></div>
    @endif
</section>
