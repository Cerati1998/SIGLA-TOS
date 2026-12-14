<?php

namespace App\Livewire\ShippingReportSections;

use App\Enums\Permission;
use App\Livewire\Attributes\RequiresPermission;
use App\Models\ShippingReportSection;
use App\Services\ShippingReportSectionOrder;
use Illuminate\Contracts\View\View;
use Livewire\Component;

/**
 * Changes the order of the active sections of the report: dragging on a computer, with up and down buttons on a phone.
 * Each move is saved at once (H61, criterion 4).
 */
#[RequiresPermission(Permission::ShippingReportSectionsManage)]
class OrderModal extends Component
{
    public bool $openModal = false;

    /**
     * Move the dragged section to its new position, counted from zero.
     */
    public function sort(int $shippingReportSectionId, int $position, ShippingReportSectionOrder $order): void
    {
        $order->moveTo(ShippingReportSection::query()->findOrFail($shippingReportSectionId), $position);

        $this->dispatch('refreshDatatable');
    }

    /**
     * Move the section one place up or down.
     */
    public function move(int $shippingReportSectionId, int $offset, ShippingReportSectionOrder $order): void
    {
        $section = ShippingReportSection::query()->findOrFail($shippingReportSectionId);

        $order->moveTo($section, (int) $section->sort_order - 1 + ($offset < 0 ? -1 : 1));

        $this->dispatch('refreshDatatable');
    }

    /**
     * Render the component.
     */
    public function render(ShippingReportSectionOrder $order): View
    {
        return view('pages.shipping-report-sections.order-modal', [
            'sections' => $order->activeSections(),
        ]);
    }
}
