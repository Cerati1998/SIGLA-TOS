<?php

namespace App\Livewire\Tables;

use Closure;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Support\Carbon;
use Rappasoft\LaravelLivewireTables\DataTableComponent;
use Rappasoft\LaravelLivewireTables\Views\Filter;
use Rappasoft\LaravelLivewireTables\Views\Filters\DateFilter;

abstract class BaseTable extends DataTableComponent
{
    /**
     * How many days a table that grows with time shows when it is opened, today included (T123).
     */
    public const int DEFAULT_DAYS = 30;

    /**
     * The time of the days of the filters «Desde» and «Hasta».
     */
    protected const string TIMEZONE = 'America/Lima';

    /**
     * Classes of the controls of the toolbar and the filters.
     */
    protected const CONTROL_CLASSES = 'block h-10.25 w-full rounded-control border border-line bg-white px-3 text-sm text-ink outline-hidden focus:border-brand max-md:h-11';

    /**
     * Attributes that replace the default look of a control of the package.
     *
     * @var array<string, bool|string>
     */
    protected const CONTROL_ATTRIBUTES = [
        'default' => false,
        'default-styling' => false,
        'default-colors' => false,
        'class' => self::CONTROL_CLASSES,
    ];

    /**
     * Apply the theme of the package with the colors of the brand.
     */
    public function configure(): void
    {
        $this->setPrimaryKey('id')
            ->setColumnSelectDisabled()
            ->setSortingPillsDisabled()
            ->setSearchDebounce(300)
            ->setPerPageAccepted([10, 25, 50])
            ->setPaginationVisibilityDisabled()
            ->setToolsAttributes(['default-styling' => false, 'class' => 'border-b border-line p-5.25'])
            ->setToolBarAttributes(['default-styling' => false, 'class' => 'md:flex md:justify-between'])
            ->setSearchFieldAttributes(self::CONTROL_ATTRIBUTES)
            ->setPerPageFieldAttributes(self::CONTROL_ATTRIBUTES)
            ->setFilterButtonAttributes([
                'default-styling' => false,
                'default-colors' => false,
                'class' => 'inline-flex h-10.25 w-full cursor-pointer items-center justify-center rounded-control border border-line bg-white px-4 text-sm font-medium text-ink hover:bg-surface max-md:h-11',
            ])
            ->setFilterPopoverAttributes([
                'default-styling' => false,
                'default-colors' => false,
                'class' => 'absolute left-0 z-50 mt-2 origin-top-left divide-y divide-line rounded-control border border-line bg-white shadow-menu',
            ])
            ->setTableWrapperAttributes(['default' => false, 'class' => 'overflow-x-auto'])
            ->setTableAttributes(['default' => false, 'class' => 'w-full min-w-160'])
            ->setTheadAttributes(['default' => false])
            ->setTbodyAttributes(['default' => false])
            ->setThAttributes(fn (): array => [
                'class' => 'whitespace-nowrap border-b border-line bg-table-head px-6 py-3 text-start text-xs font-medium tracking-wider text-ink-muted uppercase first:ps-5.25 last:pe-5.25',
            ])
            ->setTrAttributes(fn ($row, int $index): array => [
                'default' => false,
                'class' => $index % 2 === 0 ? 'bg-white' : 'bg-surface',
            ])
            ->setTdAttributes(fn (): array => [
                'default' => false,
                'class' => 'whitespace-nowrap border-b border-line px-6 py-4 text-sm text-ink first:ps-5.25 last:pe-5.25',
            ])
            ->setConfigurableAreas(['after-wrapper' => 'partials.panel.table-footer']);
    }

    /**
     * Show the last days at first in a table that grows with time (rule «Tablas que crecen con el tiempo», T123): its
     * «Desde» starts on today minus 29 days, in Lima time. It is a filter like the others: without it, the table shows
     * everything.
     */
    protected function showLastDays(string $key = 'from'): void
    {
        $this->appliedFilters[$key] ??= now(self::TIMEZONE)->subDays(self::DEFAULT_DAYS - 1)->toDateString();
        $this->filterComponents = $this->appliedFilters;
    }

    /**
     * Get the filters «Desde» and «Hasta» of a date column, by the days of Lima. What is still pending shows even when it
     * is older than «Desde», so nobody loses sight of it (decision of the user of 2026-12-14, T123).
     *
     * @param  string  $column  a column of a date and time saved in UTC, or of a date when $dateOnly
     * @param  (Closure(Builder<covariant Model>): mixed)|null  $pending  keeps the rows still pending
     * @return list<Filter>
     */
    protected function dateRangeFilters(string $column, ?Closure $pending = null, bool $dateOnly = false, string $fromLabel = 'Desde', string $untilLabel = 'Hasta', string $fromKey = 'from', string $untilKey = 'until'): array
    {
        $bound = fn (string $value, bool $end): string|Carbon => $dateOnly
            ? $value
            : ($end ? Carbon::parse($value, self::TIMEZONE)->endOfDay() : Carbon::parse($value, self::TIMEZONE)->startOfDay())->utc();

        return [
            DateFilter::make($fromLabel, $fromKey)
                ->config(['pillFormat' => 'd/m/Y'])
                ->setInputAttributes(self::CONTROL_ATTRIBUTES)
                ->filter(fn (Builder $builder, string $value) => $builder->where(fn (Builder $rows) => $rows
                    ->where($column, '>=', $bound($value, false))
                    ->when($pending !== null, fn (Builder $rows) => $rows->orWhere(fn (Builder $pendingRows) => $pending($pendingRows))))),
            DateFilter::make($untilLabel, $untilKey)
                ->config(['pillFormat' => 'd/m/Y'])
                ->setInputAttributes(self::CONTROL_ATTRIBUTES)
                ->filter(fn (Builder $builder, string $value) => $builder->where($column, '<=', $bound($value, true))),
        ];
    }
}
