<?php

namespace App\Livewire\Forms;

use App\Actions\KitDispatches\DispatchKits;
use App\Models\GpsDevice;
use App\Models\Kit;
use App\Models\KitDispatch;
use App\Models\User;
use App\Models\Worker;
use Closure;
use Illuminate\Database\Query\Builder;
use Illuminate\Validation\Rule;
use Illuminate\Validation\ValidationException;
use Livewire\Form;

/**
 * The window «Despacho masivo de kits» (H15): who receives the kits and which kits are marked.
 */
class KitDispatchForm extends Form
{
    public bool $openModal = false;

    public ?int $receiverId = null;

    /**
     * The ids of the marked kits, by scanning their pouch or with their checkbox.
     *
     * @var list<int>
     */
    public array $kitIds = [];

    /**
     * The GPS lock chosen for each marked kit (H44). It is chosen in the browser and travels once, to dispatch.
     *
     * @var list<array{kitId: int, gpsDeviceId: int|null}>
     */
    public array $gpsDevices = [];

    /**
     * Mark a kit. Return false when it was marked already.
     */
    public function mark(int $kitId): bool
    {
        $kitIds = $this->markedKitIds();

        if (in_array($kitId, $kitIds, true)) {
            return false;
        }

        $this->kitIds = [...$kitIds, $kitId];

        return true;
    }

    /**
     * Get the ids of the marked kits as integers: a checkbox sends them as text.
     *
     * @return list<int>
     */
    public function markedKitIds(): array
    {
        return array_values(array_unique(array_map('intval', $this->kitIds)));
    }

    /**
     * Get the id of the GPS lock of each marked kit, by the id of the kit.
     *
     * @return array<int, int>
     */
    public function gpsDeviceIds(): array
    {
        $gpsDeviceIds = array_map('intval', array_filter(array_column($this->gpsDevices, 'gpsDeviceId', 'kitId')));

        return array_intersect_key($gpsDeviceIds, array_flip($this->markedKitIds()));
    }

    /**
     * Validate the window and dispatch the marked kits to the worker. A kit that can no longer be dispatched stops it,
     * with the reason under the marked kits.
     */
    public function store(DispatchKits $dispatchKits, User $user): KitDispatch
    {
        $this->validate();

        try {
            return $dispatchKits->handle(Worker::query()->findOrFail($this->receiverId), $this->markedKitIds(), $this->gpsDeviceIds(), $user);
        } catch (ValidationException $exception) {
            throw ValidationException::withMessages(['form.kitIds' => $exception->errors()['kitIds'] ?? []]);
        }
    }

    /**
     * Get the validation rules of the window.
     *
     * @return array<string, mixed>
     */
    protected function rules(): array
    {
        return [
            'receiverId' => ['required', 'integer', Rule::exists(Worker::class, 'id')->where(fn (Builder $query) => $query->whereNull('deleted_at'))],
            'kitIds' => ['required', 'array', 'min:1', $this->everyKitHasItsOwnGpsDevice(...)],
            'kitIds.*' => ['integer'],
            'gpsDevices' => ['array'],
            'gpsDevices.*.kitId' => ['required', 'integer'],
            'gpsDevices.*.gpsDeviceId' => ['nullable', 'integer'],
        ];
    }

    /**
     * Check that every marked kit has its GPS lock and that no lock goes with two kits (H44, criteria 1 and 4).
     */
    private function everyKitHasItsOwnGpsDevice(string $attribute, mixed $value, Closure $fail): void
    {
        $gpsDeviceIds = $this->gpsDeviceIds();
        $pouchCodes = Kit::query()->whereKey($this->markedKitIds())->orderBy('pouch_code')->pluck('pouch_code', 'id');
        $codes = GpsDevice::withTrashed()->whereKey($gpsDeviceIds)->pluck('code', 'id');
        $taken = [];

        foreach ($pouchCodes as $kitId => $pouchCode) {
            $gpsDeviceId = $gpsDeviceIds[$kitId] ?? null;

            if ($gpsDeviceId === null) {
                $fail("Elige el candado de {$pouchCode}.");
            } elseif (isset($taken[$gpsDeviceId])) {
                $fail("{$codes->get($gpsDeviceId)} ya va en {$taken[$gpsDeviceId]}.");
            } else {
                $taken[$gpsDeviceId] = $pouchCode;
            }
        }
    }

    /**
     * Get the messages of the rules that need their own wording.
     *
     * @return array<string, string>
     */
    protected function messages(): array
    {
        return [
            'receiverId.required' => 'Elige quién recibe los kits.',
            'receiverId.exists' => 'Elige un trabajador activo.',
            'kitIds.required' => 'Marca al menos un kit para despachar.',
            'kitIds.min' => 'Marca al menos un kit para despachar.',
        ];
    }
}
