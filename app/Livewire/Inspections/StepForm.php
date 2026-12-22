<?php

namespace App\Livewire\Inspections;

use App\Actions\Certifications\DeleteCertificationPhoto;
use App\Actions\Certifications\FindInspectionLock;
use App\Actions\Certifications\ListExtraDevices;
use App\Enums\CertificationSectionType;
use App\Enums\Permission;
use App\Livewire\Attributes\RequiresPermission;
use App\Models\Certification;
use App\Models\CertificationPhoto;
use App\Models\CertificationStep;
use App\Models\Reinspection;
use Illuminate\Contracts\View\View;
use Illuminate\Database\Eloquent\Collection;
use Livewire\Attributes\Computed;
use Livewire\Attributes\Locked;
use Livewire\Attributes\On;
use Livewire\Component;

/**
 * The steps of the internal or the external inspection of a unit, one section at a time, where the inspector takes
 * its photos with the camera of the phone (H18). The photo queue of the browser uploads them in the background, outside
 * this component (T147), which only shows and deletes them; moving between the steps happens in the browser. A closed certification is only read, until it is reopened (H18, criterion 11). A device of a section can be
 * replaced by an extra device of the unit, in its own window (H38); then the photos the section had no longer count.
 * In reinspection (H35, criteria 4 to 6) the certification stays closed and only its reopened sections of this
 * inspection are shown and edited: each incorrect series is replaced, and then the section takes its new photos.
 *
 * @property-read Collection<int, CertificationStep> $steps
 * @property-read array{total: int, unusedCount: int, unusedTypeIds: list<int>} $extras
 * @property-read Reinspection|null $reinspection
 * @property-read array<int, list<string>> $extraDispatches
 */
#[RequiresPermission(Permission::CertificationsInspect)]
class StepForm extends Component
{
    #[Locked]
    public Certification $certification;

    #[Locked]
    public CertificationSectionType $type;

    /**
     * Get the sections of the inspection with their devices and photos, in their order.
     *
     * @return Collection<int, CertificationStep>
     */
    #[Computed]
    public function steps(): Collection
    {
        $reinspection = $this->reinspection;

        return $this->certification->steps()
            ->where('type', $this->type)
            ->when($reinspection !== null, fn ($steps) => $steps->whereKey($reinspection?->reopenedStepIds() ?? []))
            ->with(['section', 'devices.lot.securityDeviceType', 'photos.uploader', 'photos.supersedingReplacement', 'replacements.removedDevice'])
            ->get();
    }

    /**
     * Get the open reinspection of the unit when it reopened sections of this inspection (H35, criterion 4), with its
     * devices to replace.
     */
    #[Computed]
    public function reinspection(): ?Reinspection
    {
        $reinspection = $this->certification->openReinspection()
            ->with(['starter', 'devices.device.lot.securityDeviceType', 'devices.step'])
            ->first();

        if ($reinspection === null || $reinspection->devices->doesntContain(fn ($device): bool => $device->step->type === $this->type)) {
            return null;
        }

        return $reinspection;
    }

    /**
     * Get the bulk dispatches of the unused extra devices of each type, to tell the reinspection where the new device
     * must come from.
     *
     * @return array<int, list<string>>
     */
    #[Computed]
    public function extraDispatches(): array
    {
        $dispatches = [];

        foreach (app(ListExtraDevices::class)->handle($this->certification, $this->type)['extras'] as $extra) {
            if ($extra['unused']) {
                $dispatches[$extra['typeId']][] = $extra['dispatch'];
            }
        }

        return array_map(fn (array $codes): array => array_values(array_unique($codes)), $dispatches);
    }

    /**
     * Get how many extra devices the unit has and the types of the unused ones, which tell what can be replaced
     * (H38, criteria 3 and 4).
     *
     * @return array{total: int, unusedCount: int, unusedTypeIds: list<int>}
     */
    #[Computed]
    public function extras(): array
    {
        $extras = app(ListExtraDevices::class)->handle($this->certification, $this->type)['extras'];

        $unused = array_filter($extras, fn (array $extra): bool => $extra['unused']);

        return [
            'total' => count($extras),
            'unusedCount' => count($unused),
            'unusedTypeIds' => array_values(array_unique(array_map(fn (array $extra): int => $extra['typeId'], $unused))),
        ];
    }

    /**
     * Reload the sections after a device was replaced in the window of the extra devices (H38).
     */
    #[On('security-device-replaced')]
    public function refreshSteps(): void
    {
        unset($this->steps, $this->extras, $this->reinspection, $this->extraDispatches);
    }

    /**
     * Show the photos that the browser uploaded in the background (T147).
     */
    public function showUploadedPhotos(): void
    {
        unset($this->steps);
    }

    /**
     * Delete a photo of a step, once the inspector confirmed it (criterion 9).
     */
    public function deletePhoto(int $stepId, int $photoId, DeleteCertificationPhoto $deletePhoto): void
    {
        if ($this->refusedBecauseClosed($stepId)) {
            return;
        }

        $deletePhoto->handle($this->photoOf($this->step($stepId), $photoId));

        unset($this->steps);

        $this->dispatch('toast', icon: 'success', title: 'Foto borrada');
    }

    /**
     * Refuse a change when the section cannot be edited any more, even if the screen was opened before.
     */
    private function refusedBecauseClosed(int $stepId): bool
    {
        $lock = app(FindInspectionLock::class)->handle($this->certification->refresh(), $stepId);
        unset($this->reinspection);

        if ($lock === null) {
            return false;
        }

        $this->dispatch('toast', icon: 'warning', title: $lock['title'], text: $lock['text']);

        return true;
    }

    /**
     * Get a step of this inspection of this certification.
     */
    private function step(int $stepId): CertificationStep
    {
        return $this->certification->steps()->where('type', $this->type)->findOrFail($stepId);
    }

    /**
     * Get a photo of a step.
     */
    private function photoOf(CertificationStep $step, int $photoId): CertificationPhoto
    {
        return $step->currentPhotos()->findOrFail($photoId);
    }

    /**
     * Render the component.
     */
    public function render(): View
    {
        return view('pages.inspections.step-form');
    }
}
