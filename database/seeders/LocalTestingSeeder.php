<?php

namespace Database\Seeders;

use App\Actions\Drivers\AddDriverToCarrier;
use App\Actions\KitDispatches\DispatchKits;
use App\Actions\Kits\AddSecurityDeviceToKit;
use App\Actions\Kits\CreateKit;
use App\Actions\SecurityDevices\ApproveSecurityDeviceLotRange;
use App\Actions\SecurityDevices\ReceiveSecurityDeviceLots;
use App\Enums\CertificationSectionType;
use App\Enums\GpsDeviceStatus;
use App\Enums\SecurityDeviceKind;
use App\Enums\SecurityDeviceStatus;
use App\Enums\VehicleKind;
use App\Models\Carrier;
use App\Models\CertificationSection;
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
use App\Models\Vehicle;
use App\Models\VehicleBody;
use App\Models\Worker;
use Illuminate\Database\Eloquent\Factories\Sequence;
use Illuminate\Database\Seeder;
use RuntimeException;

/**
 * Sample data to try the modules locally, up to the dispatch of kits: providers, workers, the devices of some catalog
 * sections, carriers with their drivers and vehicles, lots received and activated, kit types, kits Armados and Armando,
 * and four dispatches, two of them with kits of Chiquita and Seatrade ready to assign (T74). It goes through the same
 * actions as the screens.
 * DatabaseSeeder runs it only in the local environment; it can also run on its own, never in production:
 * php artisan db:seed --class=LocalTestingSeeder
 */
class LocalTestingSeeder extends Seeder
{
    /**
     * The document of the first sample provider: if it exists, the sample data was loaded already.
     */
    public const string MARKER_DOCUMENT = '20999999901';

    private User $user;

    /**
     * Load the sample data.
     */
    public function run(): void
    {
        if (app()->isProduction()) {
            throw new RuntimeException('LocalTestingSeeder solo se usa en un entorno local.');
        }

        if (Provider::withTrashed()->where('document_number', self::MARKER_DOCUMENT)->exists()) {
            $this->command->warn('Los datos de prueba ya estaban cargados: no se agregó nada.');

            return;
        }

        $this->user = User::query()->orderBy('id')->firstOrFail();

        $providers = $this->providers();
        $workers = $this->workers($providers);
        $this->carriers();

        $maersk = ShippingLine::query()->where('code', 'MAEU')->firstOrFail();
        $hapagLloyd = ShippingLine::query()->where('code', 'HLCU')->firstOrFail();
        $chiquita = ShippingLine::query()->where('code', 'CHQT')->firstOrFail();
        $seatrade = ShippingLine::query()->where('code', 'SEAT')->firstOrFail();
        $containerSeal = SecurityDeviceType::query()->where('name', 'Precinto de naviera')->firstOrFail();
        $bottleSeal = SecurityDeviceType::query()->where('name', 'Sello botella')->firstOrFail();
        $inspectionTape = SecurityDeviceType::query()->where('name', 'Cinta de inspección')->firstOrFail();
        $pouch = SecurityDeviceType::query()->where('name', 'Funda')->firstOrFail();
        $this->certificationSections($containerSeal, $bottleSeal, $inspectionTape);

        $this->announcement($maersk, $providers[0], [[$pouch, 'FMK', 1, 30], [$containerSeal, 'MSK', 1, 60], [$bottleSeal, 'SB', 1001, 1120]]);
        $this->announcement($maersk, $providers[1], [[$inspectionTape, 'CIN', 1, 120]]);
        $this->announcement($hapagLloyd, $providers[0], [[$pouch, 'FHL', 1, 30]]);
        $this->announcement($hapagLloyd, $providers[1], [[$bottleSeal, 'HLS', 1, 60]]);
        $this->announcement($chiquita, $providers[0], [[$pouch, 'FCQ', 1, 30], [$containerSeal, 'CHQ', 1, 30], [$bottleSeal, 'CQB', 1, 30]]);
        $this->announcement($chiquita, $providers[1], [[$inspectionTape, 'CQC', 1, 30]]);
        $this->announcement($seatrade, $providers[0], [[$pouch, 'FST', 1, 30], [$containerSeal, 'SEA', 1, 30], [$bottleSeal, 'STB', 1, 30]]);
        $this->announcement($seatrade, $providers[1], [[$inspectionTape, 'STC', 1, 30]]);

        $containerType = ContainerType::query()->orderBy('id')->firstOrFail();
        $reeferKit = KitType::factory()
            ->carrying($pouch, 1)
            ->carrying($containerSeal, 1)
            ->carrying($bottleSeal, 2)
            ->hasAttached($inspectionTape, ['quantity' => 3, 'internal_quantity' => 1, 'external_quantity' => 2], 'securityDeviceTypes')
            ->create(['name' => 'Kit de seguridad reefer', 'container_type_id' => $containerType->id]);
        $sealsKit = KitType::factory()
            ->carrying($pouch, 1)
            ->carrying($bottleSeal, 2)
            ->create(['name' => 'Kit de cambio de sellos', 'container_type_id' => $containerType->id]);

        $reeferKits = array_map(fn (): Kit => $this->kit($reeferKit, $maersk), range(1, 6));
        $this->kit($reeferKit, $maersk, leaveMissing: 1);
        $this->kit($reeferKit, $maersk, leaveMissing: 6);
        $sealsKits = array_map(fn (): Kit => $this->kit($sealsKit, $hapagLloyd), range(1, 4));
        $chiquitaKits = array_map(fn (): Kit => $this->kit($reeferKit, $chiquita), range(1, 4));
        $seatradeKits = array_map(fn (): Kit => $this->kit($reeferKit, $seatrade), range(1, 4));

        $this->gpsDevices();
        $this->dispatchKits($workers[0], [$reeferKits[0], $reeferKits[1]]);
        $this->dispatchKits($workers[1], [$sealsKits[0]]);
        $this->dispatchKits($workers[0], array_slice($chiquitaKits, 0, 3));
        $this->dispatchKits($workers[1], array_slice($seatradeKits, 0, 3));

        $this->command->info('Datos de prueba cargados: 20 kits (9 Armados por despachar, 2 Armando y 9 ya despachados en 4 despachos, 3 de Chiquita y 3 de Seatrade listos para asignar) y 20 candados GPS (9 despachados con su kit).');
    }

    /**
     * Create twenty own GPS locks in the branch of the user (H44).
     */
    private function gpsDevices(): void
    {
        $model = GpsDeviceModel::query()->orderBy('id')->first() ?? GpsDeviceModel::factory()->create();

        GpsDevice::factory()
            ->count(20)
            ->sequence(fn (Sequence $sequence): array => ['code' => sprintf('HBT%03d', $sequence->index + 1)])
            ->create(['gps_device_model_id' => $model->id, 'branch_id' => $this->user->branch_id]);
    }

    /**
     * Dispatch the kits to the worker, each one with the next available GPS lock.
     *
     * @param  list<Kit>  $kits
     */
    private function dispatchKits(Worker $worker, array $kits): void
    {
        $kitIds = array_map(fn (Kit $kit): int => $kit->id, $kits);
        $gpsDeviceIds = GpsDevice::query()
            ->where('status', GpsDeviceStatus::Available)
            ->where('branch_id', $this->user->branch_id)
            ->orderBy('code')
            ->limit(count($kitIds))
            ->pluck('id')
            ->all();

        app(DispatchKits::class)->handle($worker, $kitIds, array_combine($kitIds, $gpsDeviceIds), $this->user);
    }

    /**
     * Create three providers, the first one with the marker document.
     *
     * @return list<Provider>
     */
    private function providers(): array
    {
        return [
            Provider::factory()->create(['document_number' => self::MARKER_DOCUMENT, 'business_name' => 'Precintos del Norte S.A.C.']),
            Provider::factory()->create(['business_name' => 'Seguridad Portuaria E.I.R.L.']),
            Provider::factory()->create(['business_name' => 'Cintas y Sellos del Perú S.A.']),
        ];
    }

    /**
     * Create four own workers and two of a provider.
     *
     * @param  list<Provider>  $providers
     * @return list<Worker>
     */
    private function workers(array $providers): array
    {
        $own = Worker::factory()->count(4)->sequence(
            ['full_name' => 'Juan Pérez Ramos', 'position' => 'Inspector'],
            ['full_name' => 'María Quispe Flores', 'position' => 'Inspectora'],
            ['full_name' => 'Carlos Sánchez Díaz', 'position' => 'Checker de lavado'],
            ['full_name' => 'Rosa Chávez Vega', 'position' => 'Supervisora'],
        )->create(['is_own' => true]);

        $fromProvider = Worker::factory()->count(2)->sequence(
            ['full_name' => 'Luis Torres Mendoza', 'provider_id' => $providers[1]->id],
            ['full_name' => 'Ana Rojas Castillo', 'provider_id' => $providers[2]->id],
        )->create(['is_own' => false, 'position' => 'Técnico']);

        return [...$own->all(), ...$fromProvider->all()];
    }

    /**
     * Set the devices of some sections of the catalog (H33), so that together they make exactly the reefer kit and its
     * kits fit when they are assigned (H17, criterion 16). A section the admin already configured is left as it is.
     */
    private function certificationSections(SecurityDeviceType $containerSeal, SecurityDeviceType $bottleSeal, SecurityDeviceType $inspectionTape): void
    {
        $this->call(CertificationSectionCatalogSeeder::class);

        $sections = [
            ['Puerta cerrada y panorámica', CertificationSectionType::Internal, [[$containerSeal, 1], [$bottleSeal, 2]]],
            ['Kit de precintos en piso', CertificationSectionType::Internal, [[$inspectionTape, 1]]],
            ['Evaporadores cerrados', CertificationSectionType::External, [[$inspectionTape, 1]]],
            ['Ventilador', CertificationSectionType::External, [[$inspectionTape, 1]]],
        ];

        foreach ($sections as [$name, $type, $devices]) {
            $section = CertificationSection::query()->where('name', $name)->where('type', $type)->firstOrFail();

            if ($section->securityDeviceTypes()->exists()) {
                continue;
            }

            foreach ($devices as [$securityDeviceType, $quantity]) {
                $section->securityDeviceTypes()->attach($securityDeviceType, ['quantity' => $quantity]);
            }
        }
    }

    /**
     * Create two carriers with their drivers, and their tractors and semi-trailers.
     */
    private function carriers(): void
    {
        $addDriver = app(AddDriverToCarrier::class);
        $vehicleBodyId = VehicleBody::query()->orderBy('id')->value('id') ?? VehicleBody::factory()->create()->id;

        foreach (['Transportes Andinos S.A.C.', 'Logística del Pacífico S.R.L.'] as $index => $businessName) {
            $carrier = Carrier::factory()->create(['business_name' => $businessName]);

            foreach (range(1, 2) as $driverNumber) {
                $documentNumber = sprintf('7%07d', $index * 10 + $driverNumber);
                $addDriver->handle($carrier, $documentNumber, [
                    'full_name' => mb_strtoupper(fake()->lastName().' '.fake()->lastName().' '.fake()->firstName()),
                    'license' => 'Q'.$documentNumber,
                ]);
            }
        }

        Vehicle::factory()->count(2)->create(['kind' => VehicleKind::Tractor, 'vehicle_body_id' => $vehicleBodyId]);
        Vehicle::factory()->count(2)->create(['kind' => VehicleKind::SemiTrailer, 'vehicle_body_id' => $vehicleBodyId]);
    }

    /**
     * Receive an announcement of the entry of lots with its lots (H37), and activate each lot for dispatch (H29), all but
     * its last ten devices, which stay inactive to try the activation.
     *
     * @param  list<array{SecurityDeviceType, string, int, int}>  $lots  The type, the prefix and the first and last correlatives of each lot.
     */
    private function announcement(ShippingLine $shippingLine, Provider $provider, array $lots): void
    {
        $announcement = new SecurityDeviceAnnouncement([
            'shipping_line_id' => $shippingLine->id,
            'provider_id' => $provider->id,
            'received_at' => now()->subDays(3)->toDateString(),
            'dispatch_number' => sprintf('T001-%06d', SecurityDeviceAnnouncement::query()->count() + 1),
        ]);

        $newLots = array_map(function (array $lot): SecurityDeviceLot {
            [$type, $prefix, $start, $end] = $lot;

            return (new SecurityDeviceLot([
                'security_device_type_id' => $type->id,
                'series_prefix' => $prefix,
                'min_digits' => 7,
                'series_start' => $start,
                'series_end' => $end,
            ]))->setRelation('securityDeviceType', $type);
        }, $lots);

        if (! app(ReceiveSecurityDeviceLots::class)->handle($announcement, $newLots, $this->user)) {
            throw new RuntimeException("No se pudo recibir el anuncio de {$shippingLine->code}.");
        }

        foreach ($newLots as $lot) {
            if ($lot->requiresApproval()) {
                app(ApproveSecurityDeviceLotRange::class)->handle($lot, $lot->series_start, $lot->series_end - 10, $this->user);
            }
        }
    }

    /**
     * Create a kit with the next available pouch of its shipping line, and scan its devices, leaving the given number
     * of them missing.
     */
    private function kit(KitType $kitType, ShippingLine $shippingLine, int $leaveMissing = 0): Kit
    {
        $pouchCode = SecurityDevice::query()
            ->where('status', SecurityDeviceStatus::Available)
            ->whereHas('lot.announcement', fn ($query) => $query->where('shipping_line_id', $shippingLine->id))
            ->whereHas('lot.securityDeviceType', fn ($type) => $type->where('kind', SecurityDeviceKind::Pouch))
            ->orderBy('serial_number')
            ->value('serial_number');

        $kit = app(CreateKit::class)->handle([
            'pouchCode' => (string) $pouchCode,
            'kitTypeId' => $kitType->id,
            'shippingLineId' => $shippingLine->id,
        ], $this->user);

        if (is_string($kit)) {
            throw new RuntimeException("No se pudo crear el kit de {$shippingLine->code}: {$kit}");
        }

        $addDevice = app(AddSecurityDeviceToKit::class);
        $slots = array_values(array_filter($kit->slots(), fn (array $slot): bool => $slot['added'] < $slot['quantity']));
        $toAdd = array_sum(array_map(fn (array $slot): int => $slot['quantity'] - $slot['added'], $slots)) - $leaveMissing;

        foreach ($slots as $slot) {
            for ($added = 0; $added < $slot['quantity'] && $toAdd > 0; $added++, $toAdd--) {
                $serialNumber = SecurityDevice::query()
                    ->where('status', SecurityDeviceStatus::Available)
                    ->whereHas('lot.announcement', fn ($query) => $query->where('shipping_line_id', $shippingLine->id))
                    ->whereHas('lot', fn ($query) => $query->where('security_device_type_id', $slot['securityDeviceTypeId']))
                    ->orderBy('serial_number')
                    ->value('serial_number');

                $reason = $addDevice->handle($kit, $slot['key'], (string) $serialNumber);

                if ($reason !== null) {
                    throw new RuntimeException("No se pudo armar {$kit->pouch_code}: {$reason}");
                }
            }
        }

        return $kit->refresh();
    }
}
