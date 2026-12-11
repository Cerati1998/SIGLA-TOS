<?php

namespace Tests\Feature;

use App\Actions\Certifications\AnnulCertification;
use App\Actions\Certifications\CloseCertification;
use App\Actions\Checkpoints\CloseCheckpoint;
use App\Actions\GpsDevices\ConfirmGpsDeviceReturn;
use App\Actions\GpsDevices\DescribeGpsDeviceHistory;
use App\Actions\GpsDevices\InstallGpsDevice;
use App\Actions\GpsDevices\ReassignGpsDevice;
use App\Actions\GpsDevices\RemoveGpsDeviceManually;
use App\Actions\GpsDevices\ReturnGpsDeviceFromMaintenance;
use App\Actions\GpsDevices\SendGpsDeviceToMaintenance;
use App\Actions\KitDispatches\DispatchKits;
use App\Enums\CertificationKitDecision;
use App\Enums\GpsDeviceMovementType;
use App\Enums\GpsDeviceOwnership;
use App\Enums\GpsDeviceStatus;
use App\Enums\KitStatus;
use App\Livewire\GpsDevices\StatusCounters;
use App\Livewire\GpsDevices\Tabs;
use App\Livewire\Tables\GpsDeviceMovementsTable;
use App\Livewire\Tables\GpsDevicesTable;
use App\Livewire\Tables\RemovedGpsDevicesTable;
use App\Models\Certification;
use App\Models\CertificationPhoto;
use App\Models\CertificationStep;
use App\Models\Checkpoint;
use App\Models\GpsDevice;
use App\Models\GpsDeviceAssignment;
use App\Models\GpsDeviceMaintenance;
use App\Models\GpsDeviceModel;
use App\Models\GpsDeviceMovement;
use App\Models\Kit;
use App\Models\KitDispatch;
use App\Models\Reinspection;
use App\Models\User;
use App\Models\Worker;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Livewire\Livewire;
use PHPUnit\Framework\Attributes\TestWith;
use Tests\TestCase;

class GpsDeviceHistoryTest extends TestCase
{
    use RefreshDatabase;

    private User $user;

    private User $inspector;

    private GpsDevice $lock;

    protected function setUp(): void
    {
        parent::setUp();

        $this->app->setLocale('es');
        $this->travelTo('2026-11-17 16:20:00');
        $this->user = User::factory()->withAllPermissions()->create(['name' => 'Bodega Uno']);
        $this->inspector = User::factory()->withAllPermissions()->create(['name' => 'Inspector Uno', 'branch_id' => $this->user->branch_id]);
        $this->actingAs($this->user);
        $this->lock = $this->lock('HBR141');
    }

    // Views

    public function test_the_three_views_are_reached_from_their_tabs(): void
    {
        foreach (['intranet.gps-devices.index', 'intranet.gps-devices.removed', 'intranet.gps-devices.movements'] as $route) {
            $this->get(route($route))->assertOk()->assertSeeInOrder(['Inventario', 'Retirados', 'Movimientos']);
        }

        Livewire::test(Tabs::class, ['current' => 'intranet.gps-devices.movements'])->assertSeeHtmlInOrder(['aria-current="page"', 'Movimientos']);
    }

    #[TestWith(['intranet.gps-devices.movements'])]
    #[TestWith(['intranet.gps-devices.show'])]
    public function test_guests_cannot_see_them(string $route): void
    {
        $this->app['auth']->logout();

        $this->get(route($route, $route === 'intranet.gps-devices.show' ? $this->lock->id : []))->assertRedirect(route('login'));
    }

    // Inventory

    public function test_the_counters_count_the_locks_of_each_status_and_count_again_when_one_changes(): void
    {
        GpsDevice::factory()->count(2)->create(['status' => GpsDeviceStatus::Installed]);
        GpsDevice::factory()->create(['deleted_at' => now()]);

        $counters = Livewire::test(StatusCounters::class)
            ->assertSeeInOrder(['Disponible', 'Reservado', 'Despachado', 'Instalado', 'Retirado', 'En mantenimiento', 'Desactivado']);
        $this->assertSame([1, 0, 0, 2, 0, 0, 1], array_column($counters->viewData('counters'), 'count'));

        Livewire::test(GpsDevicesTable::class)->call('deactivate', $this->lock->id)->assertDispatched('gps-device-status-changed');

        $counters->dispatch('gps-device-status-changed');
        $this->assertSame([0, 0, 0, 2, 0, 0, 2], array_column($counters->viewData('counters'), 'count'));
    }

    public function test_a_counter_filters_the_list_by_its_status_from_the_first_page_and_takes_the_filter_away(): void
    {
        GpsDevice::factory()->count(11)->create(['status' => GpsDeviceStatus::Installed]);
        GpsDevice::factory()->create(['code' => 'ZZZ-BAJA', 'deleted_at' => now()]);

        Livewire::test(GpsDevicesTable::class)
            ->call('gotoPage', 2)
            ->dispatch('filter-gps-devices-by-status', status: 'inactive')
            ->assertSet('filterComponents.status', 'inactive')
            ->assertDispatched('filter-was-set', filterKey: 'status', value: 'inactive')
            ->assertSee('ZZZ-BAJA')
            ->assertDontSee('HBR141')
            ->dispatch('filter-gps-devices-by-status', status: '')
            ->assertSet('filterComponents.status', '')
            ->assertSee('HBR141');
    }

    public function test_the_list_shows_where_each_lock_is(): void
    {
        $this->lock->update(['monitoring_asset_id' => 282464, 'ownership' => GpsDeviceOwnership::Own]);
        $this->dispatchLock($this->lock, 'KIT-000046');

        Livewire::test(GpsDevicesTable::class)->assertSeeInOrder(['HBR141', 'ID 282464', 'Propio', 'Despachado', 'KIT-000046', 'Sin contenedor']);

        $this->closedCertification($this->lock, 'ABCU1234567');
        Livewire::test(GpsDevicesTable::class)->assertSeeInOrder(['HBR141', 'Instalado', 'KIT-000046', 'ABCU1234567']);

        app(RemoveGpsDeviceManually::class)->handle($this->lock, 'Lo devolvió el transportista', $this->user);
        Livewire::test(GpsDevicesTable::class)->assertSeeInOrder(['HBR141', 'Retirado', 'KIT-000046', 'ABCU1234567']);

        app(ConfirmGpsDeviceReturn::class)->handle($this->lock, ['departed_on' => '2026-11-10', 'expected_return_on' => '2026-11-15', 'reason' => 'Batería', 'provider_id' => null], null, $this->user);
        Livewire::test(GpsDevicesTable::class)
            ->assertSeeInOrder(['HBR141', 'En mantenimiento', 'Atrasado', 'Vuelve 15/11/2026', 'Salió 10/11/2026'])
            ->assertDontSee('KIT-000046');
    }

    #[TestWith([GpsDeviceStatus::Available, ['Enviar a mantenimiento', 'Desactivar']])]
    #[TestWith([GpsDeviceStatus::Dispatched, ['Reasignar']])]
    #[TestWith([GpsDeviceStatus::Removed, ['Confirmar retorno']])]
    #[TestWith([GpsDeviceStatus::InMaintenance, ['Retorno de mantenimiento']])]
    public function test_the_menu_of_each_row_has_the_actions_of_its_status(GpsDeviceStatus $status, array $actions): void
    {
        $this->lock->update(['status' => $status]);
        $all = ['Enviar a mantenimiento', 'Desactivar', 'Reasignar', 'Confirmar retorno', 'Retorno de mantenimiento', 'Registrar retiro', 'Reactivar'];

        Livewire::test(GpsDevicesTable::class)
            ->assertSee(['Ver ficha', 'Editar', 'Conectividad', ...$actions])
            ->assertSeeHtml('href="'.route('intranet.gps-devices.show', $this->lock->id).'"')
            ->assertDontSee(array_map(fn (string $action): string => "</i> {$action}", array_values(array_diff($all, $actions))), false);
    }

    public function test_the_removed_locks_also_lead_to_their_record(): void
    {
        $this->lock->update(['status' => GpsDeviceStatus::Removed]);

        Livewire::test(RemovedGpsDevicesTable::class)->assertSeeHtml('href="'.route('intranet.gps-devices.show', $this->lock->id).'"');
    }

    // Movements

    public function test_the_movements_of_all_the_locks_are_listed_the_last_ones_first(): void
    {
        $this->dispatchLock($this->lock, 'KIT-000046');
        $number = KitDispatch::query()->sole()->number();
        $this->travelTo('2026-11-18 15:05:00');
        $this->closedCertification($this->lock, 'ABCU1234567');
        $this->travelTo('2026-11-19 14:15:00');
        app(SendGpsDeviceToMaintenance::class)->handle($this->lock('HBR150'), ['departed_on' => '2026-11-19', 'expected_return_on' => '2026-12-12', 'reason' => 'Batería', 'provider_id' => null], $this->user);

        Livewire::test(GpsDeviceMovementsTable::class)->assertSeeInOrder([
            '19/11/2026', '09:15', 'HBR150', 'Salida a mantenimiento', 'Vuelve 12/12/2026', 'Batería', 'Disponible', 'En mantenimiento', '—', 'Bodega Uno',
            '18/11/2026', '10:05', 'HBR141', 'Instalación', 'Asumida al cerrar', 'Despachado', 'Instalado', 'KIT-000046', 'ABCU1234567', 'Inspector Uno',
            '17/11/2026', '11:20', 'HBR141', "Despacho {$number}", 'Disponible', 'Despachado', 'KIT-000046', 'ABCU1234567', 'Bodega Uno',
        ]);
    }

    public function test_every_type_of_movement_is_listed_also_of_a_deactivated_lock(): void
    {
        foreach (GpsDeviceMovementType::cases() as $type) {
            GpsDeviceMovement::query()->create([
                'gps_device_id' => $this->lock->id, 'type' => $type, 'from_status' => GpsDeviceStatus::Available, 'to_status' => GpsDeviceStatus::Dispatched, 'user_id' => $this->user->id,
            ]);
        }

        $this->lock->delete();

        Livewire::test(GpsDeviceMovementsTable::class)
            ->set('perPage', 25)
            ->assertSee(['HBR141', ...array_values(GpsDeviceMovementType::options())]);
    }

    #[TestWith(['HBR141'])]
    #[TestWith(['KIT-000046'])]
    #[TestWith(['ABCU1234567'])]
    public function test_the_movements_are_searched_by_lock_kit_or_container(string $search): void
    {
        $this->dispatchLock($this->lock, 'KIT-000046');
        $this->closedCertification($this->lock, 'ABCU1234567');
        $this->dispatchLock($this->lock('HBR150'), 'KIT-000099');

        Livewire::test(GpsDeviceMovementsTable::class)
            ->set('search', $search)
            ->assertSee(['Despacho', 'Asumida al cerrar'])
            ->assertDontSee('KIT-000099');
    }

    public function test_the_movements_are_filtered_by_lock_type_user_and_day_in_lima(): void
    {
        $this->dispatchLock($this->lock, 'KIT-000046');
        // In Lima it is still November 18.
        $this->travelTo('2026-11-19 03:30:00');
        $this->closedCertification($this->lock, 'ABCU1234567');
        $this->travelTo('2026-11-19 15:00:00');
        $other = $this->lock('HBR150');
        $this->dispatchLock($other, 'KIT-000099');

        $table = Livewire::test(GpsDeviceMovementsTable::class);

        $table->set('filterComponents.gps_device', (string) $other->id)->assertSee('KIT-000099')->assertDontSee('KIT-000046');
        $table->set('filterComponents.gps_device', '')->set('filterComponents.type', 'installation')->assertSee('Asumida al cerrar')->assertDontSee('KIT-000099');
        $table->set('filterComponents.type', '')->set('filterComponents.user', (string) $this->inspector->id)->assertSee('Asumida al cerrar')->assertDontSee('KIT-000099');
        $table->set('filterComponents.user', '')->set('filterComponents.from', '2026-11-18')->assertSee(['Asumida al cerrar', 'KIT-000099'])->assertDontSee('17/11/2026');
        $table->set('filterComponents.until', '2026-11-18')->assertSee('Asumida al cerrar')->assertDontSee(['KIT-000099', '17/11/2026']);
        $table->set('filterComponents.from', '')->assertSee(['Asumida al cerrar', '17/11/2026'])->assertDontSee('KIT-000099');
    }

    public function test_the_list_of_movements_shows_the_last_30_days_at_first_and_all_of_them_without_that_filter(): void
    {
        $this->dispatchLock($this->lock, 'KIT-000046');
        // In Lima it is still December 17: 30 days with November 18, so November 17 is left out.
        $this->travelTo('2026-12-18 03:30:00');
        $this->dispatchLock($this->lock('HBR150'), 'KIT-000099');

        Livewire::test(GpsDeviceMovementsTable::class)
            ->assertSet('filterComponents.from', '2026-11-18')
            ->assertSee('KIT-000099')
            ->assertDontSee('KIT-000046')
            ->set('filterComponents.from', '')
            ->assertSee(['KIT-000099', 'KIT-000046']);

        $this->travelTo('2026-12-17 03:30:00');
        Livewire::test(GpsDeviceMovementsTable::class)->assertSee('KIT-000046');
    }

    public function test_the_period_chosen_in_the_url_is_kept_also_when_it_is_every_movement(): void
    {
        $this->dispatchLock($this->lock, 'KIT-000046');
        $this->travelTo('2027-03-01 15:00:00');

        Livewire::withQueryParams(['table-filters' => ['from' => '2026-11-01']])->test(GpsDeviceMovementsTable::class)->assertSet('filterComponents.from', '2026-11-01')->assertSee('KIT-000046');
        Livewire::withQueryParams(['table-filters' => ['from' => '']])->test(GpsDeviceMovementsTable::class)->assertSee('KIT-000046');
    }

    public function test_the_list_of_movements_says_whether_there_are_none_or_none_was_found(): void
    {
        Livewire::test(GpsDeviceMovementsTable::class)->assertSee('Aún no hay movimientos.');

        $this->dispatchLock($this->lock, 'KIT-000046');

        $this->travel(2)->months();
        Livewire::test(GpsDeviceMovementsTable::class)->assertSee('No se encontraron movimientos.');
        $this->travelBack();

        Livewire::test(GpsDeviceMovementsTable::class)->set('search', 'NADA')->assertSee('No se encontraron movimientos.');
    }

    // Record

    public function test_the_record_shows_the_data_of_the_lock_only_to_read(): void
    {
        $this->lock->update(['monitoring_asset_id' => 282464, 'last_reported_at' => now()->subMinutes(12), 'ownership' => GpsDeviceOwnership::Own]);
        $this->dispatchLock($this->lock, 'KIT-000047');
        $certification = $this->closedCertification($this->lock, 'ABCU1234567');

        $this->get(route('intranet.gps-devices.show', $this->lock))
            ->assertOk()
            ->assertSeeInOrder(['Candado HBR141', 'Estado', 'Instalado', 'Dónde está', 'KIT-000047', 'ABCU1234567', 'Hunter Block', 'Propio', '282464', 'Conectado · hace 12 minutos', 'Recorrido'])
            ->assertSee(route('intranet.certifications.show', $certification))
            ->assertDontSee(['Reasignar', 'Registrar retiro', 'Editar']);
    }

    public function test_the_record_of_a_lock_without_movements_says_so_also_when_it_is_deactivated(): void
    {
        $this->lock->delete();

        $this->get(route('intranet.gps-devices.show', $this->lock->id))->assertOk()->assertSee(['Desactivado', 'Aún no hay movimientos']);
        $this->get('/intranet/gps-devices/999999')->assertNotFound();
    }

    public function test_a_trip_has_its_milestones_in_order_with_who_when_and_links(): void
    {
        $this->dispatchLock($this->lock, 'KIT-000047');
        $dispatch = KitDispatch::query()->sole();
        $this->travelTo('2026-11-17 17:00:00');
        $certification = $this->certification($this->lock, 'ABCU1234567');
        $this->travelTo('2026-11-17 18:00:00');
        app(InstallGpsDevice::class)->confirm($certification, $this->inspector);
        $this->travelTo('2026-11-17 19:00:00');
        app(CloseCertification::class)->handle($certification, $this->inspector);
        $this->travelTo('2026-11-18 14:10:00');
        $checkpoint = Checkpoint::factory()->create(['certification_id' => $certification->id, 'started_by' => $this->inspector->id]);
        $this->travelTo('2026-11-18 14:40:00');
        $reinspection = Reinspection::factory()->create(['certification_id' => $certification->id, 'checkpoint_id' => $checkpoint->id, 'reason' => 'Sello cable roto', 'started_by' => $this->inspector->id]);
        $this->travelTo('2026-11-18 16:20:00');
        $reinspection->forceFill(['closed_at' => now(), 'closed_by' => $this->inspector->id])->save();
        $this->travelTo('2026-11-18 17:00:00');
        app(CloseCheckpoint::class)->handle($checkpoint, null, $this->inspector);
        $this->travelTo('2026-11-19 14:00:00');
        app(ConfirmGpsDeviceReturn::class)->handle($this->lock, null, 'Llegó bien', $this->user);

        $this->get(route('intranet.gps-devices.show', $this->lock))
            ->assertSeeInOrder([
                'Viaje 1 · KIT-000047', '17/11/2026 a 19/11/2026',
                "Despacho {$dispatch->number()}", "17/11/2026 11:20 · Bodega Uno · a {$dispatch->receiver->full_name}",
                route('intranet.certifications.show', $certification), 'Certificación ABCU1234567', 'Iniciada el 17/11/2026 12:00 · Inspector Uno · cerrada el 17/11/2026 14:00 por Inspector Uno',
                'Instalación', 'Confirmada', '17/11/2026 13:00 · Inspector Uno',
                route('intranet.checkpoints.show', $checkpoint), 'Checkpoint', 'Iniciado el 18/11/2026 09:10 · Inspector Uno · cerrado el 18/11/2026 12:00 por Inspector Uno',
                'Reinspección', '18/11/2026 09:40 · Inspector Uno · Motivo: Sello cable roto · cerrada el 18/11/2026 11:20 por Inspector Uno',
                'Retiro en el checkpoint', 'Asumido', '18/11/2026 12:00 · Inspector Uno, al cerrar el checkpoint',
                'Retorno', '19/11/2026 09:00 · Bodega Uno · Observación: Llegó bien',
            ]);
    }

    public function test_the_last_trip_goes_first_with_the_maintenances_between_trips(): void
    {
        $this->dispatchLock($this->lock, 'KIT-000030');
        $this->closedCertification($this->lock, 'ABCU7654321');
        $this->travelTo('2026-11-18 15:00:00');
        app(RemoveGpsDeviceManually::class)->handle($this->lock, 'Lo devolvió el transportista', $this->user);
        $this->travelTo('2026-11-19 14:00:00');
        app(ConfirmGpsDeviceReturn::class)->handle($this->lock, ['departed_on' => '2026-11-19', 'expected_return_on' => '2026-11-25', 'reason' => 'No reportaba', 'provider_id' => null], null, $this->user);
        $this->travelTo('2026-11-24 14:00:00');
        app(ReturnGpsDeviceFromMaintenance::class)->handle($this->lock, '2026-11-24', 'Cambio de batería', $this->user);
        $this->travelTo('2026-11-28 13:05:00');
        $this->dispatchLock($this->lock->refresh(), 'KIT-000047');

        $this->get(route('intranet.gps-devices.show', $this->lock))
            ->assertSeeInOrder([
                'Viaje 2 · KIT-000047', 'En curso desde el 28/11/2026',
                'Mantenimiento', '19/11/2026 a 24/11/2026 · 5 días',
                'Salida a mantenimiento', '19/11/2026 · prevista 25/11/2026 · Bodega Uno · Motivo: No reportaba',
                'Retorno de mantenimiento', '24/11/2026 · Bodega Uno · Observación: Cambio de batería',
                'Viaje 1 · KIT-000030', '17/11/2026 a 19/11/2026',
                'Retiro manual', 'Motivo: Lo devolvió el transportista',
                'Retorno', 'A mantenimiento',
            ]);
    }

    public function test_a_maintenance_in_progress_is_marked_when_it_is_overdue(): void
    {
        GpsDeviceMaintenance::factory()->create(['gps_device_id' => $this->lock->id, 'departed_on' => '2026-11-10', 'expected_return_on' => '2026-11-15']);
        $this->lock->update(['status' => GpsDeviceStatus::InMaintenance]);

        $this->get(route('intranet.gps-devices.show', $this->lock))->assertSeeInOrder(['Recorrido', 'Mantenimiento', 'En curso desde el 10/11/2026', 'Atrasado']);
    }

    public function test_in_a_reassignment_each_lock_shows_the_other_one_and_the_milestones_of_the_unit_that_are_its_own(): void
    {
        $incoming = $this->lock('HBR142');
        $this->dispatchLock($this->lock, 'KIT-000047');
        $this->travelTo('2026-11-17 18:00:00');
        $certification = $this->closedCertification($this->lock, 'ABCU1234567');
        $this->travelTo('2026-11-17 20:30:00');
        app(ReassignGpsDevice::class)->handle(GpsDeviceAssignment::query()->sole(), $incoming, 'No reportaba', $this->user);
        $this->travelTo('2026-11-18 14:10:00');
        Checkpoint::factory()->create(['certification_id' => $certification->id, 'started_by' => $this->inspector->id]);

        $this->get(route('intranet.gps-devices.show', $this->lock))
            ->assertSeeInOrder(['Viaje 1 · KIT-000047', 'En curso desde el 17/11/2026', 'Certificación ABCU1234567', 'Reasignación · sale', 'Bodega Uno · entró HBR142 · Motivo: No reportaba'])
            ->assertDontSee('Iniciado el 18/11/2026');
        $this->get(route('intranet.gps-devices.show', $incoming))
            ->assertSeeInOrder(['Viaje 1 · KIT-000047', 'Certificación ABCU1234567', 'Reasignación · entra', 'Instalación asumida', 'Bodega Uno, al reasignar · salió HBR141 · Motivo: No reportaba', 'Checkpoint', 'Iniciado el 18/11/2026 09:10']);
    }

    public function test_an_annulment_is_a_milestone_and_the_kit_can_be_certified_again_in_the_same_trip(): void
    {
        $this->dispatchLock($this->lock, 'KIT-000047');
        $this->travelTo('2026-11-17 18:00:00');
        $annulled = $this->certification($this->lock, 'ABCU1111111');
        app(InstallGpsDevice::class)->confirm($annulled, $this->inspector);
        $this->travelTo('2026-11-17 19:00:00');
        app(AnnulCertification::class)->handle($annulled, 'Se canceló el servicio', CertificationKitDecision::Reuse, $this->user);
        $this->travelTo('2026-11-17 20:00:00');
        $this->certification($this->lock, 'ABCU2222222');

        $this->get(route('intranet.gps-devices.show', $this->lock))->assertSeeInOrder([
            'Viaje 1', 'Certificación ABCU1111111', 'Anulada', 'anulada el 17/11/2026 14:00 por Bodega Uno',
            'Anulación · el kit se reutiliza', 'Motivo: Se canceló el servicio', 'Certificación ABCU2222222',
        ]);
    }

    public function test_the_history_does_not_query_more_for_each_trip(): void
    {
        $this->trip('KIT-000001');
        $one = $this->queriesOfHistory();

        foreach (range(2, 4) as $number) {
            $this->trip("KIT-00000{$number}");
        }

        $this->assertSame($one, $this->queriesOfHistory());
    }

    private function queriesOfHistory(): int
    {
        $gpsDevice = $this->lock->fresh() ?? $this->lock;
        $queries = 0;
        $isCounting = true;
        \DB::listen(function () use (&$queries, &$isCounting): void {
            $queries += $isCounting ? 1 : 0;
        });
        app(DescribeGpsDeviceHistory::class)->handle($gpsDevice);
        $isCounting = false;

        return $queries;
    }

    /**
     * Make a whole trip of the lock, until it is back in the warehouse.
     */
    private function trip(string $pouchCode): void
    {
        $this->dispatchLock($this->lock->refresh(), $pouchCode);
        $certification = $this->closedCertification($this->lock, 'ABCU'.substr($pouchCode, -6).'0');
        app(CloseCheckpoint::class)->handle(Checkpoint::factory()->create(['certification_id' => $certification->id, 'started_by' => $this->inspector->id]), null, $this->inspector);
        app(ConfirmGpsDeviceReturn::class)->handle($this->lock, null, null, $this->user);
    }

    private function lock(string $code): GpsDevice
    {
        return GpsDevice::factory()->create([
            'code' => $code,
            'gps_device_model_id' => GpsDeviceModel::factory()->create(['name' => 'Hunter Block'])->id,
            'branch_id' => $this->user->branch_id,
        ]);
    }

    private function dispatchLock(GpsDevice $lock, string $pouchCode): void
    {
        $kit = Kit::factory()->create(['status' => KitStatus::Built, 'pouch_code' => $pouchCode]);
        app(DispatchKits::class)->handle(Worker::factory()->create(), [$kit->id], [$kit->id => $lock->id], $this->user);
        $lock->refresh();
    }

    /**
     * Create the certification of the kit of the lock, with its two inspections complete.
     */
    private function certification(GpsDevice $lock, string $container): Certification
    {
        $certification = Certification::factory()->create([
            'kit_id' => $lock->activeAssignment()->value('kit_id'),
            'container' => $container,
            'certified_by' => $this->inspector->id,
            'started_at' => now(),
        ]);

        foreach ([CertificationStep::factory(), CertificationStep::factory()->external()] as $position => $factory) {
            $step = $factory->create(['certification_id' => $certification->id, 'position' => $position + 1]);
            CertificationPhoto::factory()->create(['certification_step_id' => $step->id, 'uploaded_by' => $this->inspector->id]);
        }

        return $certification;
    }

    private function closedCertification(GpsDevice $lock, string $container): Certification
    {
        $certification = $this->certification($lock, $container);
        app(CloseCertification::class)->handle($certification, $this->inspector);
        $lock->refresh();

        return $certification;
    }
}
