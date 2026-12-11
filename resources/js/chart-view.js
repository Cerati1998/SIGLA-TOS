/**
 * A chart of Apache ECharts with the colors and the type of the visual identity, for any module that needs one (rule
 * «Gráficos con Apache ECharts»; H54). ECharts is downloaded the first time a chart is created, with only the charts
 * and the parts SIGLA uses, so the screens without a chart do not carry it. Charts are drawn without animation.
 *
 *     const chart = await ChartView.create(element, option);
 *     chart.destroy();
 *
 * The helpers build the parts every chart repeats: ChartView.categoryAxis(), ChartView.valueAxis(),
 * ChartView.tooltip(), ChartView.legend() and ChartView.grid().
 */
export default class ChartView {
    static #echarts = null;

    /**
     * The colors of the identity used in the charts, in the order a chart with several series takes them.
     */
    static colors = {
        brand: '#002f7f',
        accent: '#d2430a',
        orange: '#f0930a',
        sky: '#229bd2',
        green: '#97bf0e',
        gray: '#9ca3af',
        ink: '#1f2937',
        muted: '#4b5563',
        line: '#d9dee8',
        grid: '#eef1f7',
    };

    static font = "'IBM Plex Sans', ui-sans-serif, system-ui, sans-serif";

    /**
     * Load ECharts with the charts and the parts SIGLA uses, only once.
     */
    static async echarts() {
        if (ChartView.#echarts === null) {
            const [core, charts, components, renderers] = await Promise.all([
                import('echarts/core'),
                import('echarts/charts'),
                import('echarts/components'),
                import('echarts/renderers'),
            ]);

            core.use([
                charts.BarChart,
                charts.LineChart,
                charts.PieChart,
                components.GridComponent,
                components.TooltipComponent,
                components.LegendComponent,
                components.TitleComponent,
                components.MarkLineComponent,
                renderers.SVGRenderer,
            ]);
            ChartView.#echarts = core;
        }

        return ChartView.#echarts;
    }

    /**
     * Create a chart in the given element with the given option.
     */
    static async create(element, option) {
        return new ChartView(await ChartView.echarts(), element, option);
    }

    constructor(echarts, element, option) {
        this.chart = echarts.init(element, null, { renderer: 'svg' });
        this.chart.setOption({ animation: false, textStyle: { fontFamily: ChartView.font }, ...option });
        this.resize = () => this.chart.resize();
        window.addEventListener('resize', this.resize);
    }

    /**
     * Free the chart and stop following the size of the window.
     */
    destroy() {
        window.removeEventListener('resize', this.resize);
        this.chart.dispose();
    }

    /**
     * The size of the text of the axes and the legends: a little bigger on the phone.
     */
    static fontSize() {
        return window.matchMedia('(max-width: 767px)').matches ? 12 : 11;
    }

    static text(extra = {}) {
        return { color: ChartView.colors.muted, fontFamily: ChartView.font, fontSize: ChartView.fontSize(), ...extra };
    }

    static categoryAxis(data, extra = {}) {
        return {
            type: 'category',
            data,
            axisLine: { lineStyle: { color: ChartView.colors.line } },
            axisTick: { show: false },
            axisLabel: ChartView.text(),
            ...extra,
        };
    }

    static valueAxis(extra = {}) {
        return { type: 'value', minInterval: 1, splitLine: { lineStyle: { color: ChartView.colors.grid } }, axisLabel: ChartView.text(), ...extra };
    }

    static tooltip(extra = {}) {
        return {
            trigger: 'axis',
            axisPointer: { type: 'shadow', shadowStyle: { color: 'rgba(0,47,127,.06)' } },
            borderColor: ChartView.colors.line,
            textStyle: { fontFamily: ChartView.font, fontSize: 13, color: ChartView.colors.ink },
            ...extra,
        };
    }

    static legend(extra = {}) {
        return {
            top: 0,
            left: 0,
            icon: 'roundRect',
            itemWidth: 12,
            itemHeight: 12,
            itemGap: 16,
            textStyle: { color: ChartView.colors.ink, fontFamily: ChartView.font, fontSize: ChartView.fontSize() + 1 },
            ...extra,
        };
    }

    static grid(extra = {}) {
        return { left: 4, right: 12, top: 36, bottom: 4, containLabel: true, ...extra };
    }
}

window.ChartView = ChartView;
