{{-- A trip or a maintenance of a lock, with its milestones in order: a full point for its movements, an empty one for what comes from the records of its unit (H49). --}}
<section class="rounded-card bg-white px-5.25 pt-4 pb-1 shadow-card">
    <div class="flex flex-wrap items-baseline justify-between gap-x-3 gap-y-1 pb-3.5">
        <h4 class="m-0 font-heading text-base font-medium text-brand">{{ $entry['title'] }}</h4>
        <span class="flex flex-wrap items-center gap-2 text-sm text-ink-muted">
            {{ $entry['period'] }}
            @if ($entry['isOverdue'])
                <x-status-badge variant="danger">Atrasado</x-status-badge>
            @endif
        </span>
    </div>

    <ol class="m-0 list-none p-0">
        @foreach ($entry['milestones'] as $milestone)
            <li class="grid grid-cols-[1.75rem_minmax(0,1fr)] gap-3">
                <span class="flex flex-col items-center" aria-hidden="true">
                    <i @class(['mt-1 size-3.5 flex-none rounded-full', 'bg-brand' => $milestone['isMovement'], 'border-3 border-control bg-white' => ! $milestone['isMovement']])></i>
                    @unless ($loop->last)
                        <i class="min-h-4.5 w-0.5 flex-auto bg-line"></i>
                    @endunless
                </span>
                <div class="flex min-w-0 flex-col gap-0.5 pb-4 text-sm">
                    <span class="flex flex-wrap items-center gap-2">
                        @if ($milestone['url'] !== null)
                            <a href="{{ $milestone['url'] }}" wire:navigate class="inline-flex items-center font-semibold text-brand underline max-md:min-h-11">{{ $milestone['title'] }}</a>
                        @else
                            <strong class="font-semibold">{{ $milestone['title'] }}</strong>
                        @endif
                        @if ($milestone['badge'] !== null)
                            <x-status-badge :variant="$milestone['badge']['variant']">{{ $milestone['badge']['label'] }}</x-status-badge>
                        @endif
                    </span>
                    <span class="break-words text-ink-muted">{{ $milestone['detail'] }}</span>
                </div>
            </li>
        @endforeach
    </ol>
</section>
