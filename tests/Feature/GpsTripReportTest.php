<?php

namespace Tests\Feature;

use App\Actions\Certifications\AnnulCertification;
use App\Actions\Certifications\CloseCertification;
use App\Actions\Certifications\DescribeCertification;
use App\Actions\Checkpoints\CloseCheckpoint;
use App\Actions\GpsDevices\DescribeGpsTripReport;
use App\Actions\GpsDevices\InstallGpsDevice;
use App\Actions\GpsDevices\ListGpsTrips;
use App\Actions\GpsDevices\ReassignGpsDevice;
use App\Actions\GpsDevices\RemoveGpsDeviceManually;
use App\Actions\KitDispatches\DispatchKits;
use App\Enums\CertificationKitDecision;
use App\Enums\GpsDeviceStatus;
use App\Enums\GpsTripReportStatus;
use App\Enums\KitStatus;
use App\Jobs\FetchGpsTripReport;
use App\Livewire\Certifications\Details;
use App\Livewire\Certifications\GpsTripReports;
use App\Livewire\GpsDevices\ConnectivityModal;
use App\Models\Certification;
use App\Models\CertificationPhoto;
use App\Models\CertificationStep;
use App\Models\Checkpoint;
use App\Models\GpsDevice;
use App\Models\GpsDeviceMovement;
use App\Models\GpsTripReport;
use App\Models\Kit;
use App\Models\User;
use App\Models\Worker;
use App\Services\GpsTrip;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Http\Client\ConnectionException;
use Illuminate\Http\Client\Factory;
use Illuminate\Http\Client\Request;
use Illuminate\Support\Facades\Http;
use Illuminate\Support\Facades\Queue;
use Livewire\Livewire;
use PHPUnit\Framework\Attributes\DataProvider;
use RuntimeException;
use Tests\TestCase;

class GpsTripReportTest extends TestCase
{
    use RefreshDatabase;

    private const string URL = 'https://monitoring.test/xws/wsService';

    private User $user;

    private GpsDevice $lock;

    private Kit $kit;

    private Certification $certification;

    protected function setUp(): void
    {
        parent::setUp();

        $this->app->setLocale('es');
        config([
            'services.gps_24hm.url' => self::URL,
            'services.gps_24hm.user' => 'usuario.prueba',
            'services.gps_24hm.password' => 'clave-prueba',
        ]);
        Http::preventStrayRequests();

        $this->travelTo('2026-12-02 17:40:00');
        $this->user = User::factory()->withAllPermissions()->create(['name' => 'Inspector Uno']);
        $this->actingAs($this->user);
        $this->lock = GpsDevice::factory()->create(['code' => 'HBR187', 'monitoring_asset_id' => 286713, 'branch_id' => $this->user->branch_id]);
        $this->kit = Kit::factory()->create(['status' => KitStatus::Built]);
        app(DispatchKits::class)->handle(Worker::factory()->create(), [$this->kit->id], [$this->kit->id => $this->lock->id], $this->user);
        $this->kit->refresh();
        $this->certification = $this->certification($this->kit);
    }

    public function test_removing_the_lock_asks_for_its_report_in_the_background_from_its_installation_to_its_removal(): void
    {
        Queue::fake([FetchGpsTripReport::class]);
        $this->closeCertification();
        $this->travelTo('2026-12-03 09:45:00');

        $this->closeCheckpoint();

        $report = GpsTripReport::query()->sole();
        $this->assertSame([GpsTripReportStatus::Pending, $this->certification->id, 1], [$report->status, $report->certification_id, $report->request_number]);
        $this->assertSame('2026-12-02 17:40:00', $report->installation->created_at?->format('Y-m-d H:i:s'));
        $this->assertSame('2026-12-03 09:45:00', $report->removal->created_at?->format('Y-m-d H:i:s'));
        Queue::assertPushed(fn (FetchGpsTripReport $job): bool => $job->reportId === $report->id && $job->requestNumber === 1);
    }

    public function test_a_removal_that_is_not_saved_asks_for_nothing(): void
    {
        Queue::fake([FetchGpsTripReport::class]);
        $this->closeCertification();
        GpsTripReport::creating(fn () => throw new RuntimeException('boom'));

        try {
            $this->closeCheckpoint();
            $this->fail('El cierre debió fallar.');
        } catch (RuntimeException) {
            $this->assertSame(GpsDeviceStatus::Installed, $this->lock->refresh()->status);
        } finally {
            GpsTripReport::flushEventListeners();
        }

        Queue::assertNothingPushed();
    }

    public function test_removing_it_by_hand_asks_for_the_report_too(): void
    {
        Queue::fake([FetchGpsTripReport::class]);
        $this->closeCertification();

        app(RemoveGpsDeviceManually::class)->handle($this->lock->refresh(), 'Volvió por otra vía', $this->user);

        Queue::assertPushed(FetchGpsTripReport::class, 1);
    }

    public function test_a_lock_that_was_never_installed_or_has_no_id_of_24hm_asks_for_nothing(): void
    {
        Queue::fake([FetchGpsTripReport::class]);
        $this->reassign('HBR202', 287702);

        $assignment = $this->kit->gpsDeviceAssignments()->latest('id')->firstOrFail();
        $assignment->update(['monitoring_asset_id' => null]);
        $this->closeCertification();
        $this->closeCheckpoint();

        $this->assertDatabaseEmpty('gps_trip_reports');
        Queue::assertNothingPushed();
        Livewire::test(GpsTripReports::class, ['certification' => $this->certification])
            ->assertSeeInOrder(['HBR202', 'Reporte GPS', 'No disponible', 'El candado no tenía ID de 24HM al despacharse.'])
            ->assertDontSee(['HBR187', 'Consultar reporte GPS']);
    }

    public function test_annulling_the_assignment_asks_for_nothing_and_shows_no_trip(): void
    {
        Queue::fake([FetchGpsTripReport::class]);
        app(InstallGpsDevice::class)->confirm($this->certification, $this->user);

        app(AnnulCertification::class)->handle($this->certification, 'Servicio cancelado', CertificationKitDecision::Disable, $this->user);

        $this->assertSame(GpsDeviceStatus::Removed, $this->lock->refresh()->status);
        $this->assertSame([], app(ListGpsTrips::class)->handle($this->certification->refresh()));
        Queue::assertNothingPushed();
    }

    public function test_with_a_reassignment_there_is_a_report_for_each_lock_in_order(): void
    {
        Queue::fake([FetchGpsTripReport::class]);
        $this->closeCertification();
        $this->travelTo('2026-12-03 02:10:00');
        $this->reassign('HBR202', 287702);
        $this->travelTo('2026-12-03 09:45:00');
        $this->closeCheckpoint();

        $trips = app(ListGpsTrips::class)->handle($this->certification);

        $this->assertSame(['HBR187', 'HBR202'], array_map(fn (GpsTrip $trip): string => $trip->installation->gpsDevice->code, $trips));
        $this->assertSame([[8, 30], [7, 35]], array_map(fn (GpsTrip $trip): array => [
            intdiv((int) $trip->installation->created_at?->diffInMinutes($trip->removal?->created_at), 60),
            (int) $trip->installation->created_at?->diffInMinutes($trip->removal?->created_at) % 60,
        ], $trips));
        $this->assertSame(2, GpsTripReport::query()->count());
        Queue::assertPushed(FetchGpsTripReport::class, 2);
    }

    public function test_24hm_is_asked_by_the_code_of_the_lock_a_day_at_a_time_with_the_dates_in_utc_and_the_t(): void
    {
        $this->closeCertification();
        $this->travelTo('2026-12-04 05:00:00');
        $asked = [];
        Http::fake([self::URL => function (Request $request) use (&$asked) {
            preg_match('/<x:(\w+)>/', $request->body(), $operation);
            preg_match('/<IdentificadorVehiculo>(.*?)<.*<FechaHoraDesde>(.*?)<.*<FechaHoraHasta>(.*?)</', $request->body(), $values);
            $asked[] = implode(' ', [$operation[1], ...array_slice($values, 1)]);

            return $this->answer($operation[1], match ($operation[1]) {
                'ConsultarActivoPorIdActivo' => ['Activos' => [['IdActivo' => 286713, 'Alias' => 'HBR187B']]],
                'ObtenerHistoricoAlerta' => ['Alertas' => []],
                default => ['ReportePosicion' => [$this->position(str_replace('T', ' ', $values[2])), $this->position('2026-12-03 17:40:00')]],
            });
        }]);

        $this->closeCheckpoint();

        $this->assertSame([
            'ConsultarActivoPorIdActivo',
            'ObtenerHistoricoReportePosicion HBR187B 2026-12-02T17:40:00 2026-12-03T17:40:00',
            'ObtenerHistoricoAlerta HBR187B 2026-12-02T17:40:00 2026-12-03T17:40:00',
            'ObtenerHistoricoReportePosicion HBR187B 2026-12-03T17:40:00 2026-12-04T05:00:00',
            'ObtenerHistoricoAlerta HBR187B 2026-12-03T17:40:00 2026-12-04T05:00:00',
        ], $asked);
        $report = GpsTripReport::query()->sole();
        $this->assertSame(GpsTripReportStatus::Ready, $report->status);
        $this->assertSame(['2026-12-02 17:40:00', '2026-12-03 17:40:00'], array_column($report->positions ?? [], 'at'));
        $this->assertNull($report->draft);
    }

    public function test_what_24hm_gives_of_each_position_and_event_is_saved(): void
    {
        $this->trip([$this->position('2026-12-02 18:00:00', ['Velocidad' => 40.5, 'Odometro' => 20820800.0, 'Rumbo' => 110, 'Calle' => '(-5.0870,-81.0857),,Paita,Piura'])], [
            $this->position('2026-12-02 18:05:00', ['NombreAlerta' => 'BARRA ABIERTA', 'Calle' => 'Carretera Paita - Sullana ((60)),,Sullana,Piura']),
        ]);

        $report = GpsTripReport::query()->sole();
        $this->assertSame([['at' => '2026-12-02 18:00:00', 'latitude' => -5.0875, 'longitude' => -81.0861, 'speed' => 40.5, 'heading' => 110, 'odometer' => 20820800, 'address' => 'Paita, Piura', 'event' => null]], $report->positions);
        $this->assertSame(['BARRA ABIERTA', 'Carretera Paita - Sullana (60), Sullana, Piura'], [$report->events[0]['event'] ?? null, $report->events[0]['address'] ?? null]);
    }

    public function test_the_rows_are_a_position_every_ten_minutes_plus_the_events_and_the_start_of_the_long_stops(): void
    {
        $this->trip([
            $this->position('2026-12-02 17:41:00', ['Velocidad' => 5.1, 'Odometro' => 1000000.0]),
            $this->position('2026-12-02 17:45:00', ['Velocidad' => 30.0, 'Odometro' => 1002000.0]),
            $this->position('2026-12-02 17:51:00', ['Velocidad' => 30.0, 'Odometro' => 1004500.0]),
            $this->position('2026-12-02 17:53:00', ['Velocidad' => 5.0, 'Odometro' => 1005000.0]),
            $this->position('2026-12-02 18:02:00', ['Velocidad' => 0.0, 'Odometro' => 1005000.0]),
            $this->position('2026-12-02 18:08:00', ['Velocidad' => 20.0, 'Odometro' => 1005000.0]),
            $this->position('2026-12-02 18:10:00', ['Velocidad' => 2.0, 'Odometro' => 1007000.0]),
            $this->position('2026-12-02 18:24:00', ['Velocidad' => 20.0, 'Odometro' => 1008000.0]),
        ], [$this->position('2026-12-02 18:08:00', ['NombreAlerta' => 'BARRA COLOCADA', 'Odometro' => 1005000.0])], end: '2026-12-02 18:30:00');

        $description = app(DescribeGpsTripReport::class)->handle(GpsTripReport::query()->sole());

        $this->assertSame([
            ['17:41', 'En movimiento', 0.0],
            ['17:51', 'En movimiento', 4.5],
            ['17:53', 'Inicio parada prolongada', 5.0],
            ['18:02', 'Estacionado', 5.0],
            ['18:08', 'BARRA COLOCADA', 5.0],
            ['18:10', 'Estacionado', 7.0],
            ['18:24', 'En movimiento', 8.0],
        ], array_map(fn (array $row): array => [$row['point']->at->format('H:i'), $row['state'], $row['distance']], $description['rows']));
        $this->assertSame([1000.0, 1008.0, 8.0], [$description['startOdometer'], $description['endOdometer'], $description['distance']]);
    }

    public function test_a_stop_that_lasts_until_the_removal_counts_as_a_long_one(): void
    {
        $this->trip([$this->position('2026-12-02 17:50:00', ['Velocidad' => 0.0])], end: '2026-12-02 18:05:00');

        $this->assertSame(['Inicio parada prolongada'], array_column(app(DescribeGpsTripReport::class)->handle(GpsTripReport::query()->sole())['rows'], 'state'));
    }

    public function test_the_pdf_ends_with_the_traceability_of_the_lock(): void
    {
        $this->trip([
            $this->position('2026-12-02 18:00:00', ['Velocidad' => 46.5, 'Odometro' => 20820800.0]),
            $this->position('2026-12-03 09:41:00', ['Velocidad' => 2.6, 'Odometro' => 20957000.0]),
        ], [$this->position('2026-12-03 09:38:00', ['NombreAlerta' => 'BARRA ABIERTA', 'Odometro' => 20956900.0])]);

        $this->get(route('intranet.certifications.pdf', $this->certification))->assertOk()->assertHeader('content-type', 'application/pdf');
        $this->assertStringContainsStringsInOrder($this->pdfText(), [
            'Certificación de contenedor · Trazabilidad', 'Candado: HBR187', 'Instalación: 02/12/2026 12:40 · asumida al cerrar la certificación',
            'Desinstalación: 03/12/2026 04:45 · asumida al cerrar el checkpoint', 'Duración: 0 días, 16 horas y 5 minutos',
            'Odómetro inicial: 20,820.8 km', 'Odómetro final: 20,957.0 km', 'Distancia recorrida: 136.2 km',
            'Puntos recorridos', 'Fecha y hora', 'Latitud', 'Longitud', 'Velocidad (km/h)', 'Distancia recorrida (km)', 'Localización', 'Estado',
            '02/12/2026 13:00 -5.087500 -81.086100 46.5 0.0 Avenida LL, Paita, Piura En movimiento',
            '03/12/2026 04:38', '136.1', 'BARRA ABIERTA', '03/12/2026 04:41', '136.2', 'Estacionado',
        ]);
    }

    public function test_the_pdf_comes_out_without_the_report_and_says_so(): void
    {
        Queue::fake([FetchGpsTripReport::class]);
        $this->closeCertification();
        $this->closeCheckpoint();

        $this->get(route('intranet.certifications.pdf', $this->certification))->assertOk();
        $this->assertStringContainsStringsInOrder($this->pdfText(), ['Trazabilidad', 'HBR187', 'Distancia recorrida: —', 'El reporte GPS todavía no está disponible.']);
    }

    public function test_while_the_lock_is_still_installed_the_pdf_has_no_traceability(): void
    {
        $this->closeCertification();

        $this->assertStringNotContainsString('Trazabilidad', $this->pdfText());
        Livewire::test(GpsTripReports::class, ['certification' => $this->certification])
            ->assertSeeInOrder(['HBR187', 'Instalado', 'Reporte GPS', 'En viaje', 'Se pide a 24HM cuando el candado se retira.'])
            ->assertDontSee('Consultar reporte GPS');
    }

    public function test_the_detail_shows_the_report_ready_with_what_it_has(): void
    {
        $this->trip([$this->position('2026-12-02 18:00:00'), $this->position('2026-12-02 18:01:00')], [$this->position('2026-12-02 18:02:00', ['NombreAlerta' => 'BARRA ABIERTA'])]);

        Livewire::test(Details::class, ['certification' => $this->certification])
            ->assertSeeInOrder(['HBR187', 'Retirado', 'Reporte GPS', 'Listo', 'Consultar reporte GPS', '2 puntos en el PDF, de 2 posiciones y 1 evento. Consultado el 03/12/2026 a las 04:45.']);
    }

    public function test_without_positions_the_report_is_left_without_data(): void
    {
        $this->trip([]);

        $this->assertSame(GpsTripReportStatus::Empty, GpsTripReport::query()->sole()->status);
        $this->assertStringContainsString('24HM no tiene posiciones en ese período.', $this->pdfText());
        Livewire::test(GpsTripReports::class, ['certification' => $this->certification])
            ->assertSeeInOrder(['Sin datos', '24HM no tiene posiciones entre el 02/12/2026 12:40 y el 03/12/2026 04:45.']);
    }

    /**
     * @return array<string, array{0: \Closure(): mixed, 1: string}>
     */
    public static function failures(): array
    {
        return [
            'sin respuesta' => [fn () => throw new ConnectionException('timeout'), '24HM no respondió. Inténtalo en unos minutos.'],
            'más de 7 días, dentro de la lista' => [fn () => self::envelope('ObtenerHistoricoReportePosicion', ['ReportePosicion' => [['Codigo' => '15', 'Descripcion' => 'El Intervalo de tiempo es mayor a 7']]]), '24HM respondió: El Intervalo de tiempo es mayor a 7'],
            'código desconocido, con la cuenta en el mensaje' => [fn () => self::envelope('ObtenerHistoricoReportePosicion', ['Error' => 'Vehiculo HBR187 no existe en cuenta usuario.prueba']), '24HM no tiene ese dispositivo en la cuenta.'],
            'traza de su base' => [fn () => self::envelope('ObtenerHistoricoReportePosicion', ['Error' => 'SQLServerException ObtenerHistoricoAlerta']), '24HM no pudo procesar la consulta.'],
            'otro error con la cuenta' => [fn () => self::envelope('ObtenerHistoricoReportePosicion', ['Error' => 'usuario.prueba sin permiso']), '24HM respondió: … sin permiso'],
        ];
    }

    /**
     * @param  \Closure(): mixed  $response
     */
    #[DataProvider('failures')]
    public function test_a_failed_request_is_tried_three_times_says_why_without_the_account_and_does_not_stop_the_removal(\Closure $response, string $message): void
    {
        $this->closeCertification();
        $this->travelTo('2026-12-03 09:45:00');
        $asked = 0;
        Http::fake([self::URL => function (Request $request) use ($response, &$asked) {
            if (str_contains($request->body(), 'ConsultarActivoPorIdActivo')) {
                return $this->answer('ConsultarActivoPorIdActivo', ['Activos' => [['IdActivo' => 286713, 'Alias' => 'HBR187']]]);
            }

            $asked++;

            return $response();
        }]);

        $this->closeCheckpoint();

        $this->assertSame(GpsDeviceStatus::Removed, $this->lock->refresh()->status);
        $report = GpsTripReport::query()->sole();
        $this->assertSame([GpsTripReportStatus::Failed, $message, 3], [$report->status, $report->failure, $asked]);
        Livewire::test(GpsTripReports::class, ['certification' => $this->certification])->assertSeeInOrder(['Con error', $message])->assertDontSee('usuario.prueba');
    }

    public function test_the_connectivity_window_does_not_show_the_account_either(): void
    {
        Http::fake([self::URL => self::envelope('ConsultarActivoPorIdActivo', ['Error' => 'Vehiculo HBR187 no existe en cuenta usuario.prueba'])]);

        Livewire::test(ConnectivityModal::class)
            ->dispatch('show-gps-device-connectivity', gpsDeviceId: $this->lock->id)
            ->call('verify')
            ->assertSet('failure', '24HM no tiene ese dispositivo en la cuenta.');
    }

    public function test_asking_again_replaces_what_was_saved_only_when_it_ends_well(): void
    {
        $this->trip([$this->position('2026-12-02 18:00:00')]);
        $screen = Livewire::test(GpsTripReports::class, ['certification' => $this->certification]);
        $installationId = GpsTripReport::query()->sole()->installation_movement_id;

        $this->travelTo('2026-12-03 10:00:00');
        $this->fake24hm(fn () => throw new ConnectionException('timeout'));
        $screen->call('requestReport', $installationId)->assertSee('Con error')->assertSee('El PDF lleva lo consultado el 03/12/2026 a las 04:45.');
        $this->assertSame(['2026-12-02 18:00:00'], array_column(GpsTripReport::query()->sole()->positions ?? [], 'at'));

        $this->fake24hm(fn (): array => []);
        $screen->call('requestReport', $installationId)->assertSee('24HM no devolvió posiciones: se conserva lo que ya estaba guardado.');
        $this->assertSame(['2026-12-02 18:00:00'], array_column(GpsTripReport::query()->sole()->positions ?? [], 'at'));

        $this->fake24hm(fn (): array => [$this->position('2026-12-02 19:00:00')]);
        $screen->call('requestReport', $installationId)
            ->assertDispatched('toast', icon: 'success', title: 'Consulta en curso')
            ->assertSee('Consultado el 03/12/2026 a las 05:00.');
        $report = GpsTripReport::query()->sole();
        $this->assertSame([GpsTripReportStatus::Ready, 4], [$report->status, $report->request_number]);
        $this->assertSame(['2026-12-02 19:00:00'], array_column($report->positions ?? [], 'at'));
    }

    public function test_a_trip_from_before_this_story_is_asked_from_the_detail(): void
    {
        Queue::fake([FetchGpsTripReport::class]);
        $this->closeCertification();
        $this->closeCheckpoint();
        $installationId = GpsTripReport::query()->sole()->installation_movement_id;
        GpsTripReport::query()->delete();

        Livewire::test(GpsTripReports::class, ['certification' => $this->certification])
            ->assertSeeInOrder(['Sin consultar', 'Consultar reporte GPS', 'Todavía no se consultó a 24HM.'])
            ->call('requestReport', $installationId)
            ->assertSee(['Consultando…', 'Se pidió a 24HM el 02/12/2026 a las 12:40.']);

        Queue::assertPushed(FetchGpsTripReport::class, 2);
    }

    public function test_a_report_being_asked_is_not_asked_again_until_it_stalls(): void
    {
        Queue::fake([FetchGpsTripReport::class]);
        $this->closeCertification();
        $this->closeCheckpoint();
        $installationId = GpsTripReport::query()->sole()->installation_movement_id;
        $screen = Livewire::test(GpsTripReports::class, ['certification' => $this->certification])->assertSeeHtml('wire:poll.10s');

        $screen->call('requestReport', $installationId)->assertDispatched('toast', icon: 'warning', title: 'No se pudo consultar');
        $this->assertSame(1, GpsTripReport::query()->sole()->request_number);

        $this->travel(GpsTripReport::STALLED_MINUTES)->minutes();
        $screen->call('requestReport', $installationId)->assertDispatched('toast', icon: 'success');
        $this->assertSame(2, GpsTripReport::query()->sole()->request_number);
    }

    public function test_a_trip_of_another_certification_is_not_asked_from_this_one(): void
    {
        Queue::fake([FetchGpsTripReport::class]);
        $other = GpsTripReport::factory()->create(['status' => GpsTripReportStatus::Failed]);

        Livewire::test(GpsTripReports::class, ['certification' => $this->certification])
            ->call('requestReport', $other->installation_movement_id)
            ->assertDispatched('toast', icon: 'warning');

        Queue::assertNothingPushed();
    }

    public function test_a_job_of_an_older_request_has_no_effect(): void
    {
        Http::fake();
        $report = GpsTripReport::factory()->create(['request_number' => 2]);

        FetchGpsTripReport::dispatchSync($report->id, 1);
        (new FetchGpsTripReport($report->id, 1))->failed(null);

        $this->assertSame(GpsTripReportStatus::Pending, $report->refresh()->status);
        Http::assertNothingSent();
    }

    public function test_a_job_that_ends_without_saying_why_leaves_the_report_failed(): void
    {
        $report = GpsTripReport::factory()->create();

        (new FetchGpsTripReport($report->id, 1))->failed(null);

        $this->assertSame([GpsTripReportStatus::Failed, 'No se pudo completar la consulta a 24HM.'], [$report->refresh()->status, $report->failure]);
    }

    public function test_a_job_ends_before_the_queue_gives_it_up(): void
    {
        $this->assertLessThan((int) config('queue.connections.database.retry_after'), (new FetchGpsTripReport(1, 1))->timeout);
    }

    /**
     * Do a whole trip, from the closing of the certification to that of the checkpoint, with what 24HM gives.
     *
     * @param  list<array<string, mixed>>  $positions
     * @param  list<array<string, mixed>>  $events
     */
    private function trip(array $positions, array $events = [], string $end = '2026-12-03 09:45:00'): void
    {
        $this->closeCertification();
        $this->fake24hm(fn (): array => $positions, $events);
        $this->travelTo($end);
        $this->closeCheckpoint();
    }

    /**
     * Fake 24HM with the given positions and events, instead of the fake there was before.
     *
     * @param  \Closure(): list<array<string, mixed>>  $positions
     * @param  list<array<string, mixed>>  $events
     */
    private function fake24hm(\Closure $positions, array $events = []): void
    {
        Http::swap(new Factory);
        Http::preventStrayRequests();
        Http::fake([self::URL => function (Request $request) use ($positions, $events) {
            preg_match('/<x:(\w+)>/', $request->body(), $operation);

            return $this->answer($operation[1], match ($operation[1]) {
                'ConsultarActivoPorIdActivo' => ['Activos' => [['IdActivo' => str_contains($request->body(), '>287702<') ? 287702 : 286713, 'Alias' => 'HBR187']]],
                'ObtenerHistoricoAlerta' => ['Alertas' => $events],
                default => ['ReportePosicion' => $positions()],
            });
        }]);
    }

    /**
     * A row of the history of 24HM, with what changes in each test.
     *
     * @param  array<string, mixed>  $overrides
     * @return array<string, mixed>
     */
    private function position(string $at, array $overrides = []): array
    {
        return $overrides + [
            'FechaHora' => $at,
            'EstadoIgnicion' => true,
            'Latitud' => -5.0875,
            'Longitud' => -81.0861,
            'Velocidad' => 0.2,
            'Rumbo' => 90,
            'Odometro' => 20820800.0,
            'Calle' => 'Avenida LL,,Paita,Piura',
        ];
    }

    /**
     * @param  array<string, mixed>  $data
     */
    private function answer(string $operation, array $data): mixed
    {
        return self::envelope($operation, $data);
    }

    /**
     * Wrap what 24HM puts in «return» in its SOAP answer.
     *
     * @param  array<string, mixed>  $data
     */
    private static function envelope(string $operation, array $data): mixed
    {
        return Http::response('<?xml version="1.0" encoding="UTF-8"?><S:Envelope xmlns:S="http://schemas.xmlsoap.org/soap/envelope/"><S:Body>'
            ."<ns2:{$operation}Response xmlns:ns2=\"http://x.me.org/\"><return>".htmlspecialchars((string) json_encode($data), ENT_XML1)."</return></ns2:{$operation}Response>"
            .'</S:Body></S:Envelope>');
    }

    private function closeCertification(): void
    {
        app(CloseCertification::class)->handle($this->certification, $this->user);
        $this->certification->refresh();
    }

    private function closeCheckpoint(): void
    {
        $checkpoint = Checkpoint::factory()->create(['certification_id' => $this->certification->id]);
        app(CloseCheckpoint::class)->handle($checkpoint, null, $this->user);
        $this->certification->refresh();
    }

    private function reassign(string $code, int $assetId): void
    {
        $replacement = GpsDevice::factory()->create(['code' => $code, 'monitoring_asset_id' => $assetId, 'branch_id' => $this->user->branch_id]);
        app(ReassignGpsDevice::class)->handle($this->kit->gpsDeviceAssignments()->latest('id')->firstOrFail(), $replacement, 'Dejó de reportar', $this->user);
    }

    /**
     * Create a certification of the kit, in progress, with its two inspections complete.
     */
    private function certification(Kit $kit): Certification
    {
        $certification = Certification::factory()->create(['kit_id' => $kit->id, 'container' => 'ABCU1234567']);

        foreach ([CertificationStep::factory(), CertificationStep::factory()->external()] as $position => $factory) {
            $step = $factory->create(['certification_id' => $certification->id, 'position' => $position + 1]);
            CertificationPhoto::factory()->create(['certification_step_id' => $step->id, 'uploaded_by' => $this->user->id]);
        }

        return $certification;
    }

    /**
     * Get the text of the PDF, with its spaces in one.
     */
    private function pdfText(): string
    {
        $trips = collect(app(ListGpsTrips::class)->handle($this->certification))
            ->filter(fn (GpsTrip $trip): bool => $trip->removal instanceof GpsDeviceMovement)
            ->map(fn (GpsTrip $trip): array => ['trip' => $trip, 'report' => $trip->report?->hasPoints() ? app(DescribeGpsTripReport::class)->handle($trip->report) : null]);

        $html = view('pdf.certifications.certification', [
            ...app(DescribeCertification::class)->handle($this->certification),
            'certification' => $this->certification,
            'photoData' => fn (): string => '',
            'trips' => $trips,
            'generatedBy' => 'Inspector Uno',
        ])->render();

        return trim((string) preg_replace('/\s+/', ' ', html_entity_decode(strip_tags(str_replace('<', ' <', $html)))));
    }

    /**
     * @param  list<string>  $needles
     */
    private function assertStringContainsStringsInOrder(string $haystack, array $needles): void
    {
        $offset = 0;

        foreach ($needles as $needle) {
            $position = mb_strpos($haystack, $needle, $offset);
            $this->assertNotFalse($position, "No está «{$needle}», después de lo anterior, en: ".mb_substr($haystack, $offset, 1500));
            $offset = $position + mb_strlen($needle);
        }
    }
}
