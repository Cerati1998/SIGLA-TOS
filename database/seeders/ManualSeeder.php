<?php

namespace Database\Seeders;

use App\Actions\BulkDispatches\DispatchBulkDevices;
use App\Actions\Certifications\AddCertificationPhoto;
use App\Actions\Certifications\StartCertification;
use App\Actions\Checkpoints\AddCheckpointPhoto;
use App\Actions\Checkpoints\MarkCheckpointSeries;
use App\Actions\Checkpoints\StartCheckpoint;
use App\Actions\GpsDevices\InstallGpsDevice;
use App\Actions\GpsDevices\RemoveGpsDevice;
use App\Actions\KitDispatches\DispatchKits;
use App\Actions\Reinspections\CloseReinspection;
use App\Actions\Reinspections\ReplaceReinspectionDevice;
use App\Actions\Reinspections\StartReinspection;
use App\Enums\BulkDispatchReason;
use App\Enums\GpsDeviceStatus;
use App\Enums\KitStatus;
use App\Enums\PaymentCondition;
use App\Enums\SecurityDeviceStatus;
use App\Models\Branch;
use App\Models\Certification;
use App\Models\CertificationStep;
use App\Models\Checkpoint;
use App\Models\CheckpointMark;
use App\Models\Client;
use App\Models\GpsDevice;
use App\Models\Identity;
use App\Models\Kit;
use App\Models\Role;
use App\Models\SecurityDevice;
use App\Models\ShippingLine;
use App\Models\User;
use App\Models\VehicleBody;
use App\Models\Vessel;
use App\Models\Worker;
use App\Models\YardZone;
use App\Services\Sigla1LookupResult;
use Illuminate\Database\Seeder;
use Illuminate\Http\UploadedFile;
use Illuminate\Support\Carbon;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Hash;
use Illuminate\Support\Facades\Storage;
use RuntimeException;

/**
 * The made-up data of the screenshots of the manual of SIGLA 2.0 (H52), so that no real client, shipper, driver or
 * worker shows in it (decision of the user of 2026-12-16): the catalogs, one user per role, the sample data of
 * LocalTestingSeeder up to the dispatch of kits, and a week of certifications, some with their checkpoint, so that the
 * dashboard and the reports have data, and some clients and bulk dispatches, so that their lists are not empty. Two
 * dispatched kits are left to assign on screen. Three more Maersk certifications show the reinspection: one with an
 * incorrect series in its checkpoint, one in reinspection and one back from it.
 * It goes in a database of its own, never in the one of daily work nor in production (see docs/manual/README.md):
 * DB_DATABASE=sigla_manual php artisan migrate:fresh --seeder=ManualSeeder
 *
 * @phpstan-import-type GateOutRequest from Sigla1LookupResult
 */
class ManualSeeder extends Seeder
{
    /**
     * The password of the users of the manual. They only exist in the database of the manual.
     */
    public const string PASSWORD = 'manual-sigla-2';

    /**
     * The users of the manual, one per role, by the key of their role: their name and their email.
     *
     * @var array<string, array{name: string, email: string}>
     */
    public const array USERS = [
        Role::ADMIN => ['name' => 'Andrea Salazar Ríos', 'email' => 'administrador@manual.test'],
        'supervisor' => ['name' => 'Bruno Medina Paredes', 'email' => 'supervisor@manual.test'],
        'warehouse' => ['name' => 'Carla Huamán Soto', 'email' => 'bodega@manual.test'],
        'certified_inspector' => ['name' => 'Diego Rivas León', 'email' => 'inspector@manual.test'],
        'checkpoint_inspector' => ['name' => 'Elena Campos Vera', 'email' => 'checkpoint@manual.test'],
    ];

    /**
     * The start of the reference of the made-up SIGLA 1.0 requests. The fake SIGLA 1.0 of docs/manual/herramientas
     * answers the ones that are left to assign on screen with the same prefix.
     */
    public const string REFERENCE_PREFIX = 'MAN-';

    /**
     * The certifications of the week, by the code of their shipping line: the days before today, the hour, the
     * minutes it took (null while it is in process), and whether it has its checkpoint.
     *
     * @var list<array{line: string, container: string, daysAgo: int, at: string, minutes: int|null, checkpoint: bool}>
     */
    private const array CERTIFICATIONS = [
        ['line' => 'MAEU', 'container' => 'MNBU3021457', 'daysAgo' => 6, 'at' => '08:15', 'minutes' => 38, 'checkpoint' => true],
        ['line' => 'CHQT', 'container' => 'CXRU1130662', 'daysAgo' => 5, 'at' => '10:40', 'minutes' => 41, 'checkpoint' => true],
        ['line' => 'SEAT', 'container' => 'SZLU9204418', 'daysAgo' => 4, 'at' => '14:05', 'minutes' => 52, 'checkpoint' => true],
        ['line' => 'MAEU', 'container' => 'MNBU3044120', 'daysAgo' => 3, 'at' => '09:30', 'minutes' => 35, 'checkpoint' => false],
        ['line' => 'CHQT', 'container' => 'CXRU1158840', 'daysAgo' => 1, 'at' => '16:20', 'minutes' => 44, 'checkpoint' => false],
        ['line' => 'SEAT', 'container' => 'SZLU9217735', 'daysAgo' => 0, 'at' => '08:50', 'minutes' => null, 'checkpoint' => false],
    ];

    /**
     * The made-up client and shipper of each shipping line, with a document of the made-up range 20999.
     *
     * @var array<string, array{client: array{0: string, 1: string}, shipper: array{0: string, 1: string}, vessel: int, voyage: string}>
     */
    private const array SHIPMENTS = [
        'MAEU' => ['client' => ['20999990011', 'AGROEXPORTADORA LOS ANDES S.A.C.'], 'shipper' => ['20999990021', 'FRUTOS DEL VALLE S.A.C.'], 'vessel' => 0, 'voyage' => '651N'],
        'CHQT' => ['client' => ['20999990012', 'BANANERA DEL PACÍFICO S.A.'], 'shipper' => ['20999990022', 'COOPERATIVA AGRARIA SOL NACIENTE'], 'vessel' => 1, 'voyage' => '0412E'],
        'SEAT' => ['client' => ['20999990013', 'PALTAS DEL NORTE S.A.C.'], 'shipper' => ['20999990023', 'HUERTOS DE OLMOS S.A.C.'], 'vessel' => 2, 'voyage' => '118S'],
    ];

    /**
     * The made-up drivers, with a license of a made-up DNI.
     *
     * @var list<array{0: string, 1: string}>
     */
    private const array DRIVERS = [
        ['JORGE LUIS PAREDES QUISPE', 'M1A245'],
        ['RAÚL ANTONIO VEGA TORRES', 'B7K311'],
        ['MARCO ANTONIO RUIZ FLORES', 'C2D408'],
        ['PEDRO PABLO GÓMEZ SILVA', 'F5H729'],
        ['VÍCTOR HUGO CHÁVEZ ROJAS', 'A9J516'],
        ['SANTIAGO ROMERO DÍAZ', 'D3L182'],
        ['LUIS ALBERTO MENDOZA CRUZ', 'E4M265'],
        ['JULIO CÉSAR NAVARRO PAZ', 'G6N903'],
        ['ÓSCAR IVÁN SALINAS MORE', 'H8P447'],
    ];

    /**
     * The made-up clients, with a document of the made-up range 20999: their document, their business name, their
     * address, and their credit days (null when they pay in cash).
     *
     * @var list<array{0: string, 1: string, 2: string, 3: int|null}>
     */
    private const array CLIENTS = [
        ['20999990041', 'AGRÍCOLA SANTA ROSA S.A.C.', 'Av. Los Algarrobos 1250, Piura', 30],
        ['20999990042', 'EXPORTADORA MANGOS DEL NORTE S.A.C.', 'Carretera Sullana km 8, Piura', null],
        ['20999990043', 'FRUTÍCOLA VALLE VERDE E.I.R.L.', 'Jr. Ayacucho 455, Chiclayo', 15],
        ['20999990044', 'LOGÍSTICA PUERTO NORTE S.A.C.', 'Av. Grau 980, Paita', null],
    ];

    /**
     * The bulk dispatches: the days before today, the hour, the reason, the client by its place in CLIENTS (with a
     * sale), and how many devices they take.
     *
     * @var list<array{daysAgo: int, at: string, reason: BulkDispatchReason, client: int|null, devices: int, notes: string|null}>
     */
    private const array BULK_DISPATCHES = [
        ['daysAgo' => 5, 'at' => '11:10', 'reason' => BulkDispatchReason::Sale, 'client' => 0, 'devices' => 10, 'notes' => 'Venta pedida por correo.'],
        ['daysAgo' => 2, 'at' => '15:30', 'reason' => BulkDispatchReason::Sale, 'client' => 2, 'devices' => 5, 'notes' => null],
        ['daysAgo' => 0, 'at' => '09:05', 'reason' => BulkDispatchReason::Operation, 'client' => null, 'devices' => 2, 'notes' => 'Reposición en patio.'],
    ];

    /**
     * The Maersk certifications of the reinspection, after the ones of the week: the days before today, the hour, the
     * minutes it took, the series that is incorrect in its checkpoint (by the section of the certification and the type
     * of the device), how far it goes (marked: the checkpoint waits for the reinspection to start; open: in
     * reinspection; closed: back to the checkpoint) and the reason.
     *
     * @var list<array{container: string, daysAgo: int, at: string, minutes: int, section: string, type: string, stage: string, reason: string|null}>
     */
    private const array REINSPECTIONS = [
        ['container' => 'MNBU3062514', 'daysAgo' => 2, 'at' => '10:10', 'minutes' => 37, 'section' => 'Ventilador', 'type' => 'Cinta de inspección', 'stage' => 'closed', 'reason' => 'La cinta del ventilador está rota.'],
        ['container' => 'MNBU3051298', 'daysAgo' => 1, 'at' => '11:25', 'minutes' => 42, 'section' => 'Puerta cerrada y panorámica', 'type' => 'Sello botella', 'stage' => 'open', 'reason' => 'El sello botella de la puerta no corresponde a la serie registrada.'],
        ['container' => 'MNBU3078831', 'daysAgo' => 0, 'at' => '07:40', 'minutes' => 36, 'section' => 'Ventilador', 'type' => 'Cinta de inspección', 'stage' => 'marked', 'reason' => null],
    ];

    private User $inspector;

    private User $checkpointInspector;

    public function run(): void
    {
        if (app()->isProduction()) {
            throw new RuntimeException('ManualSeeder solo se usa en la base del manual.');
        }

        if (User::query()->where('email', self::USERS[Role::ADMIN]['email'])->exists()) {
            $this->command->warn('Los datos del manual ya estaban cargados: no se agregó nada.');

            return;
        }

        $this->call([IdentitySeeder::class, CompanySeeder::class, BranchSeeder::class, VehicleBodySeeder::class, ShippingLineSeeder::class, SecurityDeviceTypeSeeder::class, ShippingReportSectionSeeder::class, VesselSeeder::class, ContainerTypeSeeder::class, YardZoneSeeder::class, ProviderSeeder::class, GpsDeviceModelSeeder::class, RolesAndPermissionsSeeder::class]);

        $users = $this->users();
        $this->inspector = $users['certified_inspector'];
        $this->checkpointInspector = $users['checkpoint_inspector'];

        $this->call(LocalTestingSeeder::class);
        $this->certifications();
        $this->bulkDispatches($users['warehouse'], $this->clients());
        $this->reinspections($users['warehouse']);
        $this->secondBranch();

        $this->command->info(sprintf('Datos del manual cargados: %d usuarios, uno por rol, y %d certificaciones de la semana.', count(self::USERS), count(self::CERTIFICATIONS)));
    }

    /**
     * Create a second branch, without users or records, so that «Cambiar sucursal» shows how one is chosen (T144).
     */
    private function secondBranch(): void
    {
        $mainBranch = Branch::query()->where('code', BranchSeeder::MAIN_BRANCH_CODE)->firstOrFail();

        Branch::query()->create([
            'company_id' => $mainBranch->company_id,
            'code' => '0002',
            'name' => 'Depot Callao - Macromar',
            'ubigeo' => '070101',
            'address' => 'AV. NÉSTOR GAMBETTA 1250, CALLAO',
        ]);
    }

    /**
     * Create one user per role, the admin first, because LocalTestingSeeder acts as the first user.
     *
     * @return array<string, User>
     */
    private function users(): array
    {
        $branchId = Branch::query()->where('code', BranchSeeder::MAIN_BRANCH_CODE)->value('id');
        $identityId = Identity::query()->orderBy('id')->value('id');
        $password = Hash::make(self::PASSWORD);
        $users = [];
        $number = 0;

        foreach (self::USERS as $roleKey => $data) {
            $number++;
            $user = User::query()->forceCreate([
                'name' => $data['name'],
                'email' => $data['email'],
                'identity_id' => $identityId,
                'document_number' => sprintf('9900000%d', $number),
                'branch_id' => $branchId,
                'email_verified_at' => now(),
                'password' => $password,
            ]);
            $user->assignRole(Role::query()->where('key', $roleKey)->firstOrFail());
            $users[$roleKey] = $user;
        }

        return $users;
    }

    /**
     * Start the certifications of the week with the dispatched kits of LocalTestingSeeder, close the finished ones and
     * do the checkpoint of some.
     */
    private function certifications(): void
    {
        $yardZone = YardZone::query()->orderBy('id')->firstOrFail();
        $body = (string) VehicleBody::query()->orderBy('id')->value('name');
        $vessels = Vessel::query()->orderBy('name')->limit(3)->get()->map(fn (Vessel $vessel): string => $vessel->name)->all();
        $usedKitIds = [];

        foreach (self::CERTIFICATIONS as $index => $data) {
            $shippingLine = ShippingLine::query()->where('code', $data['line'])->firstOrFail();
            $kit = Kit::query()
                ->where('shipping_line_id', $shippingLine->id)
                ->where('status', KitStatus::Dispatched)
                ->whereNotIn('id', $usedKitIds)
                ->orderBy('id')
                ->first() ?? throw new RuntimeException("No queda un kit despachado de {$data['line']}.");
            $usedKitIds[] = $kit->id;

            $startedAt = Carbon::parse(today(config('app.display_timezone'))->subDays($data['daysAgo'])->format('Y-m-d').' '.$data['at'], config('app.display_timezone'))->utc();
            Carbon::setTestNow($startedAt);

            try {
                $certification = app(StartCertification::class)->handle(
                    $this->gateOutRequest($index, $data, $vessels, $body, $startedAt),
                    $shippingLine,
                    $kit,
                    null,
                    $yardZone,
                    $this->inspector,
                );

                if ($data['minutes'] !== null) {
                    Carbon::setTestNow($startedAt->copy()->addMinutes($data['minutes']));
                    $this->close($certification);
                }

                if ($data['checkpoint']) {
                    $this->checkpoint($certification, $startedAt->copy()->addHours(6));
                }
            } finally {
                Carbon::setTestNow();
            }
        }
    }

    /**
     * Dispatch three more Maersk kits and certify them, each one up to its stage of the reinspection, as the screens
     * do. Their photos are made-up images on a fake disk, so that no file goes to the S3 storage of the photos (see
     * PhotoStorage): they do not show in the screenshots of the reinspection.
     */
    private function reinspections(User $warehouseUser): void
    {
        Storage::fake('s3');

        $shippingLine = ShippingLine::query()->where('code', 'MAEU')->firstOrFail();
        $kits = Kit::query()
            ->where('shipping_line_id', $shippingLine->id)
            ->where('status', KitStatus::Built)
            ->orderBy('id')
            ->limit(count(self::REINSPECTIONS))
            ->get();
        $kitIds = array_values($kits->map(fn (Kit $kit): int => $kit->id)->all());
        $gpsDeviceIds = GpsDevice::query()
            ->where('status', GpsDeviceStatus::Available)
            ->where('branch_id', $warehouseUser->branch_id)
            ->orderBy('code')
            ->limit(count($kitIds))
            ->get()
            ->map(fn (GpsDevice $gpsDevice): int => $gpsDevice->id)
            ->values()
            ->all();

        if (count($kitIds) < count(self::REINSPECTIONS) || count($gpsDeviceIds) < count($kitIds)) {
            throw new RuntimeException('No quedan kits armados de Maersk o candados GPS para la reinspección.');
        }

        $firstDay = Carbon::parse(today(config('app.display_timezone'))->subDays(self::REINSPECTIONS[0]['daysAgo'])->format('Y-m-d').' 07:00', config('app.display_timezone'))->utc();
        Carbon::setTestNow($firstDay);

        try {
            app(DispatchKits::class)->handle(Worker::query()->orderBy('id')->firstOrFail(), $kitIds, array_combine($kitIds, $gpsDeviceIds), $warehouseUser);
        } finally {
            Carbon::setTestNow();
        }

        $yardZone = YardZone::query()->orderBy('id')->firstOrFail();
        $body = (string) VehicleBody::query()->orderBy('id')->value('name');
        $vessels = Vessel::query()->orderBy('name')->limit(3)->get()->map(fn (Vessel $vessel): string => $vessel->name)->all();

        foreach (self::REINSPECTIONS as $offset => $data) {
            $index = count(self::CERTIFICATIONS) + $offset;
            $startedAt = Carbon::parse(today(config('app.display_timezone'))->subDays($data['daysAgo'])->format('Y-m-d').' '.$data['at'], config('app.display_timezone'))->utc();
            Carbon::setTestNow($startedAt);

            try {
                $certification = app(StartCertification::class)->handle(
                    $this->gateOutRequest($index, ['line' => 'MAEU', 'container' => $data['container'], 'daysAgo' => $data['daysAgo'], 'at' => $data['at'], 'minutes' => $data['minutes'], 'checkpoint' => true], $vessels, $body, $startedAt),
                    $shippingLine,
                    $kits[$offset],
                    null,
                    $yardZone,
                    $this->inspector,
                );

                Carbon::setTestNow($startedAt->copy()->addMinutes($data['minutes']));
                $this->close($certification);

                $this->reinspection($certification, $data, $startedAt->copy()->addHours(3), $warehouseUser);
            } finally {
                Carbon::setTestNow();
            }
        }
    }

    /**
     * Do the checkpoint of a closed certification with one incorrect series, with a photo in each step of photos, and
     * take it up to its stage of the reinspection.
     *
     * @param  array{container: string, daysAgo: int, at: string, minutes: int, section: string, type: string, stage: string, reason: string|null}  $data
     */
    private function reinspection(Certification $certification, array $data, Carbon $startedAt, User $warehouseUser): void
    {
        Carbon::setTestNow($startedAt);
        $checkpoint = app(StartCheckpoint::class)->handle($certification, $this->checkpointInspector);

        $wrongStep = CertificationStep::query()
            ->where('certification_id', $certification->id)
            ->whereHas('section', fn ($sections) => $sections->where('name', $data['section']))
            ->with('devices.lot.securityDeviceType')
            ->firstOrFail();
        $wrongDevice = $wrongStep->devices->first(fn (SecurityDevice $device): bool => $device->lot->securityDeviceType->name === $data['type'])
            ?? throw new RuntimeException("La sección {$data['section']} no tiene un dispositivo de tipo {$data['type']}.");

        foreach ($checkpoint->steps()->with('marks')->get() as $step) {
            if (! $step->isVerification()) {
                app(AddCheckpointPhoto::class)->handle($checkpoint, $step, $this->photo(), $this->photo(), $this->checkpointInspector);
            }

            $step->marks->each(fn (CheckpointMark $mark) => app(MarkCheckpointSeries::class)->handle($mark, $mark->security_device_id !== $wrongDevice->id, $this->checkpointInspector));
        }

        if ($data['stage'] === 'marked' || $data['reason'] === null) {
            return;
        }

        Carbon::setTestNow($startedAt->copy()->addMinutes(12));
        $reinspection = app(StartReinspection::class)->handle($checkpoint->fresh() ?? $checkpoint, $data['reason'], $this->checkpointInspector);

        Carbon::setTestNow($startedAt->copy()->addMinutes(40));
        $extra = $this->extraDevice($certification, $wrongDevice, $warehouseUser);

        if ($data['stage'] === 'open') {
            return;
        }

        Carbon::setTestNow($startedAt->copy()->addMinutes(95));
        $refusal = app(ReplaceReinspectionDevice::class)->handle($reinspection->devices()->firstOrFail(), $extra->serial_number, $this->photo(), $this->photo(), $this->inspector);

        if ($refusal !== null) {
            throw new RuntimeException($refusal);
        }

        app(AddCertificationPhoto::class)->handle($wrongStep, $this->photo(), $this->photo(), $this->inspector);

        Carbon::setTestNow($startedAt->copy()->addMinutes(100));
        app(CloseReinspection::class)->handle($certification, $this->inspector);
    }

    /**
     * Dispatch in bulk, for the operation of the kit of the certification, an available device of the same type as the
     * incorrect one, as bodega does for a reinspection.
     */
    private function extraDevice(Certification $certification, SecurityDevice $wrongDevice, User $warehouseUser): SecurityDevice
    {
        $extra = SecurityDevice::query()
            ->where('status', SecurityDeviceStatus::Available)
            ->whereDoesntHave('kits')
            ->whereDoesntHave('bulkDispatches')
            ->whereHas('lot', fn ($lots) => $lots->where('security_device_type_id', $wrongDevice->lot->security_device_type_id))
            ->orderBy('id')
            ->first() ?? throw new RuntimeException('No queda un dispositivo disponible para la reinspección.');

        app(DispatchBulkDevices::class)->handle([
            'receiver_id' => Worker::query()->orderBy('id')->firstOrFail()->id,
            'reason' => BulkDispatchReason::Operation->value,
            'client_id' => null,
            'kit_id' => $certification->kit_id,
            'yard_zone_id' => YardZone::query()->where('branch_id', $warehouseUser->branch_id)->orderBy('id')->value('id'),
            'notes' => "Reinspección de {$certification->container}.",
        ], [$extra->id], $warehouseUser);

        return $extra;
    }

    /**
     * A made-up photo, only for the database of the manual.
     */
    private function photo(): UploadedFile
    {
        return UploadedFile::fake()->image('foto.jpg', 640, 480);
    }

    /**
     * Create the made-up clients.
     *
     * @return list<Client>
     */
    private function clients(): array
    {
        return array_map(fn (array $data): Client => Client::query()->create([
            'identity_id' => '6',
            'document_number' => $data[0],
            'business_name' => $data[1],
            'address' => $data[2],
            'payment_condition' => $data[3] === null ? PaymentCondition::Cash : PaymentCondition::Credit,
            'credit_days' => $data[3],
        ]), self::CLIENTS);
    }

    /**
     * Dispatch devices in bulk as the screen does, each time from the next Available devices out of a kit of one lot,
     * so that the shipping lines that dispatch in order keep it. The operation goes to the kit of the certification of
     * today.
     *
     * @param  list<Client>  $clients
     */
    private function bulkDispatches(User $user, array $clients): void
    {
        $workers = Worker::query()->orderBy('id')->get();
        $yardZoneId = YardZone::query()->where('branch_id', $user->branch_id)->orderBy('id')->value('id')
            ?? throw new RuntimeException('No hay una zona de patio en la sede de bodega.');
        $operationKitId = Certification::query()->whereNull('closed_at')->latest('id')->value('kit_id');

        foreach (self::BULK_DISPATCHES as $index => $data) {
            $lotId = SecurityDevice::query()
                ->where('status', SecurityDeviceStatus::Available)
                ->whereDoesntHave('kits')
                ->whereDoesntHave('bulkDispatches')
                ->groupBy('security_device_lot_id')
                ->havingRaw('count(*) >= ?', [$data['devices']])
                ->orderBy('security_device_lot_id')
                ->skip($index)
                ->value('security_device_lot_id') ?? throw new RuntimeException('No quedan dispositivos disponibles para despachar a granel.');

            $deviceIds = array_values(SecurityDevice::query()
                ->where('security_device_lot_id', $lotId)
                ->where('status', SecurityDeviceStatus::Available)
                ->whereDoesntHave('kits')
                ->whereDoesntHave('bulkDispatches')
                ->orderBy('id')
                ->limit($data['devices'])
                ->get(['id'])
                ->map(fn (SecurityDevice $device): int => $device->id)
                ->all());

            Carbon::setTestNow(Carbon::parse(today(config('app.display_timezone'))->subDays($data['daysAgo'])->format('Y-m-d').' '.$data['at'], config('app.display_timezone'))->utc());

            try {
                app(DispatchBulkDevices::class)->handle([
                    'receiver_id' => $workers[$index % $workers->count()]->id,
                    'reason' => $data['reason']->value,
                    'client_id' => $data['client'] === null ? null : $clients[$data['client']]->id,
                    'kit_id' => $data['reason'] === BulkDispatchReason::Operation ? $operationKitId : null,
                    'yard_zone_id' => $yardZoneId,
                    'notes' => $data['notes'],
                ], $deviceIds, $user);
            } finally {
                Carbon::setTestNow();
            }
        }
    }

    /**
     * The made-up SIGLA 1.0 request of a certification.
     *
     * @param  array{line: string, container: string, daysAgo: int, at: string, minutes: int|null, checkpoint: bool}  $data
     * @param  array<int, string>  $vessels
     * @return GateOutRequest
     */
    private function gateOutRequest(int $index, array $data, array $vessels, string $body, Carbon $startedAt): array
    {
        $shipment = self::SHIPMENTS[$data['line']];
        $documentNumber = sprintf('9950%04d', $index + 1);
        [$driverName, $plate] = self::DRIVERS[$index];

        return [
            'reference' => self::REFERENCE_PREFIX.str_pad((string) ($index + 1), 3, '0', STR_PAD_LEFT),
            'booking' => sprintf('%sBK%05d', $data['line'], 20450 + $index),
            'container' => $data['container'],
            'shipping_line' => $data['line'],
            'product' => 'PALTA HASS',
            'vessel' => $vessels[$shipment['vessel']] ?? null,
            'voyage' => $shipment['voyage'],
            'destination' => 'ROTTERDAM',
            'dispatched_at' => $startedAt->copy()->subHours(2)->setTimezone(config('app.display_timezone'))->format('Y-m-d H:i:s'),
            'client' => ['document_number' => $shipment['client'][0], 'name' => $shipment['client'][1]],
            'shipper' => ['document_number' => $shipment['shipper'][0], 'name' => $shipment['shipper'][1]],
            'carrier' => ['document_number' => '20999990031', 'name' => 'TRANSPORTES RUTA SEGURA S.A.C.'],
            'driver' => ['name' => $driverName, 'license' => 'Q'.$documentNumber, 'document_number' => $documentNumber],
            'tractor' => ['plate' => $plate, 'brand' => 'VOLVO', 'category' => 'N3', 'body' => $body, 'color' => 'BLANCO'],
            'semi_trailer' => ['plate' => 'T'.substr($plate, 1), 'brand' => 'RANDON', 'category' => 'O4', 'body' => $body, 'color' => 'GRIS'],
        ];
    }

    /**
     * Close the certification as the screen does, without photos.
     */
    private function close(Certification $certification): void
    {
        DB::transaction(function () use ($certification): void {
            $certification->update(['closed_at' => now(), 'closed_by' => $this->inspector->id]);
            Kit::query()->whereKey($certification->kit_id)->update(['status' => KitStatus::Used]);
            SecurityDevice::query()
                ->whereIn('id', DB::table('kit_security_device')->where('kit_id', $certification->kit_id)->select('security_device_id'))
                ->update(['status' => SecurityDeviceStatus::Used]);
            app(InstallGpsDevice::class)->assume($certification, $this->inspector);
        });
    }

    /**
     * Do the checkpoint of a closed certification, with every series in its place.
     */
    private function checkpoint(Certification $certification, Carbon $startedAt): void
    {
        Carbon::setTestNow($startedAt);
        $checkpoint = app(StartCheckpoint::class)->handle($certification, $this->checkpointInspector);

        foreach ($checkpoint->steps()->with('marks')->get()->flatMap->marks as $mark) {
            app(MarkCheckpointSeries::class)->handle($mark, true, $this->checkpointInspector);
        }

        Carbon::setTestNow($startedAt->copy()->addMinutes(9));

        DB::transaction(function () use ($checkpoint): void {
            $checkpoint->forceFill(['closed_at' => now(), 'closed_by' => $this->checkpointInspector->id])->save();
            app(RemoveGpsDevice::class)->assume($checkpoint, $this->checkpointInspector);
        });
    }
}
