<?php

namespace Database\Seeders;

use App\Actions\Certifications\StartCertification;
use App\Actions\GpsDevices\InstallGpsDevice;
use App\Enums\KitStatus;
use App\Enums\SecurityDeviceStatus;
use App\Models\Certification;
use App\Models\Kit;
use App\Models\SecurityDevice;
use App\Models\ShippingLine;
use App\Models\User;
use App\Models\VehicleBody;
use App\Models\YardZone;
use App\Services\Sigla1LookupResult;
use Illuminate\Database\Seeder;
use Illuminate\Support\Carbon;
use Illuminate\Support\Facades\DB;
use RuntimeException;

/**
 * The certifications of the GWF report of week 43 (MAERSK JALAN 643N, ETA 23.10), to try the export of the GWF
 * template (H59) with the rows of the file of the company (asked by the user on 2026-12-14): each kit of
 * GwfExampleSeeder goes to the request of its container, with its booking, its shipper, its plate, its driver and the
 * hour of its inspection, and the certification is closed without photos. The driver gets a made-up DNI, and the
 * tractor a made-up brand, because the file does not have them. It only runs locally, after GwfExampleSeeder:
 * php artisan db:seed --class=GwfExampleCertificationSeeder
 *
 * @phpstan-import-type GateOutRequest from Sigla1LookupResult
 */
class GwfExampleCertificationSeeder extends Seeder
{
    /**
     * The start of the reference of the requests, with the number of the row of the file.
     */
    public const string REFERENCE_PREFIX = 'GWF43-';

    /**
     * The vessel, the voyage and the ETA of the file.
     */
    public const string VESSEL = 'MAERSK JALAN';

    public const string VOYAGE = '643N';

    public const string ETA = '2026-10-23';

    /**
     * The minutes each inspection takes, from its start to its closing.
     */
    private const int INSPECTION_MINUTES = 12;

    /**
     * Each request of the file, by its container, with the hour of its inspection in the time of Lima.
     *
     * @var array<string, array{booking: string, client: string, plate: string, driver: string, inspectedAt: string}>
     */
    public const array REQUESTS = [
        'SILU7026941' => ['booking' => 'PENL2643001', 'client' => 'AQU ANQA II S.A.C.', 'plate' => 'AVB949', 'driver' => 'JULIO RICARDO TORRES CASTRO', 'inspectedAt' => '2026-10-16 17:57'],
        'TEMU9794648' => ['booking' => 'PENL2643011', 'client' => 'SOCIEDAD AGRICOLA RAPEL S.A.C.', 'plate' => 'D1C797', 'driver' => 'OSBEL DANIEL PORTILLO ANAYA', 'inspectedAt' => '2026-10-17 10:53'],
        'MCDU1104565' => ['booking' => 'PENL2643012', 'client' => 'SOCIEDAD AGRICOLA RAPEL S.A.C.', 'plate' => 'ADF869', 'driver' => 'MIGUEL OCTAVIO PANTA ESPINOZA', 'inspectedAt' => '2026-10-17 12:52'],
        'TEMU9614427' => ['booking' => 'PENL2643013', 'client' => 'SOCIEDAD AGRICOLA RAPEL S.A.C.', 'plate' => 'BYR872', 'driver' => 'HUMBERTO JESUS SUAREZ ARGUINZONES', 'inspectedAt' => '2026-10-17 14:50'],
        'SILU7046526' => ['booking' => 'PENL2643018', 'client' => 'SOCIEDAD AGRICOLA RAPEL S.A.C.', 'plate' => 'V7G809', 'driver' => 'DUVER JOEL SILVA LIZAMA', 'inspectedAt' => '2026-10-17 14:50'],
        'TEMU9606123' => ['booking' => 'PENL2643014', 'client' => 'SOCIEDAD AGRICOLA RAPEL S.A.C.', 'plate' => 'AFC744', 'driver' => 'MIGUEL OMAR CAMPOS ASTUDILLO', 'inspectedAt' => '2026-10-17 15:36'],
        'FBIU5426213' => ['booking' => 'PENL2643002', 'client' => 'AQU ANQA II S.A.C.', 'plate' => 'APA723', 'driver' => 'RICARDO MANUEL HERRERA MONTOYA', 'inspectedAt' => '2026-10-17 16:45'],
        'TEMU9797185' => ['booking' => 'PENL2643003', 'client' => 'AQU ANQA II S.A.C.', 'plate' => 'TDJ872', 'driver' => 'CAYO DANIEL TRANCA EVANGELIO', 'inspectedAt' => '2026-10-18 16:35'],
        'SILU7045480' => ['booking' => 'PENL2643017', 'client' => 'DANPER TRUJILLO SAC', 'plate' => 'CHJ835', 'driver' => 'YENER YARANGO RAMOS', 'inspectedAt' => '2026-10-20 18:01'],
        'SILU7020882' => ['booking' => 'PENL2643005', 'client' => 'AQU ANQA II S.A.C.', 'plate' => 'A4J900', 'driver' => 'ROBERT ANGEL MENDOZA GARCIA', 'inspectedAt' => '2026-10-20 18:42'],
        'MCDU1105617' => ['booking' => 'PENL2643016', 'client' => 'CYR AGRICOLA EXPORTADORA S.A.C', 'plate' => 'A4K828', 'driver' => 'DOUGLAS SMITH VELIZ MORE', 'inspectedAt' => '2026-10-20 21:39'],
        'TEMU9795789' => ['booking' => 'PENL2643019', 'client' => 'AQU ANQA II S.A.C.', 'plate' => 'T0V802', 'driver' => 'RONY ERNESTO MORALES SOJO', 'inspectedAt' => '2026-10-21 18:51'],
    ];

    private User $user;

    /**
     * Certify and close the kits of the file.
     */
    public function run(): void
    {
        if (app()->isProduction()) {
            throw new RuntimeException('GwfExampleCertificationSeeder solo se usa en un entorno local.');
        }

        if (Certification::query()->where('gate_out_request_reference', 'like', self::REFERENCE_PREFIX.'%')->exists()) {
            $this->command->warn('Las certificaciones del reporte GWF de ejemplo ya estaban cargadas: no se agregó nada.');

            return;
        }

        $this->user = User::query()->orderBy('id')->firstOrFail();
        $maersk = ShippingLine::query()->where('code', 'MAEU')->firstOrFail();
        $yardZone = YardZone::query()->orderBy('id')->firstOrFail();
        $body = (string) VehicleBody::query()->orderBy('id')->value('name');
        $number = 0;

        foreach (self::REQUESTS as $container => $request) {
            $number++;
            $kit = Kit::query()->where('pouch_code', GwfExampleSeeder::KITS[$container]['pouch'])->first();

            if ($kit === null || $kit->status !== KitStatus::Dispatched) {
                throw new RuntimeException("El kit del contenedor {$container} no está Despachado: corre antes GwfExampleSeeder.");
            }

            $inspectedAt = Carbon::parse($request['inspectedAt'], config('app.display_timezone'))->utc();
            Carbon::setTestNow($inspectedAt);

            try {
                $certification = app(StartCertification::class)->handle($this->gateOutRequest($number, $container, $request, $body), $maersk, $kit, null, $yardZone, $this->user);
                Carbon::setTestNow($inspectedAt->copy()->addMinutes(self::INSPECTION_MINUTES));
                $this->close($certification);
            } finally {
                Carbon::setTestNow();
            }

            $call = $certification->vesselCall;

            if ($call !== null && $call->eta === null) {
                $call->update(['eta' => self::ETA]);
            }
        }

        $this->command->info(sprintf('Reporte GWF de ejemplo: %d certificaciones de %s - %s cerradas sin fotos, del 16/10/2026 al 21/10/2026.', count(self::REQUESTS), self::VESSEL, self::VOYAGE));
    }

    /**
     * Get the request of a container as SIGLA 1.0 would send it, with a made-up DNI and license for its driver and a
     * made-up brand for its tractor.
     *
     * @param  array{booking: string, client: string, plate: string, driver: string, inspectedAt: string}  $request
     * @return GateOutRequest
     */
    private function gateOutRequest(int $number, string $container, array $request, string $body): array
    {
        $documentNumber = sprintf('9943%04d', $number);

        return [
            'reference' => self::REFERENCE_PREFIX.str_pad((string) $number, 2, '0', STR_PAD_LEFT),
            'booking' => $request['booking'],
            'container' => $container,
            'shipping_line' => 'MAERSK LINE',
            'product' => null,
            'vessel' => self::VESSEL,
            'voyage' => self::VOYAGE,
            'destination' => null,
            'dispatched_at' => null,
            'client' => ['document_number' => null, 'name' => $request['client']],
            'shipper' => ['document_number' => null, 'name' => $request['client']],
            'carrier' => ['document_number' => null, 'name' => null],
            'driver' => ['name' => $request['driver'], 'license' => 'Q'.$documentNumber, 'document_number' => $documentNumber],
            'tractor' => ['plate' => $request['plate'], 'brand' => 'SIN MARCA', 'category' => null, 'body' => $body, 'color' => null],
            'semi_trailer' => ['plate' => null, 'brand' => null, 'category' => null, 'body' => null, 'color' => null],
        ];
    }

    /**
     * Close the certification without photos, as the user asked: the same as CloseCertification, but without checking
     * that every section has its photo. The kit and its devices become Usado and the GPS lock Instalado.
     */
    private function close(Certification $certification): void
    {
        DB::transaction(function () use ($certification): void {
            $certification->update(['closed_at' => now(), 'closed_by' => $this->user->id]);

            Kit::query()->whereKey($certification->kit_id)->update(['status' => KitStatus::Used]);
            SecurityDevice::query()
                ->whereIn('id', DB::table('kit_security_device')->where('kit_id', $certification->kit_id)->select('security_device_id'))
                ->update(['status' => SecurityDeviceStatus::Used]);

            app(InstallGpsDevice::class)->assume($certification, $this->user);
        });
    }
}
