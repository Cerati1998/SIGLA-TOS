<?php

namespace App\Livewire\Forms;

use App\Enums\CertificationSectionType;
use App\Enums\CheckpointSectionKind;
use App\Models\CertificationSection;
use App\Models\SecurityDeviceType;
use App\Services\CertificationSectionOrder;
use Closure;
use Illuminate\Database\Eloquent\Collection;
use Illuminate\Support\Facades\DB;
use Illuminate\Validation\Rule;
use Livewire\Attributes\Locked;
use Livewire\Form;

class CertificationSectionForm extends Form
{
    /**
     * The most of one security device type a section can ask for.
     */
    public const int MAX_QUANTITY = 999;

    public bool $openModal = false;

    #[Locked]
    public ?int $certificationSectionId = null;

    /**
     * The security device types the section carried when it was opened for editing: they can be kept even if they
     * were deactivated.
     *
     * @var array<int, int>
     */
    #[Locked]
    public array $savedDeviceTypeIds = [];

    public string $name = '';

    public string $type = '';

    /**
     * What a checkpoint section asks for: photos or verification (H33). Only for the checkpoint type.
     */
    public string $checkpointKind = '';

    /**
     * Whether an incorrect series in a checkpoint section of verification does not ask for a reinspection (T93).
     */
    public bool $skipsReinspection = false;

    /**
     * The internal or external sections a checkpoint section of verification shows (H33).
     *
     * @var list<int|string>
     */
    public array $verifiedSectionIds = [];

    /**
     * The sections a checkpoint section verified when it was opened for editing: they can be kept even if they were
     * deactivated (H33, criterion 8).
     *
     * @var array<int, int>
     */
    #[Locked]
    public array $savedVerifiedSectionIds = [];

    /**
     * The security device types whose series a checkpoint section of verification shows, among the ones the sections
     * it verifies carry (T145). Empty means all of them.
     *
     * @var list<int|string>
     */
    public array $verifiedDeviceTypeIds = [];

    /**
     * The security device types the inspector places in the section and how many of each (H12). It can be empty.
     *
     * @var list<array{id: int|string, quantity: int|string}>
     */
    public array $devices = [];

    /**
     * Fill the form with the section being edited.
     */
    public function setCertificationSection(CertificationSection $certificationSection): void
    {
        $this->certificationSectionId = $certificationSection->id;
        $this->name = $certificationSection->name;
        $this->type = $certificationSection->type->value;
        $this->checkpointKind = $certificationSection->checkpoint_kind->value ?? '';
        $this->skipsReinspection = $certificationSection->skips_reinspection;
        $this->savedVerifiedSectionIds = $certificationSection->verifiedSections->modelKeys();
        $this->verifiedSectionIds = array_values($this->savedVerifiedSectionIds);
        $this->verifiedDeviceTypeIds = array_values(array_intersect(
            $certificationSection->verifiedDeviceTypes->modelKeys(),
            $this->carriedDeviceTypeIds(),
        ));
        $this->savedDeviceTypeIds = $certificationSection->securityDeviceTypes->modelKeys();
        $this->devices = array_values($certificationSection->securityDeviceTypes
            ->map(fn (SecurityDeviceType $deviceType): array => [
                'id' => $deviceType->id,
                'quantity' => (int) $deviceType->getRelationValue('pivot')->getAttribute('quantity'),
            ])
            ->all());
    }

    /**
     * Get the security device types that can be chosen: the active ones, plus the ones the section already carries.
     *
     * @return Collection<int, SecurityDeviceType>
     */
    public function deviceTypes(): Collection
    {
        return SecurityDeviceType::withTrashed()
            ->where(fn ($query) => $query->whereNull('deleted_at')->orWhereIn('id', $this->savedDeviceTypeIds))
            ->orderBy('name')
            ->get();
    }

    /**
     * Get the security device types that can be chosen, as the browser needs them to add rows and show their names.
     *
     * @return list<array{id: int, name: string, kind: string, splits: bool, trashed: bool}>
     */
    public function deviceTypeOptions(): array
    {
        return array_values($this->deviceTypes()
            ->map(fn (SecurityDeviceType $deviceType): array => [
                'id' => $deviceType->id,
                'name' => $deviceType->name,
                'kind' => $deviceType->kind->label(),
                'splits' => $deviceType->splits_internal_external,
                'trashed' => $deviceType->trashed(),
            ])
            ->all());
    }

    /**
     * Get the sections a checkpoint section can verify: the active internal and external ones, plus the ones it
     * already verifies.
     *
     * @return Collection<int, CertificationSection>
     */
    public function verifiableSections(): Collection
    {
        return CertificationSection::withTrashed()
            ->with('securityDeviceTypes')
            ->whereIn('type', CertificationSectionType::inspectionTypes())
            ->where(fn ($query) => $query->whereNull('deleted_at')->orWhereIn('id', $this->savedVerifiedSectionIds))
            ->orderByRaw('sort_order is null')
            ->orderBy('sort_order')
            ->orderBy('name')
            ->get();
    }

    /**
     * Get the sections a checkpoint section can verify, as the browser needs them to add rows and show their names.
     *
     * @return list<array{id: int, name: string, type: string, typeLabel: string, carries: string, trashed: bool, deviceTypes: list<array{id: int, name: string}>}>
     */
    public function verifiableSectionOptions(): array
    {
        return array_values($this->verifiableSections()
            ->map(fn (CertificationSection $section): array => [
                'id' => $section->id,
                'name' => $section->name,
                'type' => $section->type->value,
                'typeLabel' => $section->type->label(),
                'carries' => $this->carriesText($section),
                'trashed' => $section->trashed(),
                'deviceTypes' => array_values($section->securityDeviceTypes
                    ->map(fn (SecurityDeviceType $deviceType): array => ['id' => $deviceType->id, 'name' => $deviceType->name])
                    ->all()),
            ])
            ->all());
    }

    /**
     * Whether the form is for a checkpoint section.
     */
    public function isCheckpoint(): bool
    {
        return $this->type === CertificationSectionType::Checkpoint->value;
    }

    /**
     * Whether the form is for a checkpoint section of verification.
     */
    public function isVerification(): bool
    {
        return $this->isCheckpoint() && $this->checkpointKind === CheckpointSectionKind::Verification->value;
    }

    /**
     * Get the validation rules of the form. The name is unique within the type of the section, even among the
     * deactivated sections: an internal and an external section can be called the same (T63). A security
     * device type appears once, and its quantity is a whole number greater than zero.
     *
     * @return array<string, array<int, mixed>>
     */
    protected function rules(): array
    {
        return [
            'name' => ['required', 'string', 'max:100', Rule::unique(CertificationSection::class)->where('type', $this->type)->ignore($this->certificationSectionId)],
            'type' => ['required', Rule::enum(CertificationSectionType::class), $this->notVerifiedWhenCheckpoint(...)],
            'checkpointKind' => [Rule::requiredIf($this->isCheckpoint()), 'nullable', Rule::enum(CheckpointSectionKind::class)],
            'verifiedSectionIds' => [Rule::requiredIf($this->isVerification()), 'array', $this->onlyVerifiableSections(...)],
            'verifiedSectionIds.*' => ['integer', 'distinct'],
            'verifiedDeviceTypeIds' => ['array', $this->onlyCarriedDeviceTypes(...)],
            'verifiedDeviceTypeIds.*' => ['integer', 'distinct'],
            'skipsReinspection' => ['boolean'],
            'devices' => ['array', $this->onlyChoosableDevices(...)],
            'devices.*.id' => ['required', 'integer', 'distinct'],
            'devices.*.quantity' => ['required', 'integer', 'min:1', 'max:'.self::MAX_QUANTITY],
        ];
    }

    /**
     * Get the custom validation messages.
     *
     * @return array<string, string>
     */
    protected function messages(): array
    {
        return [
            'name.unique' => sprintf('Ya existe una sección %s con este nombre, aunque esté desactivada.', $this->isCheckpoint() ? 'de checkpoint' : mb_strtolower(CertificationSectionType::tryFrom($this->type)?->label() ?? '')),
            'type.required' => 'Elige si la sección es interna, externa o de checkpoint.',
            'checkpointKind.required' => 'Elige si el paso pide fotos o verifica series.',
            'verifiedSectionIds.required' => 'Elige al menos una sección que este paso verifique.',
            'verifiedSectionIds.*.distinct' => 'Una sección va una sola vez en la verificación.',
            'verifiedDeviceTypeIds.*.distinct' => 'Un tipo de dispositivo va una sola vez en la verificación.',
            'devices.*.id.distinct' => 'Un tipo de dispositivo va una sola vez en la sección: cambia su cantidad.',
            'devices.*.quantity.required' => 'Escribe una cantidad entera mayor que cero.',
            'devices.*.quantity.integer' => 'Escribe una cantidad entera mayor que cero.',
            'devices.*.quantity.min' => 'Escribe una cantidad entera mayor que cero.',
            'devices.*.quantity.max' => 'La cantidad no puede pasar de '.self::MAX_QUANTITY.'.',
        ];
    }

    /**
     * Get the names of the fields in the validation messages.
     *
     * @return array<string, string>
     */
    protected function validationAttributes(): array
    {
        return [
            'name' => 'nombre',
            'type' => 'tipo',
            'checkpointKind' => 'qué pide el paso',
            'verifiedSectionIds' => 'secciones que verifica',
            'verifiedDeviceTypeIds' => 'tipos de dispositivo que verifica',
            'devices' => 'dispositivos',
            'devices.*.id' => 'tipo de dispositivo',
            'devices.*.quantity' => 'cantidad',
        ];
    }

    /**
     * Create the section at the end of the order, with the security device types it carries.
     */
    public function store(CertificationSectionOrder $order): void
    {
        $this->validateWithTrimmedName();

        DB::transaction(function () use ($order): void {
            $certificationSection = CertificationSection::create([
                'name' => $this->name,
                'type' => $this->type,
                'checkpoint_kind' => $this->storedCheckpointKind(),
                'skips_reinspection' => $this->isVerification() && $this->skipsReinspection,
                'sort_order' => $order->nextPosition(),
            ]);

            $this->syncContents($certificationSection);
        });
    }

    /**
     * Save the name, the type and the security device types of the given section.
     */
    public function update(CertificationSection $certificationSection): void
    {
        $this->validateWithTrimmedName();

        DB::transaction(function () use ($certificationSection): void {
            $certificationSection->update([
                'name' => $this->name,
                'type' => $this->type,
                'checkpoint_kind' => $this->storedCheckpointKind(),
                'skips_reinspection' => $this->isVerification() && $this->skipsReinspection,
            ]);

            $this->syncContents($certificationSection);
        });
    }

    /**
     * Fail when a chosen security device type is not active and the section did not carry it already.
     */
    private function onlyChoosableDevices(string $attribute, mixed $value, Closure $fail): void
    {
        $chosenIds = array_map(fn (mixed $device): int => (int) data_get($device, 'id'), $this->devices);

        if (array_diff($chosenIds, $this->deviceTypes()->modelKeys()) !== []) {
            $fail('Elige solo tipos de dispositivo activos.');
        }
    }

    /**
     * Fail when a chosen section cannot be verified: it is not internal or external, or it is deactivated and the
     * checkpoint section did not verify it already.
     */
    private function onlyVerifiableSections(string $attribute, mixed $value, Closure $fail): void
    {
        if (! $this->isVerification()) {
            return;
        }

        $chosenIds = array_map(fn (mixed $id): int => (int) $id, $this->verifiedSectionIds);

        if (array_diff($chosenIds, $this->verifiableSections()->modelKeys()) !== []) {
            $fail('Elige solo secciones internas o externas activas.');
        }
    }

    /**
     * Fail when a device type to verify is not carried by the sections the checkpoint section verifies (T145).
     */
    private function onlyCarriedDeviceTypes(string $attribute, mixed $value, Closure $fail): void
    {
        if (! $this->isVerification()) {
            return;
        }

        $chosenIds = array_map(fn (mixed $id): int => (int) $id, $this->verifiedDeviceTypeIds);

        if (array_diff($chosenIds, $this->carriedDeviceTypeIds()) !== []) {
            $fail('Elige solo tipos de dispositivo que lleven las secciones que verifica.');
        }
    }

    /**
     * Get the security device types the chosen sections to verify carry.
     *
     * @return list<int>
     */
    private function carriedDeviceTypeIds(): array
    {
        $chosenIds = array_map(fn (mixed $id): int => (int) $id, $this->verifiedSectionIds);

        return array_values(array_unique($this->verifiableSections()
            ->filter(fn (CertificationSection $section): bool => in_array($section->id, $chosenIds, true))
            ->flatMap(fn (CertificationSection $section): array => $section->securityDeviceTypes->modelKeys())
            ->all()));
    }

    /**
     * Fail when a section that a checkpoint section verifies is turned into a checkpoint section: the link would point
     * to a step of the checkpoint.
     */
    private function notVerifiedWhenCheckpoint(string $attribute, mixed $value, Closure $fail): void
    {
        if (! $this->isCheckpoint() || $this->certificationSectionId === null) {
            return;
        }

        $isVerified = DB::table('certification_section_verifications')
            ->where('verified_section_id', $this->certificationSectionId)
            ->exists();

        if ($isVerified) {
            $fail('Un paso del checkpoint verifica esta sección: quítala de ese paso antes de cambiarla a Checkpoint.');
        }
    }

    /**
     * Get what the checkpoint section asks for, as it is stored: null for the other types.
     */
    private function storedCheckpointKind(): ?string
    {
        return $this->isCheckpoint() ? $this->checkpointKind : null;
    }

    /**
     * Save what the section carries (H12) and what it verifies (H33), with the device types it limits the series to
     * (T145). A checkpoint section carries no devices of its own, and only a verification links sections.
     */
    private function syncContents(CertificationSection $certificationSection): void
    {
        $certificationSection->securityDeviceTypes()->sync($this->isCheckpoint() ? [] : $this->pivotRows());
        $certificationSection->verifiedSections()->sync(
            $this->isVerification() ? array_map(fn (mixed $id): int => (int) $id, $this->verifiedSectionIds) : [],
        );
        $certificationSection->verifiedDeviceTypes()->sync(
            $this->isVerification() ? array_map(fn (mixed $id): int => (int) $id, $this->verifiedDeviceTypeIds) : [],
        );
    }

    /**
     * Get what an internal or external section carries, in a few words: the inspector sees it when choosing it.
     */
    private function carriesText(CertificationSection $section): string
    {
        if ($section->securityDeviceTypes->isEmpty()) {
            return 'Solo foto';
        }

        return 'Lleva '.$section->securityDeviceTypes
            ->map(fn (SecurityDeviceType $deviceType): string => $deviceType->getRelationValue('pivot')->getAttribute('quantity').' × '.$section->deviceTypeName($deviceType))
            ->join(', ');
    }

    /**
     * Validate the name as it will be stored.
     */
    private function validateWithTrimmedName(): void
    {
        $this->name = trim($this->name);

        $this->validate();
    }

    /**
     * Get the rows of the pivot table: each security device type the section carries, with its quantity.
     *
     * @return array<int, array{quantity: int}>
     */
    private function pivotRows(): array
    {
        $rows = [];

        foreach ($this->devices as $device) {
            $rows[(int) data_get($device, 'id')] = ['quantity' => (int) data_get($device, 'quantity')];
        }

        return $rows;
    }
}
