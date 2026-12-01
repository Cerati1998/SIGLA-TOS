{{--
    The place of a photo purged because its retention ran out (H43): a grey dashed box that fills the place of the
    thumbnail, with the crossed-out image, «Foto vencida» and the date of the purge. It does not open nor download. A
    compact one, for a small thumbnail, shows only the icon and keeps the text for screen readers. Approved on the
    canvas («H43 · Estados del campo y «Foto vencida»»).
--}}
@props([
    'purgedAt',
    'compact' => false,
])

@php
    $date = $purgedAt?->copy()->timezone(config('app.display_timezone'))->format('d/m/Y');
@endphp

<div role="img" aria-label="Foto vencida, borrada el {{ $date }}" title="Foto vencida, borrada el {{ $date }}"
    {{ $attributes->class('flex size-full flex-col items-center justify-center gap-1 rounded-lg border border-dashed border-control bg-zinc-200 p-1 text-center text-ink-muted') }}>
    <svg class="size-6 flex-none sm:size-7" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.6" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true">
        <rect x="3" y="5" width="18" height="14" rx="2" />
        <circle cx="9" cy="10" r="1.6" />
        <path d="M21 16l-5-5-6 6" />
        <path d="M3 3l18 18" />
    </svg>
    @unless ($compact)
        <span class="text-xs font-semibold leading-tight text-ink" aria-hidden="true">Foto vencida</span>
        <span class="text-[11px] leading-tight" aria-hidden="true">Borrada el {{ $date }}</span>
    @endunless
</div>
