<div
    x-data="gpsDeviceStatusCounters"
    x-on:filter-was-set.window="followFilter"
    class="grid grid-cols-2 gap-3 sm:grid-cols-3 xl:grid-cols-6"
>
    @foreach ($counters as $counter)
        <button
            type="button"
            wire:key="{{ $counter['status'] }}"
            data-status="{{ $counter['status'] }}"
            x-on:click="filter"
            x-bind:aria-pressed="isFilter"
            x-bind:class="filterClass"
            class="flex min-w-0 cursor-pointer flex-col items-start gap-1 rounded-card border bg-white px-4 py-3.5 text-start text-ink"
        >
            <b class="font-heading text-2xl font-medium text-brand">{{ $counter['count'] }}</b>
            <span class="text-sm">{{ $counter['label'] }}</span>
        </button>
    @endforeach
</div>

@script
<script>
    Alpine.data('gpsDeviceStatusCounters', () => ({
        status: new URLSearchParams(window.location.search).get('table-filters[status]') ?? '',

        isFilter() {
            return this.$el.dataset.status === this.status ? 'true' : 'false';
        },

        filterClass() {
            return this.$el.dataset.status === this.status ? 'border-brand bg-badge-info! ring-1 ring-brand' : 'border-line hover:border-brand';
        },

        /**
         * The list is filtered in the server; another touch takes the filter away.
         */
        filter() {
            const status = this.$el.dataset.status;

            this.$dispatch('filter-gps-devices-by-status', { status: status === this.status ? '' : status });
        },

        /**
         * Follow the filter of the list, also when it changes from its menu.
         */
        followFilter(event) {
            if (event.detail.filterKey === 'status') {
                this.status = event.detail.value ?? '';
            }
        },
    }));
</script>
@endscript
