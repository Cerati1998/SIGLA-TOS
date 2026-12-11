<?php

namespace App\Livewire\Dashboard;

use App\Enums\Permission;
use App\Livewire\Attributes\RequiresPermission;
use App\Models\Branch;
use App\Models\Company;
use App\Services\Reports\Dashboard;
use Illuminate\Contracts\View\View;
use Illuminate\Support\Carbon;
use Illuminate\Support\Facades\Auth;
use Livewire\Attributes\Computed;
use Livewire\Component;

/**
 * The dashboard of Inicio (H54): the indicators and the charts of a branch in a period. Changing a filter works them
 * out again in the server (criterion 5).
 *
 * @property-read array<string, mixed> $data
 * @property-read array<int, string> $branches
 */
#[RequiresPermission(Permission::DashboardView)]
class Overview extends Component
{
    public ?int $branchId = null;

    public string $from = '';

    public string $until = '';

    /**
     * Open on the branch of the user and the last 14 days, today included (criterion 1; assumption 6).
     */
    public function mount(): void
    {
        $today = now(config('app.display_timezone'));

        $this->branchId = Auth::user()->branch_id ?? Branch::query()->orderBy('name')->value('id');
        $this->from = $today->copy()->subDays(Dashboard::DEFAULT_DAYS - 1)->toDateString();
        $this->until = $today->toDateString();
    }

    /**
     * Get the active branches, for the filter (assumption 6).
     *
     * @return array<int, string>
     */
    #[Computed]
    public function branches(): array
    {
        return Branch::query()->orderBy('name')->pluck('name', 'id')->all();
    }

    /**
     * Get the indicators and the charts of the chosen branch and period. An empty or mistyped date falls back to the
     * default period, and dates given in the wrong order are swapped.
     *
     * @return array<string, mixed>
     */
    #[Computed]
    public function data(): array
    {
        $from = $this->validDate($this->from) ?? now(config('app.display_timezone'))->subDays(Dashboard::DEFAULT_DAYS - 1)->toDateString();
        $until = $this->validDate($this->until) ?? now(config('app.display_timezone'))->toDateString();

        if ($from > $until) {
            [$from, $until] = [$until, $from];
        }

        return app(Dashboard::class)->data((int) $this->branchId, $from, $until, Company::certificationTimeLimitMinutes());
    }

    /**
     * Get the date typed in a filter, or null when it is not a date.
     */
    private function validDate(string $value): ?string
    {
        if (preg_match('/^\d{4}-\d{2}-\d{2}$/', $value) !== 1) {
            return null;
        }

        try {
            return Carbon::createFromFormat('Y-m-d', $value)?->toDateString();
        } catch (\Throwable) {
            return null;
        }
    }

    /**
     * Render the component.
     */
    public function render(): View
    {
        return view('pages.dashboard.overview');
    }
}
