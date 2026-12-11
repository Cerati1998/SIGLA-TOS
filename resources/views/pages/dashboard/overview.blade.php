@php
    $data = $this->data;
    $indicators = $data['indicators'];
    $daily = $data['daily'];
    $hasCertifications = array_sum($daily['within']) + array_sum($daily['outside']) > 0;
    $hasKitsByDay = $hasCertifications || array_sum($daily['dispatchedKits']) > 0;
    $isEmpty = fn (array $pairs): bool => collect($pairs)->sum(fn (array $pair): int => $pair[1]) === 0;
@endphp

<div x-data="dashboard" class="flex flex-col gap-5.25 max-md:gap-4">
    <div class="flex flex-wrap items-end gap-3" aria-label="Filtros del dashboard">
        <div class="w-50 max-md:w-full">
            <flux:select wire:model.live="branchId" label="Sucursal">
                @foreach ($this->branches as $id => $name)
                    <flux:select.option :value="$id">{{ $name }}</flux:select.option>
                @endforeach
            </flux:select>
        </div>
        <div class="w-50 max-md:min-w-0 max-md:flex-1">
            <flux:input wire:model.live="from" type="date" label="Desde" />
        </div>
        <div class="w-50 max-md:min-w-0 max-md:flex-1">
            <flux:input wire:model.live="until" type="date" label="Hasta" />
        </div>
    </div>

    <section class="grid grid-cols-2 gap-3 md:grid-cols-4" aria-label="Indicadores">
        @foreach ([
            ['value' => $indicators['closed'], 'label' => 'Certificaciones cerradas', 'note' => 'En el período'],
            ['value' => $indicators['averageMinutes'] !== null ? $indicators['averageMinutes'].' min' : '—', 'label' => 'Tiempo promedio de certificación', 'note' => 'Del inicio al cierre'],
            ['value' => $indicators['withinPercent'] !== null ? $indicators['withinPercent'].' %' : '—', 'label' => 'Dentro del plazo', 'note' => 'Plazo de '.$data['timeLimit'].' min'],
            ['value' => $indicators['installed'], 'label' => 'Candados instalados', 'note' => $indicators['connected'].' conectados, '.$indicators['noSignal'].' sin señal'],
        ] as $indicator)
            <div class="flex min-w-0 flex-col gap-1 rounded-card border border-line bg-white px-4 py-3.5">
                <b class="font-heading text-2xl font-medium text-brand">{{ $indicator['value'] }}</b>
                <span class="text-sm text-ink">{{ $indicator['label'] }}</span>
                <small class="text-xs text-ink-muted">{{ $indicator['note'] }}</small>
            </div>
        @endforeach
    </section>

    <div class="grid gap-5.25 max-md:gap-4 lg:grid-cols-[minmax(0,2fr)_minmax(0,1fr)]">
        @include('pages.dashboard.partials.chart-card', ['kind' => 'certificationsByDay', 'title' => 'Certificaciones cerradas por día', 'subtitle' => 'Dentro y fuera del plazo de '.$data['timeLimit'].' min', 'data' => $daily, 'empty' => ! $hasCertifications])
        @include('pages.dashboard.partials.chart-card', ['kind' => 'gpsStatuses', 'title' => 'Candados GPS por estado', 'subtitle' => 'Hoy, en la sucursal', 'data' => $data['gpsStatuses'], 'empty' => $isEmpty($data['gpsStatuses'])])
    </div>

    <div class="grid gap-5.25 max-md:gap-4 lg:grid-cols-2">
        @include('pages.dashboard.partials.chart-card', ['kind' => 'averageTime', 'title' => 'Tiempo promedio de certificación', 'subtitle' => 'Por día, en minutos, del inicio al cierre', 'data' => ['labels' => $daily['labels'], 'values' => $daily['averageMinutes'], 'timeLimit' => $data['timeLimit']], 'empty' => ! $hasCertifications])
        @include('pages.dashboard.partials.chart-card', ['kind' => 'connectivity', 'title' => 'Conectividad de los candados instalados', 'subtitle' => 'Según su último reporte en 24HM', 'data' => ['pairs' => $data['connectivity'], 'total' => $indicators['installed']], 'empty' => $indicators['installed'] === 0])
    </div>

    <div class="grid gap-5.25 max-md:gap-4 lg:grid-cols-3">
        @include('pages.dashboard.partials.chart-card', ['kind' => 'kitsByDay', 'title' => 'Kits despachados y certificados', 'subtitle' => 'Por día', 'data' => $daily, 'empty' => ! $hasKitsByDay])
        @include('pages.dashboard.partials.chart-card', ['kind' => 'kitsByShippingLine', 'title' => 'Kits en bodega por naviera', 'subtitle' => 'Listos para despachar', 'data' => $data['kitsByShippingLine'], 'empty' => $isEmpty($data['kitsByShippingLine'])])
        @include('pages.dashboard.partials.chart-card', ['kind' => 'inspectors', 'title' => 'Certificaciones por inspector', 'subtitle' => 'Cerradas en el período', 'data' => $data['inspectors'], 'empty' => $isEmpty($data['inspectors'])])
    </div>
</div>

@script
<script>
    const { colors } = ChartView;

    /**
     * Bars lying down, one per name, with its number at the end.
     */
    const horizontalBars = (pairs) => ({
        tooltip: ChartView.tooltip(),
        grid: ChartView.grid({ top: 4, right: 36 }),
        xAxis: ChartView.valueAxis({ splitLine: { show: false }, axisLabel: { show: false } }),
        yAxis: ChartView.categoryAxis(pairs.map((pair) => pair[0]), { inverse: true, axisLine: { show: false } }),
        series: [{
            name: 'Cantidad',
            type: 'bar',
            data: pairs.map((pair) => pair[1]),
            barMaxWidth: 16,
            itemStyle: { color: colors.brand, borderRadius: [0, 4, 4, 0] },
            label: { show: true, position: 'right', color: colors.ink, fontSize: ChartView.fontSize() + 1 },
        }],
    });

    /**
     * The option of each chart of the dashboard, from the data the server worked out.
     */
    const options = {
        certificationsByDay: (daily) => ({
            color: [colors.brand, colors.accent],
            tooltip: ChartView.tooltip(),
            legend: ChartView.legend(),
            grid: ChartView.grid(),
            xAxis: ChartView.categoryAxis(daily.labels),
            yAxis: ChartView.valueAxis(),
            series: [
                { name: 'Dentro del plazo', type: 'bar', stack: 'closed', data: daily.within, barMaxWidth: 22, itemStyle: { borderColor: '#ffffff', borderWidth: 1 } },
                { name: 'Fuera del plazo', type: 'bar', stack: 'closed', data: daily.outside, barMaxWidth: 22, itemStyle: { borderColor: '#ffffff', borderWidth: 1, borderRadius: [4, 4, 0, 0] } },
            ],
        }),
        gpsStatuses: horizontalBars,
        averageTime: (data) => ({
            tooltip: ChartView.tooltip({ axisPointer: { type: 'line', lineStyle: { color: colors.line } }, valueFormatter: (value) => (value === null || value === undefined ? '—' : `${value} min`) }),
            grid: ChartView.grid({ top: 24, right: 20 }),
            xAxis: ChartView.categoryAxis(data.labels, { boundaryGap: false }),
            yAxis: ChartView.valueAxis({ min: 0, max: (value) => Math.max(value.max, data.timeLimit) + 10 }),
            series: [{
                name: 'Tiempo promedio',
                type: 'line',
                data: data.values,
                connectNulls: true,
                symbol: 'circle',
                symbolSize: 7,
                lineStyle: { width: 2, color: colors.sky },
                itemStyle: { color: colors.sky, borderColor: '#ffffff', borderWidth: 2 },
                markLine: {
                    silent: true,
                    symbol: 'none',
                    lineStyle: { color: colors.accent, type: 'dashed', width: 1.5 },
                    label: { formatter: `Plazo: ${data.timeLimit} min`, color: colors.accent, position: 'insideEndTop' },
                    data: [{ yAxis: data.timeLimit }],
                },
            }],
        }),
        connectivity: (data) => ({
            color: [colors.brand, colors.accent, colors.gray],
            tooltip: { trigger: 'item', borderColor: colors.line, textStyle: { fontSize: 13, color: colors.ink } },
            legend: ChartView.legend({ top: 'auto', bottom: 0, left: 'center', formatter: (name) => `${name}: ${data.pairs.find((pair) => pair[0] === name)[1]}` }),
            title: {
                text: String(data.total),
                subtext: 'instalados',
                left: 'center',
                top: '33%',
                itemGap: 2,
                textStyle: { fontFamily: 'Rubik, sans-serif', fontSize: 22, fontWeight: 500, color: colors.brand },
                subtextStyle: { fontSize: ChartView.fontSize() + 1, color: colors.muted },
            },
            series: [{
                name: 'Conectividad',
                type: 'pie',
                radius: ['50%', '72%'],
                center: ['50%', '42%'],
                label: { show: false },
                itemStyle: { borderColor: '#ffffff', borderWidth: 2, borderRadius: 4 },
                data: data.pairs.map((pair) => ({ name: pair[0], value: pair[1] })),
            }],
        }),
        kitsByDay: (daily) => ({
            color: [colors.brand, colors.orange],
            tooltip: ChartView.tooltip(),
            legend: ChartView.legend(),
            grid: ChartView.grid(),
            xAxis: ChartView.categoryAxis(daily.labels),
            yAxis: ChartView.valueAxis(),
            series: [
                { name: 'Despachados', type: 'bar', data: daily.dispatchedKits, barMaxWidth: 10, barGap: '20%', itemStyle: { borderRadius: [4, 4, 0, 0] } },
                { name: 'Certificados', type: 'bar', data: daily.within.map((value, index) => value + daily.outside[index]), barMaxWidth: 10, itemStyle: { borderRadius: [4, 4, 0, 0] } },
            ],
        }),
        kitsByShippingLine: horizontalBars,
        inspectors: horizontalBars,
    };

    Alpine.data('dashboard', () => ({}));

    /**
     * One chart of the dashboard. A new chart replaces it when its data changes, so it is drawn only once.
     */
    Alpine.data('dashboardChart', () => ({
        view: null,

        init() {
            const data = JSON.parse(this.$el.dataset.chart);

            this.view = ChartView.create(this.$el, options[this.$el.dataset.kind](data));
        },

        destroy() {
            this.view?.then((view) => view.destroy());
        },
    }));
</script>
@endscript
