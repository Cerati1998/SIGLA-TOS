<?php

namespace App\Services;

use App\Models\ShippingReportSection;
use Illuminate\Database\Eloquent\Collection;
use Illuminate\Support\Facades\DB;

/**
 * Keeps the order of the active sections of the shipping line report (H61, criterion 4): the order of the columns of
 * the GWF report and of the sharing out of the devices of the kit. The active sections always hold the positions
 * 1, 2, 3… with no gaps; a deactivated one has no position. It works as the order of the inspection sections (H11).
 */
class ShippingReportSectionOrder
{
    /**
     * Get the active sections in their order, with their type of device.
     *
     * @return Collection<int, ShippingReportSection>
     */
    public function activeSections(): Collection
    {
        return ShippingReportSection::query()->with('securityDeviceType')->orderBy('sort_order')->orderBy('id')->get();
    }

    /**
     * Get the position for a section that goes at the end.
     */
    public function nextPosition(): int
    {
        return (int) ShippingReportSection::query()->max('sort_order') + 1;
    }

    /**
     * Take the section out of the order and deactivate it. The sections after it move up one place.
     */
    public function deactivate(ShippingReportSection $section): void
    {
        DB::transaction(function () use ($section): void {
            $section->update(['sort_order' => null]);
            $section->delete();

            $this->renumber($this->activeSections());
        });
    }

    /**
     * Reactivate the section at the end of the order.
     */
    public function reactivate(ShippingReportSection $section): void
    {
        DB::transaction(function () use ($section): void {
            $section->restore();
            $section->update(['sort_order' => $this->nextPosition()]);
        });
    }

    /**
     * Move an active section to a position of the order, counted from zero.
     */
    public function moveTo(ShippingReportSection $section, int $position): void
    {
        DB::transaction(function () use ($section, $position): void {
            $sections = $this->activeSections()->reject(fn (ShippingReportSection $active): bool => $active->is($section))->values();
            $position = max(0, min($position, $sections->count()));

            $sections->splice($position, 0, [$section]);

            $this->renumber($sections);
        });
    }

    /**
     * Give the sections the positions 1, 2, 3… in the order received, saving only the ones that change.
     *
     * @param  Collection<int, ShippingReportSection>  $sections
     */
    private function renumber(Collection $sections): void
    {
        $sections->values()->each(function (ShippingReportSection $section, int $index): void {
            if ($section->sort_order !== $index + 1) {
                $section->update(['sort_order' => $index + 1]);
            }
        });
    }
}
