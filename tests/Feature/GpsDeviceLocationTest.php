<?php

namespace Tests\Feature;

use App\Actions\KitDispatches\DispatchKits;
use App\Enums\GpsDeviceStatus;
use App\Enums\KitStatus;
use App\Livewire\Certifications\Details;
use App\Livewire\Certifications\GpsDeviceLocationModal;
use App\Livewire\Certifications\GpsTripReports;
use App\Models\Certification;
use App\Models\GpsDevice;
use App\Models\GpsDeviceAssignment;
use App\Models\Kit;
use App\Models\User;
use App\Models\Worker;
use App\Services\Monitoring\MonitoringPlatform;
use App\Services\Monitoring\MonitoringPlatformException;
use App\Services\Monitoring\MonitoringReport;
use Carbon\CarbonInterface;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Carbon;
use Livewire\Livewire;
use Tests\TestCase;

class GpsDeviceLocationTest extends TestCase
{
    use RefreshDatabase;

    private GpsDevice $lock;

    private Certification $certification;

    private GpsDeviceAssignment $assignment;

    /**
     * How many times the monitoring platform was asked.
     */
    private int $queries = 0;

    protected function setUp(): void
    {
        parent::setUp();

        $this->app->setLocale('es');
        $this->travelTo('2026-12-04 15:20:00');
        $user = User::factory()->withAllPermissions()->create();
        $this->actingAs($user);

        $this->lock = GpsDevice::factory()->create([
            'code' => 'HBR187',
            'monitoring_asset_id' => 282463,
            'branch_id' => $user->branch_id,
            'last_reported_at' => now()->subMinutes(10),
            'last_latitude' => '-5.0874634',
            'last_longitude' => '-81.0859909',
            'last_address' => 'Avenida LL, Paita, Piura',
        ]);
        $kit = Kit::factory()->create(['status' => KitStatus::Built]);
        app(DispatchKits::class)->handle(Worker::factory()->create(), [$kit->id], [$kit->id => $this->lock->id], $user);
        $this->certification = Certification::factory()->create(['kit_id' => $kit->id, 'container' => 'ABCU1234567']);
        $this->assignment = GpsDeviceAssignment::query()->sole();
    }

    public function test_a_lock_dispatched_or_installed_in_the_assignment_has_the_map_button(): void
    {
        $this->get(route('intranet.certifications.show', $this->certification))->assertOk()->assertSeeLivewire(GpsDeviceLocationModal::class);
        Livewire::test(GpsTripReports::class, ['certification' => $this->certification])->assertSee('Ver en mapa');

        Livewire::test(Details::class, ['certification' => $this->certification])->call('confirmGpsDeviceInstalled');

        $this->assertSame(GpsDeviceStatus::Installed, $this->lock->refresh()->status);
        Livewire::test(GpsTripReports::class, ['certification' => $this->certification->refresh()])->assertSee('Ver en mapa');
    }

    public function test_a_lock_that_is_no_longer_in_use_is_not_seen_on_the_map(): void
    {
        $this->fakePlatform();
        $this->lock->update(['status' => GpsDeviceStatus::Removed]);

        Livewire::test(GpsTripReports::class, ['certification' => $this->certification])->assertDontSee('Ver en mapa');
        Livewire::test(GpsDeviceLocationModal::class)
            ->dispatch('show-gps-device-location', gpsDeviceAssignmentId: $this->assignment->id)
            ->assertSet('openModal', false)
            ->assertDispatched('toast', icon: 'warning', text: 'El candado ya no está en uso en esta asignación.');

        $this->assertSame(0, $this->queries);
    }

    public function test_opening_shows_the_saved_position_and_asks_24hm_right_after(): void
    {
        $this->fakePlatform();

        Livewire::test(GpsDeviceLocationModal::class)
            ->dispatch('show-gps-device-location', gpsDeviceAssignmentId: $this->assignment->id)
            ->assertSet('openModal', true)
            ->assertSet('point', [
                'lat' => -5.0874634,
                'lng' => -81.0859909,
                'title' => 'HBR187',
                'lines' => ['Avenida LL, Paita, Piura', '04/12/2026 10:10'],
                'muted' => false,
            ])
            ->assertJs('$wire.locate()')
            ->assertSee(['Ubicación de HBR187', 'Conectado', 'En vivo', 'Avenida LL, Paita, Piura', 'ABCU1234567']);

        $this->assertSame(0, $this->queries);
    }

    public function test_each_query_saves_the_new_report_and_moves_the_point(): void
    {
        $this->fakePlatform(new MonitoringReport(282463, 'HBR187', null, null, Carbon::now()->subMinute(), -5.2, -80.6, 'Carretera Panamericana Norte, Piura', 'A', 'C', 4.4));

        Livewire::test(GpsDeviceLocationModal::class)
            ->dispatch('show-gps-device-location', gpsDeviceAssignmentId: $this->assignment->id)
            ->call('locate')
            ->assertSet('failure', null)
            ->assertSet('point.lat', -5.2)
            ->assertSet('point.lng', -80.6)
            ->assertSee('Carretera Panamericana Norte, Piura');

        $this->assertSame(1, $this->queries);
        $this->assertSame('Carretera Panamericana Norte, Piura', $this->lock->refresh()->last_address);
    }

    public function test_when_24hm_fails_the_last_position_stays_with_the_reason(): void
    {
        $this->fakePlatform(new MonitoringPlatformException('24HM no respondió. Inténtalo en unos minutos.'));

        Livewire::test(GpsDeviceLocationModal::class)
            ->dispatch('show-gps-device-location', gpsDeviceAssignmentId: $this->assignment->id)
            ->call('locate')
            ->assertSet('failure', '24HM no respondió. Inténtalo en unos minutos.')
            ->assertSet('point.lat', -5.0874634)
            ->assertSee('No se pudo actualizar: 24HM no respondió.')
            ->assertDontSee('En vivo');
    }

    public function test_a_lock_without_signal_opens_with_its_last_position_and_a_notice(): void
    {
        $this->fakePlatform(new MonitoringPlatformException('24HM no respondió. Inténtalo en unos minutos.'));
        $this->lock->update(['last_reported_at' => now()->subDays(2)]);

        Livewire::test(GpsDeviceLocationModal::class)
            ->dispatch('show-gps-device-location', gpsDeviceAssignmentId: $this->assignment->id)
            ->assertSet('point.muted', true)
            ->assertSee(['Sin señal', 'No reporta a 24HM desde hace más de 24 horas.']);
    }

    public function test_without_an_id_of_24hm_or_a_position_it_says_so_instead_of_the_map(): void
    {
        $this->fakePlatform();
        $this->lock->update(['monitoring_asset_id' => null]);

        Livewire::test(GpsDeviceLocationModal::class)
            ->dispatch('show-gps-device-location', gpsDeviceAssignmentId: $this->assignment->id)
            ->call('locate')
            ->assertSee('Este candado no tiene ID de 24HM.');

        $this->assertSame(0, $this->queries);

        $this->lock->update(['monitoring_asset_id' => 282463, 'last_latitude' => null, 'last_longitude' => null]);

        Livewire::test(GpsDeviceLocationModal::class)
            ->dispatch('show-gps-device-location', gpsDeviceAssignmentId: $this->assignment->id)
            ->assertSet('point', null)
            ->assertSee('24HM todavía no da una posición de este candado.');
    }

    public function test_once_the_window_is_closed_24hm_is_not_asked_again(): void
    {
        $this->fakePlatform();

        Livewire::test(GpsDeviceLocationModal::class)
            ->dispatch('show-gps-device-location', gpsDeviceAssignmentId: $this->assignment->id)
            ->set('openModal', false)
            ->call('locate');

        $this->assertSame(0, $this->queries);
    }

    /**
     * Answer every query of the monitoring platform with the given report, or fail with the given exception.
     */
    private function fakePlatform(MonitoringReport|MonitoringPlatformException|null $answer = null): void
    {
        $answer ??= new MonitoringReport(282463, 'HBR187', null, null, Carbon::now(), -5.0874634, -81.0859909, 'Avenida LL, Paita, Piura', 'A', 'C', 4.5);
        $queries = &$this->queries;

        $this->app->instance(MonitoringPlatform::class, new class($answer, $queries) implements MonitoringPlatform
        {
            public function __construct(private MonitoringReport|MonitoringPlatformException $answer, private int &$queries) {}

            public function asset(int $assetId): MonitoringReport
            {
                $this->queries++;

                if ($this->answer instanceof MonitoringPlatformException) {
                    throw $this->answer;
                }

                return $this->answer;
            }

            public function positions(string $code, CarbonInterface $from, CarbonInterface $until): array
            {
                return [];
            }

            public function events(string $code, CarbonInterface $from, CarbonInterface $until): array
            {
                return [];
            }
        });
    }
}
