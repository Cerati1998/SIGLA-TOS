@props([
    'links',
])

@php
    $isAllowed = fn (array $link): bool => ! isset($link['can']) || Gate::any((array) $link['can']);

    $visibleLinks = [];

    foreach (array_filter($links, $isAllowed) as $link) {
        if (isset($link['submenu'])) {
            $link['submenu'] = array_values(array_filter($link['submenu'], $isAllowed));

            if ($link['submenu'] === []) {
                continue;
            }
        }

        $visibleLinks[] = $link;
    }

    // A group left without options is hidden whole (H24, criterion 7).
    $visibleLinks = array_filter(
        $visibleLinks,
        fn (array $link, int $index): bool => ! isset($link['header']) || (isset($visibleLinks[$index + 1]) && ! isset($visibleLinks[$index + 1]['header'])),
        ARRAY_FILTER_USE_BOTH,
    );
@endphp

@foreach ($visibleLinks as $link)
    @isset($link['header'])
        <div class="px-5 pt-3 pb-1 text-xs tracking-wider text-sidebar-muted uppercase md:group-data-collapsed/panel:hidden">{{ $link['header'] }}</div>
    @elseif (isset($link['submenu']))
        <x-panel.menu-tree :icon="$link['icon']" :label="$link['name']" :active="$link['active'] ?? false">
            @foreach ($link['submenu'] as $sublink)
                @if ($sublink['disabled'] ?? false)
                    <x-panel.menu-subitem disabled>{{ $sublink['name'] }}</x-panel.menu-subitem>
                @else
                    <x-panel.menu-subitem :href="$sublink['route']" :active="$sublink['active'] ?? false">{{ $sublink['name'] }}</x-panel.menu-subitem>
                @endif
            @endforeach
        </x-panel.menu-tree>
    @elseif ($link['disabled'] ?? false)
        <x-panel.menu-item :icon="$link['icon']" disabled>{{ $link['name'] }}</x-panel.menu-item>
    @else
        <x-panel.menu-item :icon="$link['icon']" :href="$link['route']" :active="$link['active'] ?? false">{{ $link['name'] }}</x-panel.menu-item>
    @endisset
@endforeach
