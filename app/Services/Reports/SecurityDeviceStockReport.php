<?php

namespace App\Services\Reports;

use App\Enums\SecurityDeviceStatus;
use App\Models\Branch;
use App\Models\SecurityDevice;
use Carbon\CarbonImmutable;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Support\Collection;
use Illuminate\Support\Str;

/**
 * The stock report of security devices (T143): what a branch holds at the moment of the cut, the devices still Inactive,
 * Available or in a kit, by shipping line and type, and each one of them. The Used, Dispatched, Damaged and Discarded
 * devices stay out. A device belongs to the branch of the announcement its lot came in.
 *
 * @phpstan-type StockRow array{shippingLine: string, type: string, inactive: int, available: int, inKit: int, total: int}
 * @phpstan-type StockTotals array{inactive: int, available: int, inKit: int, total: int}
 * @phpstan-type StockHeader array{company: string, branch: string, cutAt: CarbonImmutable, week: string}
 */
class SecurityDeviceStockReport
{
    /**
     * The statuses that count as stock, in the order of the columns of the report.
     *
     * @var list<SecurityDeviceStatus>
     */
    public const array STATUSES = [SecurityDeviceStatus::Inactive, SecurityDeviceStatus::Available, SecurityDeviceStatus::InKit];

    /**
     * Get what the header of the files shows: the company and the branch, the moment of the cut in Lima and its ISO
     * week, as in WK51.
     *
     * @return StockHeader
     */
    public function header(int $branchId): array
    {
        $branch = Branch::query()->withTrashed()->with('company')->findOrFail($branchId);
        $cutAt = now('America/Lima');

        return [
            'company' => $branch->company->trade_name ?: $branch->company->business_name,
            'branch' => $branch->name,
            'cutAt' => $cutAt,
            'week' => sprintf('WK%02d', $cutAt->isoWeek()),
        ];
    }

    /**
     * Get the name of a file of the report, with the branch and the moment of the cut, as in
     * «existencias_Depot-Paita-Macromar_2026-12-18_0910.pdf».
     *
     * @param  StockHeader  $header
     */
    public function fileName(string $prefix, array $header, string $extension): string
    {
        $branch = trim((string) preg_replace('/[^A-Za-z0-9]+/', '-', Str::ascii($header['branch'])), '-');

        return sprintf('%s_%s_%s.%s', $prefix, $branch, $header['cutAt']->format('Y-m-d_Hi'), $extension);
    }

    /**
     * Get the stock of the branch, one row per shipping line and type, ordered by both, with the count of each status.
     *
     * @return Collection<int, StockRow>
     */
    public function summary(int $branchId): Collection
    {
        return $this->devicesOf($branchId)
            ->toBase()
            ->selectRaw('shipping_lines.code as shipping_line, security_device_types.name as type, security_devices.status, count(*) as devices')
            ->groupBy('shipping_lines.code', 'security_device_types.name', 'security_devices.status')
            ->get()
            ->groupBy(fn (object $count): string => $count->shipping_line."\0".$count->type)
            ->map(function (Collection $counts): array {
                $byStatus = $counts->mapWithKeys(fn (object $count): array => [$count->status => (int) $count->devices]);
                $row = [
                    'shippingLine' => (string) $counts->first()->shipping_line,
                    'type' => (string) $counts->first()->type,
                    'inactive' => $byStatus[SecurityDeviceStatus::Inactive->value] ?? 0,
                    'available' => $byStatus[SecurityDeviceStatus::Available->value] ?? 0,
                    'inKit' => $byStatus[SecurityDeviceStatus::InKit->value] ?? 0,
                ];

                return [...$row, 'total' => $row['inactive'] + $row['available'] + $row['inKit']];
            })
            ->sortBy([['shippingLine', 'asc'], ['type', 'asc']])
            ->values();
    }

    /**
     * Add up the rows of the summary.
     *
     * @param  Collection<int, StockRow>  $rows
     * @return StockTotals
     */
    public function totals(Collection $rows): array
    {
        return [
            'inactive' => (int) $rows->sum('inactive'),
            'available' => (int) $rows->sum('available'),
            'inKit' => (int) $rows->sum('inKit'),
            'total' => (int) $rows->sum('total'),
        ];
    }

    /**
     * Get each device in stock in the branch, with its lot, its type, its announcement and what the file reads of them,
     * ordered by shipping line, type and serial number.
     *
     * @return Collection<int, SecurityDevice>
     */
    public function devices(int $branchId): Collection
    {
        return $this->devicesOf($branchId)
            ->select('security_devices.*')
            ->with(['lot.securityDeviceType', 'lot.announcement.shippingLine', 'lot.announcement.provider'])
            ->orderBy('shipping_lines.code')
            ->orderBy('security_device_types.name')
            ->orderBy('security_devices.serial_number')
            ->get();
    }

    /**
     * Get the devices in stock in the branch, joined to the shipping line and the type that sort and group them.
     *
     * @return Builder<SecurityDevice>
     */
    private function devicesOf(int $branchId): Builder
    {
        return SecurityDevice::query()
            ->join('security_device_lots', 'security_device_lots.id', '=', 'security_devices.security_device_lot_id')
            ->join('security_device_types', 'security_device_types.id', '=', 'security_device_lots.security_device_type_id')
            ->join('security_device_announcements', 'security_device_announcements.id', '=', 'security_device_lots.security_device_announcement_id')
            ->join('shipping_lines', 'shipping_lines.id', '=', 'security_device_announcements.shipping_line_id')
            ->where('security_device_announcements.branch_id', $branchId)
            ->whereIn('security_devices.status', array_map(fn (SecurityDeviceStatus $status): string => $status->value, self::STATUSES));
    }
}
