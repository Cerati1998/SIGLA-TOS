<?php

namespace Tests\Feature;

use App\Actions\Certifications\AnnulCertification;
use App\Actions\Certifications\CloseCertification;
use App\Actions\Checkpoints\CloseCheckpoint;
use App\Actions\GpsDevices\RemoveGpsDevice;
use App\Actions\KitDispatches\DispatchKits;
use App\Enums\CertificationKitDecision;
use App\Enums\GpsDeviceMovementOrigin;
use App\Enums\GpsDeviceMovementType;
use App\Enums\GpsDeviceStatus;
use App\Enums\KitStatus;
use App\Livewire\Certifications\Details;
use App\Livewire\Checkpoints\GpsDeviceRemoval;
use App\Livewire\Checkpoints\StepForm;
use App\Livewire\GpsDevices\RemovalModal;
use App\Livewire\GpsDevices\ReturnModal;
use App\Livewire\GpsDevices\Tabs;
use App\Livewire\Tables\GpsDevicesTable;
use App\Livewire\Tables\RemovedGpsDevicesTable;
use App\Models\Branch;
use App\Models\Certification;
use App\Models\CertificationPhoto;
use App\Models\CertificationReopening;
use App\Models\CertificationStep;
use App\Models\Checkpoint;
use App\Models\GpsDevice;
use App\Models\GpsDeviceAssignment;
use App\Models\GpsDeviceMaintenance;
use App\Models\GpsDeviceModel;
use App\Models\GpsDeviceMovement;
use App\Models\Kit;
use App\Models\Provider;
use App\Models\Reinspection;
use App\Models\User;
use App\Models\Worker;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Livewire\Features\SupportTesting\Testable;
use Livewire\Livewire;
use PHPUnit\Framework\Attributes\TestWith;
use RuntimeException;
use Tests\TestCase;

class GpsDeviceReturnTest extends TestCase
{
    use RefreshDatabase;

    private User $inspector;

    private User $storekeeper;

    protected function setUp(): void
    {
        parent::setUp();

        $this->app->setLocale('es');
        $this->travelTo('2026-11-28 20:20:00');
        $this->inspector = User::factory()->withAllPermissions()->create(['name' => 'Inspector Uno']);
        $this->storekeeper = User::factory()->withAllPermissions()->create(['name' => 'Bodega Uno', 'branch_id' => Branch::factory()->create(['name' => 'Sucursal Norte'])->id]);
        $this->actingAs($this->storekeeper);
    }

    public function test_the_views_are_reached_from_their_tabs_with_how_many_locks_wait(): void
    {
        $this->removedLock('HBR139', 'ABCU7654321');

        foreach (['intranet.gps-devices.index', 'intranet.gps-devices.removed'] as $route) {
            $this->get(route($route))->assertOk()->assertSeeInOrder(['Inventario', 'Retirados', '1']);
        }

        $this->app['auth']->logout();
        $this->get(route('intranet.gps-devices.removed'))->assertRedirect(route('login'));
    }

    public function test_the_count_of_the_tab_changes_with_the_tables(): void
    {
        $lock = $this->removedLock('HBR139', 'ABCU7654321');
        $tabs = Livewire::test(Tabs::class, ['current' => 'intranet.gps-devices.removed'])->assertViewHas('removedCount', 1);

        $lock->update(['status' => GpsDeviceStatus::Available]);

        $tabs->dispatch('refreshDatatable')->assertViewHas('removedCount', 0);
    }

    public function test_the_removed_locks_are_listed_the_oldest_first_with_their_unit_and_the_origin_of_their_removal(): void
    {
        $this->removedLock('HBR139', 'ABCU7654321');
        $this->travelTo('2026-11-30 15:02:00');
        $this->closedCheckpointLock('HBR135', 'ABCU1112223');
        $this->travelTo('2026-12-01 14:15:00');
        $this->manuallyRemovedLock('HBR101', 'ABCU3334445');
        $this->annulledLock('HBR150', 'ABCU9998887');
        GpsDevice::factory()->create(['code' => 'HBR142']);
        $this->travelTo('2026-12-02 20:20:00');

        Livewire::test(RemovedGpsDevicesTable::class)
            ->assertSeeInOrder([
                'HBR139', 'Hunter Block', 'KIT-HBR139', 'ABCU7654321', 'Checkpoint · confirmado', '28/11/2026 15:20', 'hace 4 días · Inspector Uno',
                'HBR135', 'KIT-HBR135', 'ABCU1112223', 'Checkpoint · asumido', '30/11/2026 10:02', 'hace 2 días · Inspector Uno, al cerrar el checkpoint',
                'HBR101', 'KIT-HBR101', 'ABCU3334445', 'Manual', '01/12/2026 09:15', 'hace 1 día · Bodega Uno', 'Lo devolvió el transportista',
                'HBR150', 'KIT-HBR150', 'ABCU9998887', 'Anulación', 'Se canceló el servicio',
            ])
            ->assertDontSee('HBR142');
    }

    #[TestWith(['HBR135'])]
    #[TestWith(['KIT-HBR135'])]
    #[TestWith(['ABCU1112223'])]
    public function test_the_list_is_searched_by_the_lock_its_kit_or_its_container(string $search): void
    {
        $this->removedLock('HBR139', 'ABCU7654321');
        $this->closedCheckpointLock('HBR135', 'ABCU1112223');

        Livewire::test(RemovedGpsDevicesTable::class)
            ->set('search', $search)
            ->assertSee('ABCU1112223')
            ->assertDontSee('ABCU7654321');
    }

    public function test_a_lock_is_not_found_by_the_unit_of_an_earlier_trip(): void
    {
        $lock = $this->removedLock('HBR139', 'ABCU7654321');
        $this->window($lock)->call('save')->assertHasNoErrors();
        $this->removedLock('HBR139', 'ABCU1112223', $lock->refresh());

        Livewire::test(RemovedGpsDevicesTable::class)
            ->assertSee(['HBR139', 'ABCU1112223'])
            ->set('search', 'ABCU7654321')
            ->assertDontSee('HBR139');
    }

    public function test_the_list_is_filtered_by_branch_and_by_the_origin_of_the_removal(): void
    {
        $this->removedLock('HBR139', 'ABCU7654321');
        $assumed = $this->closedCheckpointLock('HBR135', 'ABCU1112223');
        $this->manuallyRemovedLock('HBR101', 'ABCU3334445');
        $this->annulledLock('HBR150', 'ABCU9998887');

        $table = Livewire::test(RemovedGpsDevicesTable::class);

        foreach (['checkpoint_confirmed' => 'HBR139', 'checkpoint_assumed' => 'HBR135', 'manual' => 'HBR101', 'annulment' => 'HBR150'] as $origin => $code) {
            $table->set('filterComponents.origin', $origin)
                ->assertSee($code)
                ->assertDontSee(array_values(array_diff(['HBR139', 'HBR135', 'HBR101', 'HBR150'], [$code])));
        }

        $table->set('filterComponents.origin', '')
            ->set('filterComponents.branch', (string) $assumed->branch_id)
            ->assertSee('HBR135')
            ->assertDontSee(['HBR139', 'HBR101', 'HBR150']);
    }

    public function test_the_list_without_removed_locks_says_so(): void
    {
        Livewire::test(RemovedGpsDevicesTable::class)->assertSee('No hay candados por confirmar.');
    }

    public function test_a_lock_comes_back_available_in_the_branch_of_who_confirms_it_and_leaves_its_movement(): void
    {
        $lock = $this->removedLock('HBR139', 'ABCU7654321');
        $assignment = GpsDeviceAssignment::query()->sole();

        $this->window($lock)
            ->assertSee(['HBR139', 'Retirado el 28/11/2026 15:20 por Inspector Uno, en el checkpoint de ABCU7654321.', 'Quedará en tu sucursal:', 'Sucursal Norte'])
            ->assertSet('form.status', 'available')
            ->set('form.notes', ' Llegó con el arco rayado ')
            ->call('save')
            ->assertHasNoErrors()
            ->assertSet('form.openModal', false)
            ->assertDispatched('toast', icon: 'success', text: 'HBR139 está de vuelta en bodega y Disponible.')
            ->assertDispatched('refreshDatatable');

        $movement = $this->lastMovement($lock);

        $this->assertSame([GpsDeviceStatus::Available, $this->storekeeper->branch_id], [$lock->refresh()->status, $lock->branch_id]);
        $this->assertSame(
            [GpsDeviceMovementType::WarehouseReturn, GpsDeviceStatus::Removed, GpsDeviceStatus::Available, $assignment->id, null, 'Llegó con el arco rayado', $this->storekeeper->id],
            [$movement->type, $movement->from_status, $movement->to_status, $movement->gps_device_assignment_id, $movement->gps_device_maintenance_id, $movement->reason, $movement->user_id],
        );
        $this->assertSame(0, GpsDeviceMaintenance::query()->count());

        Livewire::test(RemovedGpsDevicesTable::class)->assertDontSee('HBR139');
    }

    public function test_a_lock_that_comes_back_to_maintenance_asks_for_its_departure_and_leaves_a_single_movement(): void
    {
        $lock = $this->removedLock('HBR139', 'ABCU7654321');
        $provider = Provider::factory()->create();

        $this->window($lock)
            ->set('form.status', 'in_maintenance')
            ->assertSet('form.departedOn', '2026-11-28')
            ->call('save')
            ->assertHasErrors('form.reason')
            ->assertSee('Escribe el motivo.')
            ->set('form.expectedReturnOn', '2026-12-12')
            ->set('form.reason', ' La cerradura no responde. ')
            ->set('form.providerId', $provider->id)
            ->set('form.notes', 'Vino sin precinto')
            ->call('save')
            ->assertHasNoErrors()
            ->assertDispatched('toast', icon: 'success', text: 'HBR139 está de vuelta en bodega y En mantenimiento.');

        $maintenance = GpsDeviceMaintenance::query()->sole();
        $movement = $this->lastMovement($lock);

        $this->assertSame(
            ['2026-11-28', '2026-12-12', 'La cerradura no responde.', $provider->id, $this->storekeeper->id],
            [$maintenance->departed_on->toDateString(), $maintenance->expected_return_on?->toDateString(), $maintenance->reason, $maintenance->provider_id, $maintenance->departed_by],
        );
        $this->assertSame([GpsDeviceStatus::InMaintenance, $this->storekeeper->branch_id], [$lock->refresh()->status, $lock->branch_id]);
        $this->assertSame(
            [GpsDeviceMovementType::WarehouseReturn, GpsDeviceStatus::Removed, GpsDeviceStatus::InMaintenance, $maintenance->id, 'Vino sin precinto'],
            [$movement->type, $movement->from_status, $movement->to_status, $movement->gps_device_maintenance_id, $movement->reason],
        );
        $this->assertSame(0, GpsDeviceMovement::query()->where('type', GpsDeviceMovementType::MaintenanceDeparture)->count());
    }

    #[TestWith(['form.status', 'dispatched', 'Elige cómo queda el candado.'])]
    #[TestWith(['form.departedOn', '2026-11-29', 'La fecha de salida no puede ser futura.'])]
    #[TestWith(['form.expectedReturnOn', '2026-11-27', 'El retorno previsto no puede ser anterior a la salida.'])]
    #[TestWith(['form.providerId', 999, 'Elige un proveedor activo.'])]
    public function test_the_return_is_validated(string $field, string|int $value, string $message): void
    {
        $lock = $this->removedLock('HBR139', 'ABCU7654321');

        $this->window($lock)
            ->set('form.status', 'in_maintenance')
            ->set('form.reason', 'Cambio de batería')
            ->set($field, $value)
            ->call('save')
            ->assertHasErrors($field)
            ->assertSee($message);

        $this->assertSame([0, GpsDeviceStatus::Removed], [GpsDeviceMaintenance::query()->count(), $lock->refresh()->status]);
    }

    public function test_a_return_confirmed_by_someone_else_is_not_confirmed_again(): void
    {
        $lock = $this->removedLock('HBR139', 'ABCU7654321');
        $window = $this->window($lock);

        $this->window($lock)->call('save')->assertHasNoErrors();

        $window->call('save')
            ->assertHasErrors('form.gpsDeviceId')
            ->assertSee('HBR139 ya no está Retirado: otro usuario confirmó su retorno.');

        $this->assertSame(1, GpsDeviceMovement::query()->where('type', GpsDeviceMovementType::WarehouseReturn)->count());

        Livewire::test(ReturnModal::class)
            ->dispatch('confirm-gps-device-return', gpsDeviceId: $lock->id)
            ->assertSet('form.openModal', false)
            ->assertDispatched('toast', icon: 'warning');
    }

    public function test_a_return_that_fails_leaves_everything_as_it_was(): void
    {
        $lock = $this->removedLock('HBR139', 'ABCU7654321');
        $branchId = $lock->branch_id;
        $window = $this->window($lock)->set('form.status', 'in_maintenance')->set('form.reason', 'Cambio de batería');

        GpsDeviceMovement::creating(fn () => throw new RuntimeException('Sin conexión'));

        try {
            $window->call('save');
            $this->fail('El retorno debía fallar.');
        } catch (RuntimeException) {
            GpsDeviceMovement::flushEventListeners();
        }

        $this->assertSame([GpsDeviceStatus::Removed, $branchId, 0], [$lock->refresh()->status, $lock->branch_id, GpsDeviceMaintenance::query()->count()]);
    }

    public function test_the_certification_keeps_showing_its_lock_as_removed_after_its_return(): void
    {
        $lock = $this->removedLock('HBR139', 'ABCU7654321');
        $this->window($lock)->call('save')->assertHasNoErrors();

        Livewire::test(Details::class, ['certification' => Certification::query()->sole()])
            ->assertSeeInOrder(['Candado GPS', 'HBR139', 'Retirado el 28/11/2026 15:20 por Inspector Uno', 'Retirado']);
        Livewire::test(GpsDeviceRemoval::class, ['checkpoint' => Checkpoint::query()->sole(), 'readOnly' => true])
            ->assertSee('Retirado el 28/11/2026 15:20 por Inspector Uno');
    }

    public function test_an_installed_lock_with_its_certification_closed_is_removed_by_hand_with_a_reason(): void
    {
        $lock = $this->installedLock('HBR141', 'ABCU1234567');

        Livewire::test(GpsDevicesTable::class)->assertSee('Registrar retiro');

        $this->removalWindow($lock)
            ->assertSee(['HBR141', 'KIT-HBR141 · ABCU1234567', 'Instalado'])
            ->set('form.reason', '  ')
            ->call('save')
            ->assertHasErrors('form.reason')
            ->assertSee('Escribe el motivo del retiro.')
            ->set('form.reason', ' Lo devolvió el transportista ')
            ->call('save')
            ->assertHasNoErrors()
            ->assertSet('form.openModal', false)
            ->assertDispatched('toast', icon: 'success', text: 'HBR141 quedó Retirado.')
            ->assertDispatched('refreshDatatable');

        $movement = $this->lastMovement($lock);

        $this->assertSame(GpsDeviceStatus::Removed, $lock->refresh()->status);
        $this->assertNotNull(GpsDeviceAssignment::query()->sole()->released_at);
        $this->assertSame(
            [GpsDeviceMovementType::ManualRemoval, GpsDeviceStatus::Installed, GpsDeviceMovementOrigin::Manual, Certification::query()->sole()->id, 'Lo devolvió el transportista', $this->storekeeper->id],
            [$movement->type, $movement->from_status, $movement->origin, $movement->certification_id, $movement->reason, $movement->user_id],
        );

        Livewire::test(Details::class, ['certification' => Certification::query()->sole()])
            ->assertSee('Retirado el 28/11/2026 15:20 por Bodega Uno')
            ->assertDontSee('Lo devolvió el transportista');
        Livewire::test(ReturnModal::class)
            ->dispatch('confirm-gps-device-return', gpsDeviceId: $lock->id)
            ->assertSee('Retirado el 28/11/2026 15:20 por Bodega Uno, a mano, de ABCU1234567. Motivo: Lo devolvió el transportista');
    }

    public function test_the_checkpoint_does_not_ask_for_a_lock_removed_by_hand(): void
    {
        $lock = $this->manuallyRemovedLock('HBR141', 'ABCU1234567');
        $checkpoint = Checkpoint::factory()->create(['certification_id' => Certification::query()->sole()->id]);

        Livewire::test(StepForm::class, ['checkpoint' => $checkpoint])
            ->assertDontSee(['Retira el candado', 'Sin confirmar el retiro'])
            ->assertSee('Retirado el 28/11/2026 15:20 por Bodega Uno')
            ->call('finish')
            ->assertHasNoErrors();

        $this->assertSame(GpsDeviceMovementType::ManualRemoval, $this->lastMovement($lock)->type);
    }

    public function test_the_removal_by_hand_is_not_offered_nor_accepted_unless_the_certification_is_closed(): void
    {
        $lock = $this->installedLock('HBR141', 'ABCU1234567');
        $certification = Certification::query()->sole();
        $window = $this->removalWindow($lock)->set('form.reason', 'Lo devolvió el transportista');

        $reinspection = Reinspection::factory()->create([
            'certification_id' => $certification->id,
            'checkpoint_id' => Checkpoint::factory()->create(['certification_id' => $certification->id])->id,
        ]);
        $this->assertRefused($window, $lock, 'La certificación de HBR141 ya no está Cerrada.');

        $reinspection->forceFill(['closed_at' => now(), 'closed_by' => $this->inspector->id])->save();
        Livewire::test(GpsDevicesTable::class)->assertSee('Registrar retiro');

        CertificationReopening::factory()->create(['certification_id' => $certification->id]);
        $certification->update(['closed_at' => null, 'closed_by' => null]);
        $this->assertRefused($window, $lock, 'La certificación de HBR141 ya no está Cerrada.');
    }

    public function test_a_lock_removed_meanwhile_is_not_removed_by_hand(): void
    {
        $lock = $this->installedLock('HBR141', 'ABCU1234567');
        $window = $this->removalWindow($lock)->set('form.reason', 'Lo devolvió el transportista');

        app(CloseCheckpoint::class)->handle(Checkpoint::factory()->create(['certification_id' => Certification::query()->sole()->id]), null, $this->inspector);

        $window->call('save')
            ->assertHasErrors('form.gpsDeviceId')
            ->assertSee('HBR141 ya no está Instalado: está Retirado.');

        $this->assertSame(0, GpsDeviceMovement::query()->where('type', GpsDeviceMovementType::ManualRemoval)->count());
    }

    public function test_a_lock_still_dispatched_is_not_removed_by_hand(): void
    {
        $lock = $this->dispatchedLock('HBR141');
        $this->certification($lock, 'ABCU1234567')->update(['closed_at' => now(), 'closed_by' => $this->inspector->id]);

        $this->assertRefused($this->removalWindow($lock)->set('form.reason', 'Lo devolvió el transportista'), $lock, 'HBR141 ya no está Instalado: está Despachado.');
    }

    /**
     * Check that the list does not offer the removal by hand and that its window refuses it.
     */
    private function assertRefused(Testable $window, GpsDevice $lock, string $message): void
    {
        $status = $lock->refresh()->status;

        Livewire::test(GpsDevicesTable::class)->assertSee($lock->code)->assertDontSee('Registrar retiro');
        $window->call('save')->assertHasErrors('form.gpsDeviceId')->assertSee($message);

        $this->assertSame($status, $lock->refresh()->status);
    }

    /**
     * Open the window that confirms the return of the lock.
     */
    private function window(GpsDevice $lock): Testable
    {
        return Livewire::test(ReturnModal::class)
            ->dispatch('confirm-gps-device-return', gpsDeviceId: $lock->id)
            ->assertSet('form.openModal', true);
    }

    /**
     * Open the window that removes the lock by hand.
     */
    private function removalWindow(GpsDevice $lock): Testable
    {
        return Livewire::test(RemovalModal::class)
            ->dispatch('remove-gps-device', gpsDeviceId: $lock->id)
            ->assertSet('form.openModal', true);
    }

    private function lastMovement(GpsDevice $lock): GpsDeviceMovement
    {
        return GpsDeviceMovement::query()->where('gps_device_id', $lock->id)->latest('id')->firstOrFail();
    }

    /**
     * Create a lock, or take the given one, and dispatch it with a new kit.
     */
    private function dispatchedLock(string $code, ?GpsDevice $lock = null): GpsDevice
    {
        $lock ??= GpsDevice::factory()->create([
            'code' => $code,
            'gps_device_model_id' => GpsDeviceModel::factory()->create(['name' => 'Hunter Block'])->id,
            'branch_id' => Branch::factory()->create()->id,
        ]);
        $dispatcher = User::factory()->withAllPermissions()->create(['branch_id' => $lock->branch_id]);
        $kit = Kit::factory()->create(['status' => KitStatus::Built, 'pouch_code' => Kit::query()->where('pouch_code', "KIT-{$code}")->exists() ? "KIT-{$code}-2" : "KIT-{$code}"]);
        app(DispatchKits::class)->handle(Worker::factory()->create(), [$kit->id], [$kit->id => $lock->id], $dispatcher);

        return $lock->refresh();
    }

    /**
     * Create the certification of the kit of the lock, with its two inspections complete.
     */
    private function certification(GpsDevice $lock, string $container): Certification
    {
        $certification = Certification::factory()->create(['kit_id' => $lock->activeAssignment()->value('kit_id'), 'container' => $container]);

        foreach ([CertificationStep::factory(), CertificationStep::factory()->external()] as $position => $factory) {
            $step = $factory->create(['certification_id' => $certification->id, 'position' => $position + 1]);
            CertificationPhoto::factory()->create(['certification_step_id' => $step->id, 'uploaded_by' => $this->inspector->id]);
        }

        return $certification;
    }

    /**
     * Get a lock installed when its certification was closed.
     */
    private function installedLock(string $code, string $container, ?GpsDevice $lock = null): GpsDevice
    {
        $lock = $this->dispatchedLock($code, $lock);
        app(CloseCertification::class)->handle($this->certification($lock, $container), $this->inspector);

        return $lock->refresh();
    }

    /**
     * Get a lock that the inspector removed in its checkpoint.
     */
    private function removedLock(string $code, string $container, ?GpsDevice $lock = null): GpsDevice
    {
        $lock = $this->installedLock($code, $container, $lock);
        app(RemoveGpsDevice::class)->confirm($this->checkpoint($container), $this->inspector);

        return $lock->refresh();
    }

    /**
     * Get a lock taken as removed when its checkpoint was closed.
     */
    private function closedCheckpointLock(string $code, string $container): GpsDevice
    {
        $lock = $this->installedLock($code, $container);
        app(CloseCheckpoint::class)->handle($this->checkpoint($container), null, $this->inspector);

        return $lock->refresh();
    }

    private function manuallyRemovedLock(string $code, string $container): GpsDevice
    {
        $lock = $this->installedLock($code, $container);
        $this->removalWindow($lock)->set('form.reason', 'Lo devolvió el transportista')->call('save')->assertHasNoErrors();

        return $lock->refresh();
    }

    /**
     * Get a lock whose certification was annulled with its kit disabled.
     */
    private function annulledLock(string $code, string $container): GpsDevice
    {
        $lock = $this->dispatchedLock($code);
        app(AnnulCertification::class)->handle($this->certification($lock, $container), 'Se canceló el servicio', CertificationKitDecision::Disable, $this->inspector);

        return $lock->refresh();
    }

    private function checkpoint(string $container): Checkpoint
    {
        return Checkpoint::factory()->create(['certification_id' => Certification::query()->where('container', $container)->sole()->id]);
    }
}
