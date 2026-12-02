<?php

namespace App\Actions\KitDispatches;

use App\Actions\GpsDevices\AssignGpsDeviceToKit;
use App\Enums\KitStatus;
use App\Models\GpsDevice;
use App\Models\Kit;
use App\Models\KitDispatch;
use App\Models\User;
use App\Models\Worker;
use Illuminate\Database\Eloquent\Collection;
use Illuminate\Support\Collection as SupportCollection;
use Illuminate\Support\Facades\DB;
use Illuminate\Validation\ValidationException;

class DispatchKits
{
    public function __construct(private FindKitToDispatch $findKitToDispatch, private AssignGpsDeviceToKit $assignGpsDeviceToKit) {}

    /**
     * Dispatch the kits to the worker, each one with its GPS lock, all or none (H15 and H44). Each kit and each lock is
     * checked again under a lock, in case another user dispatched it or changed it after it was chosen. The kits and
     * their locks become Despachado and the security devices stay En un kit.
     *
     * @param  list<int>  $kitIds
     * @param  array<int, int>  $gpsDeviceIds  The id of the GPS lock of each kit, by the id of the kit.
     *
     * @throws ValidationException With the key "kitIds", when a kit or its lock can no longer be dispatched.
     */
    public function handle(Worker $receiver, array $kitIds, array $gpsDeviceIds, User $user): KitDispatch
    {
        return DB::transaction(function () use ($receiver, $kitIds, $gpsDeviceIds, $user): KitDispatch {
            $kits = Kit::query()
                ->with(['kitType', 'dispatches'])
                ->whereKey($kitIds)
                ->lockForUpdate()
                ->orderBy('pouch_code')
                ->get();

            $gpsDevices = GpsDevice::withTrashed()
                ->whereKey($gpsDeviceIds)
                ->lockForUpdate()
                ->orderBy('id')
                ->get()
                ->keyBy('id');

            $rejections = $kits
                ->map(fn (Kit $kit): ?string => ($reason = $this->findKitToDispatch->rejectionReason($kit)) === null ? null : "{$kit->pouch_code}: {$reason}")
                ->filter()
                ->values();

            if ($kits->count() !== count(array_unique($kitIds))) {
                $rejections->push('Uno de los kits marcados ya no existe.');
            }

            $rejections = $rejections->concat($this->gpsDeviceRejections($kits, $gpsDevices, $gpsDeviceIds, $user));

            if ($rejections->isNotEmpty()) {
                throw ValidationException::withMessages(['kitIds' => ['No se despachó ningún kit.', ...$rejections]]);
            }

            $dispatch = KitDispatch::query()->create(['receiver_id' => $receiver->id, 'created_by' => $user->id]);
            $dispatch->kits()->attach($kits->modelKeys());
            Kit::query()->whereKey($kits->modelKeys())->update(['status' => KitStatus::Dispatched]);

            foreach ($kits as $kit) {
                $this->assignGpsDeviceToKit->handle($gpsDevices->findOrFail($gpsDeviceIds[$kit->id]), $kit, $dispatch, $user);
            }

            return $dispatch;
        });
    }

    /**
     * Get why the GPS lock of each kit cannot leave with it: there is none, it goes with two kits, or it is no longer
     * available in the branch of the user (H44, criteria 1, 2 and 4).
     *
     * @param  Collection<int, Kit>  $kits
     * @param  Collection<int, GpsDevice>  $gpsDevices
     * @param  array<int, int>  $gpsDeviceIds
     * @return SupportCollection<int, string>
     */
    private function gpsDeviceRejections(Collection $kits, Collection $gpsDevices, array $gpsDeviceIds, User $user): SupportCollection
    {
        $pouchCodes = [];
        $rejections = collect();

        foreach ($kits as $kit) {
            $gpsDevice = $gpsDevices->get($gpsDeviceIds[$kit->id] ?? 0);

            $rejections->push(match (true) {
                $gpsDevice === null => sprintf('Elige el candado de %s.', $kit->pouch_code),
                isset($pouchCodes[$gpsDevice->id]) => sprintf('%s ya va en %s.', $gpsDevice->code, $pouchCodes[$gpsDevice->id]),
                $gpsDevice->trashed() || ! $gpsDevice->isAvailable() || $gpsDevice->branch_id !== $user->branch_id => sprintf('%s ya no está Disponible en tu sucursal. Elige otro para %s.', $gpsDevice->code, $kit->pouch_code),
                default => null,
            });

            if ($gpsDevice !== null) {
                $pouchCodes[$gpsDevice->id] ??= $kit->pouch_code;
            }
        }

        return $rejections->filter()->values();
    }
}
