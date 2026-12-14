<?php

namespace Database\Seeders;

use App\Actions\KitDispatches\DispatchKits;
use App\Actions\Kits\AddSecurityDeviceToKit;
use App\Actions\Kits\CreateKit;
use App\Actions\SecurityDevices\ApproveSecurityDeviceLotRange;
use App\Actions\SecurityDevices\ReceiveSecurityDeviceLots;
use App\Models\ContainerType;
use App\Models\GpsDevice;
use App\Models\GpsDeviceModel;
use App\Models\Kit;
use App\Models\KitType;
use App\Models\Provider;
use App\Models\SecurityDevice;
use App\Models\SecurityDeviceAnnouncement;
use App\Models\SecurityDeviceLot;
use App\Models\SecurityDeviceType;
use App\Models\ShippingLine;
use App\Models\User;
use App\Models\Worker;
use Illuminate\Database\Eloquent\Factories\Sequence;
use Illuminate\Database\Seeder;
use RuntimeException;

/**
 * The devices of the GWF report of week 43 (MAERSK JALAN 643N, ETA 23.10), to try the export of the GWF template (H59)
 * with the series of the file of the company (asked by the user on 2026-12-14): one announcement of Maersk with a lot
 * per series of the file, all approved, a kit type with the eleven inspection tapes of the sections of the shipping
 * line report, and the twelve kits of the file, one per container, with its exact devices and dispatched with a GPS
 * lock, ready to assign to a request of Maersk. The certification and the checkpoint are done on screen.
 * It goes through the same actions as the screens, and only runs locally:
 * php artisan db:seed --class=GwfExampleSeeder
 */
class GwfExampleSeeder extends Seeder
{
    /**
     * The first inspection tape of the file: if it exists, the devices of the example were loaded already.
     */
    public const string MARKER_SERIAL_NUMBER = 'WXG6415459';

    /**
     * Each lot of the announcement: the name of its type, its prefix, its digits, its first and last correlatives and
     * its suffix. They cover every device of the file, also the ones its reinspections installed.
     *
     * @var list<array{0: string, 1: string, 2: int, 3: int, 4: int, 5: string|null}>
     */
    public const array LOTS = [
        ['Cinta de inspección', 'WXG', 7, 6414871, 6415925, null],
        ['Precinto de naviera', 'GWF', 7, 4641002, 4641043, 'H'],
        ['Precinto de naviera', 'CBP', 7, 5309034, 5309045, 'R'],
        ['Cinta puerta empty', 'PNB', 7, 645604, 645684, null],
        ['Cinta puerta full', 'PQV', 7, 792015, 792108, null],
        ['Sello plástico', 'PLA', 7, 1847009, 1847036, 'V'],
        ['Sello plástico', '', 4, 734, 886, 'ANWB'],
        ['Funda', 'SPJU', 6, 19289, 19382, null],
        ['Sello botella', 'CSP', 7, 3733059, 3733112, 'B'],
        ['Sello botella', 'CSP', 7, 7891073, 7891101, 'F'],
        ['Sello botella', 'CSP', 7, 8331704, 8331721, 'K'],
        ['Sello botella', 'CSP', 7, 8326910, 8326937, 'Z'],
    ];

    /**
     * Each kit of the file, by the container it went in: its pouch, its first inspection tape (it takes eleven in a row)
     * and the rest of its devices.
     *
     * @var array<string, array{pouch: string, firstTape: int, devices: list<string>}>
     */
    public const array KITS = [
        'SILU7026941' => ['pouch' => 'SPJU019344', 'firstTape' => 6415459, 'devices' => ['GWF4641030H', 'PNB0645657', 'PQV0792070', 'PLA1847009V', 'CSP3733112B', 'CSP8326910Z']],
        'TEMU9794648' => ['pouch' => 'SPJU019354', 'firstTape' => 6415569, 'devices' => ['GWF4641035H', 'PNB0645667', 'PQV0792080', 'PLA1847019V', 'CSP8331704K', 'CSP8326920Z']],
        'MCDU1104565' => ['pouch' => 'SPJU019289', 'firstTape' => 6414871, 'devices' => ['GWF4641002H', 'PNB0645604', 'PQV0792015', '0886ANWB', 'CSP3733059B', 'CSP7891073F']],
        'TEMU9614427' => ['pouch' => 'SPJU019317', 'firstTape' => 6415182, 'devices' => ['GWF4641016H', 'PNB0645632', 'PQV0792043', '0734ANWB', 'CSP3733087B', 'CSP7891101F']],
        'SILU7046526' => ['pouch' => 'SPJU019358', 'firstTape' => 6415613, 'devices' => ['GWF4641037H', 'PNB0645671', 'PQV0792084', 'PLA1847023V', 'CSP8331708K', 'CSP8326924Z']],
        'TEMU9606123' => ['pouch' => 'SPJU019359', 'firstTape' => 6415624, 'devices' => ['CBP5309034R', 'PNB0645672', 'PQV0792085', 'PLA1847024V', 'CSP8331709K', 'CSP8326925Z']],
        'FBIU5426213' => ['pouch' => 'SPJU019361', 'firstTape' => 6415646, 'devices' => ['CBP5309035R', 'PNB0645674', 'PQV0792087', 'PLA1847026V', 'CSP8331711K', 'CSP8326927Z']],
        'TEMU9797185' => ['pouch' => 'SPJU019365', 'firstTape' => 6415690, 'devices' => ['CBP5309037R', 'PNB0645678', 'PQV0792091', 'PLA1847030V', 'CSP8331715K', 'CSP8326931Z']],
        'SILU7045480' => ['pouch' => 'SPJU019368', 'firstTape' => 6415723, 'devices' => ['GWF4641042H', 'PNB0645681', 'PQV0792094', 'PLA1847033V', 'CSP8331718K', 'CSP8326934Z']],
        'SILU7020882' => ['pouch' => 'SPJU019369', 'firstTape' => 6415734, 'devices' => ['CBP5309039R', 'PNB0645682', 'PQV0792095', 'PLA1847034V', 'CSP8331719K', 'CSP8326935Z']],
        'MCDU1105617' => ['pouch' => 'SPJU019370', 'firstTape' => 6415745, 'devices' => ['GWF4641043H', 'PNB0645683', 'PQV0792096', 'PLA1847035V', 'CSP8331720K', 'CSP8326936Z']],
        'TEMU9795789' => ['pouch' => 'SPJU019371', 'firstTape' => 6415756, 'devices' => ['CBP5309040R', 'PNB0645684', 'PQV0792097', 'PLA1847036V', 'CSP8331721K', 'CSP8326937Z']],
    ];

    /**
     * The name of the kit type of the file.
     */
    public const string KIT_TYPE_NAME = 'Kit GWF reefer';

    /**
     * The inspection tapes of each kit: the eight external sections and the three internal ones of the report.
     */
    private const int EXTERNAL_TAPES = 8;

    private const int INTERNAL_TAPES = 3;

    private User $user;

    /**
     * Load the devices and the kits of the file.
     */
    public function run(): void
    {
        if (app()->isProduction()) {
            throw new RuntimeException('GwfExampleSeeder solo se usa en un entorno local.');
        }

        if (SecurityDevice::query()->where('serial_number', self::MARKER_SERIAL_NUMBER)->exists()) {
            $this->command->warn('Los dispositivos del reporte GWF de ejemplo ya estaban cargados: no se agregó nada.');

            return;
        }

        $this->user = User::query()->orderBy('id')->firstOrFail();
        $maersk = ShippingLine::query()->where('code', 'MAEU')->firstOrFail();
        $types = SecurityDeviceType::query()->pluck('id', 'name')->all();

        $this->receiveLots($maersk);
        $kitType = $this->kitType();
        $kits = array_map(fn (array $kit): Kit => $this->kit($kitType, $maersk, $kit, $types), array_values(self::KITS));
        $this->dispatch($kits);

        $this->command->info(sprintf('Reporte GWF de ejemplo: %d lotes de Maersk y %d kits «%s» despachados, listos para asignar.', count(self::LOTS), count($kits), self::KIT_TYPE_NAME));
    }

    /**
     * Receive the announcement of Maersk with every lot of the file, and approve each lot whole.
     */
    private function receiveLots(ShippingLine $maersk): void
    {
        $announcement = new SecurityDeviceAnnouncement([
            'shipping_line_id' => $maersk->id,
            'provider_id' => Provider::query()->orderBy('id')->value('id') ?? Provider::factory()->create()->id,
            'received_at' => now()->subDay()->toDateString(),
            'dispatch_number' => sprintf('T001-%06d', SecurityDeviceAnnouncement::query()->count() + 1),
        ]);

        $lots = array_map(function (array $lot): SecurityDeviceLot {
            [$typeName, $prefix, $digits, $start, $end, $suffix] = $lot;
            $type = SecurityDeviceType::query()->where('name', $typeName)->firstOrFail();

            return (new SecurityDeviceLot([
                'security_device_type_id' => $type->id,
                'series_prefix' => $prefix,
                'min_digits' => $digits,
                'series_start' => $start,
                'series_end' => $end,
                'series_suffix' => $suffix,
            ]))->setRelation('securityDeviceType', $type);
        }, self::LOTS);

        if (! app(ReceiveSecurityDeviceLots::class)->handle($announcement, $lots, $this->user)) {
            throw new RuntimeException('No se pudieron recibir los lotes del reporte GWF: alguna de sus series ya existe en SIGLA.');
        }

        foreach ($lots as $lot) {
            if ($lot->requiresApproval()) {
                app(ApproveSecurityDeviceLotRange::class)->handle($lot, $lot->series_start, $lot->series_end, $this->user);
            }
        }
    }

    /**
     * Get the kit type of the file, created when it does not exist: the pouch, a shipping line seal, eleven inspection
     * tapes, the empty and the full door tapes, a plastic seal and two bottle seals.
     */
    private function kitType(): KitType
    {
        $existing = KitType::query()->where('name', self::KIT_TYPE_NAME)->first();

        if ($existing !== null) {
            return $existing;
        }

        $type = fn (string $name): SecurityDeviceType => SecurityDeviceType::query()->where('name', $name)->firstOrFail();

        return KitType::factory()
            ->carrying($type('Funda'), 1)
            ->carrying($type('Precinto de naviera'), 1)
            ->carryingSplit($type('Cinta de inspección'), self::INTERNAL_TAPES, self::EXTERNAL_TAPES)
            ->carrying($type('Cinta puerta empty'), 1)
            ->carrying($type('Cinta puerta full'), 1)
            ->carrying($type('Sello plástico'), 1)
            ->carrying($type('Sello botella'), 2)
            ->create(['name' => self::KIT_TYPE_NAME, 'container_type_id' => ContainerType::query()->orderBy('id')->firstOrFail()->id]);
    }

    /**
     * Create a kit with its pouch and scan its devices: the tapes from the lowest go to the external slot first and the
     * rest of the devices to the slot of their type.
     *
     * @param  array{pouch: string, firstTape: int, devices: list<string>}  $data
     * @param  array<string, int>  $types  The id of each type, by its name.
     */
    private function kit(KitType $kitType, ShippingLine $maersk, array $data, array $types): Kit
    {
        $kit = app(CreateKit::class)->handle(['pouchCode' => $data['pouch'], 'kitTypeId' => $kitType->id, 'shippingLineId' => $maersk->id], $this->user);

        if (is_string($kit)) {
            throw new RuntimeException("No se pudo crear el kit {$data['pouch']}: {$kit}");
        }

        $tapes = array_map(fn (int $correlative): string => 'WXG'.$correlative, range($data['firstTape'], $data['firstTape'] + self::EXTERNAL_TAPES + self::INTERNAL_TAPES - 1));
        $serialsByType = [$types['Cinta de inspección'] => $tapes];

        foreach ($data['devices'] as $serialNumber) {
            $device = SecurityDevice::query()->with('lot')->where('serial_number', $serialNumber)->firstOrFail();
            $serialsByType[$device->lot->security_device_type_id][] = $serialNumber;
        }

        $addDevice = app(AddSecurityDeviceToKit::class);

        foreach ($kit->slots() as $slot) {
            for ($added = $slot['added']; $added < $slot['quantity']; $added++) {
                $serialNumber = array_shift($serialsByType[$slot['securityDeviceTypeId']]);
                $reason = $serialNumber === null ? 'le falta un dispositivo' : $addDevice->handle($kit, $slot['key'], $serialNumber);

                if ($reason !== null) {
                    throw new RuntimeException("No se pudo armar {$data['pouch']}: {$reason}");
                }
            }
        }

        return $kit->refresh();
    }

    /**
     * Dispatch the kits to an own worker, each one with a new GPS lock of the branch of the user.
     *
     * @param  list<Kit>  $kits
     */
    private function dispatch(array $kits): void
    {
        $worker = Worker::query()->where('is_own', true)->orderBy('id')->first()
            ?? Worker::factory()->create(['is_own' => true, 'full_name' => 'Inspector GWF de prueba', 'position' => 'Inspector']);
        $model = GpsDeviceModel::query()->orderBy('id')->first() ?? GpsDeviceModel::factory()->create();
        $gpsDevices = GpsDevice::factory()
            ->count(count($kits))
            ->sequence(fn (Sequence $sequence): array => ['code' => sprintf('GWF-GPS%02d', $sequence->index + 1)])
            ->create(['gps_device_model_id' => $model->id, 'branch_id' => $this->user->branch_id]);

        $kitIds = array_map(fn (Kit $kit): int => $kit->id, $kits);

        app(DispatchKits::class)->handle($worker, $kitIds, array_combine($kitIds, $gpsDevices->modelKeys()), $this->user);
    }
}
