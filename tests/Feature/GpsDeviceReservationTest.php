<?php

namespace Tests\Feature;

use App\Actions\GpsDevices\ReleaseGpsDeviceReservation;
use App\Actions\GpsDevices\ReserveGpsDevice;
use App\Actions\GpsDevices\SendGpsDeviceToMaintenance;
use App\Actions\KitDispatches\DispatchKits;
use App\Enums\GpsDeviceMovementType;
use App\Enums\GpsDeviceStatus;
use App\Enums\KitStatus;
use App\Livewire\GpsDevices\EditModal;
use App\Livewire\GpsDevices\ReservationModal;
use App\Livewire\GpsDevices\ReservationReleaseModal;
use App\Livewire\GpsDevices\StatusCounters;
use App\Livewire\Tables\GpsDeviceMovementsTable;
use App\Livewire\Tables\GpsDevicesTable;
use App\Models\Branch;
use App\Models\GpsDevice;
use App\Models\GpsDeviceMovement;
use App\Models\Kit;
use App\Models\User;
use App\Models\Worker;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Validation\ValidationException;
use Livewire\Features\SupportTesting\Testable;
use Livewire\Livewire;
use Tests\TestCase;

class GpsDeviceReservationTest extends TestCase
{
    use RefreshDatabase;

    private User $user;

    protected function setUp(): void
    {
        parent::setUp();

        $this->app->setLocale('es');
        // In Lima it is December 7, 10:15.
        $this->travelTo('2026-12-07 15:15:00');
        $this->user = User::factory()->withAllPermissions()->create(['name' => 'Usuario De Bodega']);
        $this->actingAs($this->user);
    }

    // Reserve

    public function test_an_available_lock_is_reserved_with_its_reason_and_leaves_its_movement(): void
    {
        $lock = $this->lock('HBR142');

        $this->reservation($lock)
            ->assertSee(['Reservar candado', 'HBR142', 'La reserva no vence'])
            ->set('form.reason', ' Se guarda para la prueba de apertura remota del jueves. ')
            ->call('save')
            ->assertHasNoErrors()
            ->assertSet('form.openModal', false)
            ->assertDispatched('toast', icon: 'success', text: 'HBR142 quedó reservado.')
            ->assertDispatched('refreshDatatable');

        $movement = GpsDeviceMovement::query()->sole();

        $this->assertSame(GpsDeviceStatus::Reserved, $lock->refresh()->status);
        $this->assertSame(
            [GpsDeviceMovementType::Reservation, GpsDeviceStatus::Available, GpsDeviceStatus::Reserved, 'Se guarda para la prueba de apertura remota del jueves.', $this->user->id, null],
            [$movement->type, $movement->from_status, $movement->to_status, $movement->reason, $movement->user_id, $movement->gps_device_assignment_id],
        );
    }

    public function test_the_reason_of_the_reservation_is_required(): void
    {
        $lock = $this->lock('HBR142');

        $this->reservation($lock)
            ->set('form.reason', '   ')
            ->call('save')
            ->assertHasErrors('form.reason')
            ->assertSee('Escribe el motivo de la reserva.')
            ->assertSet('form.openModal', true);

        $this->assertSame([GpsDeviceStatus::Available, 0], [$lock->refresh()->status, GpsDeviceMovement::query()->count()]);
    }

    public function test_a_lock_that_is_no_longer_available_when_saving_is_not_reserved(): void
    {
        $lock = $this->lock('HBR142');
        $window = $this->reservation($lock)->set('form.reason', 'Prueba');

        app(ReserveGpsDevice::class)->handle($lock, 'Lo reservó otra persona', User::factory()->withAllPermissions()->create());

        $window->call('save')
            ->assertHasErrors('form.gpsDeviceId')
            ->assertSee('HBR142 ya no está Disponible: otra persona lo reservó, lo despachó o lo envió a mantenimiento. Actualiza la lista.')
            ->assertSet('form.openModal', true);

        $this->assertSame(1, GpsDeviceMovement::query()->count());
    }

    public function test_only_an_available_lock_that_is_active_is_reserved(): void
    {
        foreach ([$this->lock('HBR140', ['status' => GpsDeviceStatus::Dispatched]), $this->lock('HBR151', ['deleted_at' => now()])] as $lock) {
            try {
                app(ReserveGpsDevice::class)->handle($lock, 'Prueba', $this->user);
                $this->fail("{$lock->code} was reserved.");
            } catch (ValidationException) {
                $this->assertNotSame(GpsDeviceStatus::Reserved, $lock->refresh()->status);
            }
        }
    }

    // Release

    public function test_a_reserved_lock_is_released_with_its_reason_and_is_available_again(): void
    {
        $lock = $this->reserved('HBR143', 'Se guarda para la prueba de apertura remota del jueves.');
        $this->travelTo('2026-12-08 21:40:00');

        $this->release($lock)
            ->assertSee(['Liberar reserva', 'Reservado por', 'Usuario De Bodega', 'Desde', '07/12/2026 10:15', 'Se guarda para la prueba de apertura remota del jueves.'])
            ->set('form.reason', 'La prueba se hizo con otro candado.')
            ->call('save')
            ->assertHasNoErrors()
            ->assertSet('form.openModal', false)
            ->assertDispatched('toast', icon: 'success', text: 'Se liberó la reserva de HBR143: vuelve a Disponible.')
            ->assertDispatched('refreshDatatable');

        $movement = GpsDeviceMovement::query()->latest('id')->first();

        $this->assertSame(GpsDeviceStatus::Available, $lock->refresh()->status);
        $this->assertSame(
            [GpsDeviceMovementType::ReservationRelease, GpsDeviceStatus::Reserved, GpsDeviceStatus::Available, 'La prueba se hizo con otro candado.'],
            [$movement?->type, $movement?->from_status, $movement?->to_status, $movement?->reason],
        );
    }

    public function test_the_reason_of_the_release_is_required(): void
    {
        $lock = $this->reserved('HBR143');

        $this->release($lock)
            ->call('save')
            ->assertHasErrors('form.reason')
            ->assertSee('Escribe el motivo para liberar la reserva.');

        $this->assertSame(GpsDeviceStatus::Reserved, $lock->refresh()->status);
    }

    public function test_a_reservation_released_by_someone_else_is_not_released_again(): void
    {
        $lock = $this->reserved('HBR143');
        $window = $this->release($lock)->set('form.reason', 'Ya no hace falta');

        app(ReleaseGpsDeviceReservation::class)->handle($lock, 'La liberó otra persona', User::factory()->withAllPermissions()->create());

        $window->call('save')
            ->assertHasErrors('form.gpsDeviceId')
            ->assertSee('HBR143 ya no está Reservado: otra persona liberó la reserva. Actualiza la lista.');

        $this->assertSame(2, GpsDeviceMovement::query()->count());
    }

    // What the reservation blocks

    public function test_a_reserved_lock_is_not_offered_nor_dispatched_with_a_kit(): void
    {
        $lock = $this->reserved('HBR143');
        $kit = Kit::factory()->create(['pouch_code' => 'KIT-000046', 'status' => KitStatus::Built]);

        $this->postJson(route('intranet.gps-devices.available-options'))->assertOk()->assertExactJson([]);

        $this->expectException(ValidationException::class);

        try {
            app(DispatchKits::class)->handle(Worker::factory()->create(), [$kit->id], [$kit->id => $lock->id], $this->user);
        } finally {
            $this->assertSame([GpsDeviceStatus::Reserved, KitStatus::Built], [$lock->refresh()->status, $kit->refresh()->status]);
        }
    }

    public function test_a_reserved_lock_is_not_sent_to_maintenance(): void
    {
        $lock = $this->reserved('HBR143');

        $this->expectException(ValidationException::class);

        try {
            app(SendGpsDeviceToMaintenance::class)->handle($lock, ['departed_on' => '2026-12-07', 'expected_return_on' => null, 'reason' => 'Batería', 'provider_id' => null], $this->user);
        } finally {
            $this->assertSame(GpsDeviceStatus::Reserved, $lock->refresh()->status);
        }
    }

    public function test_a_reserved_lock_is_not_deactivated(): void
    {
        $lock = $this->reserved('HBR143');

        Livewire::test(GpsDevicesTable::class)
            ->call('deactivate', $lock->id)
            ->assertDispatched('toast', icon: 'warning', text: 'HBR143 está Reservado: libera la reserva primero.');

        $this->assertFalse($lock->refresh()->trashed());
    }

    public function test_the_branch_of_a_reserved_lock_cannot_change_but_its_other_data_can(): void
    {
        $lock = $this->reserved('HBR143');

        $edit = Livewire::test(EditModal::class)
            ->dispatch('edit-gps-device', gpsDeviceId: $lock->id)
            ->assertSet('form.branchNote', 'Libera la reserva primero para cambiar de sucursal.')
            ->assertSee('Libera la reserva primero para cambiar de sucursal.');

        $edit->set('form.branchId', (string) Branch::factory()->create()->id)
            ->call('save')
            ->assertHasErrors('form.branchId')
            ->assertSee('HBR143 está Reservado: libera la reserva primero para cambiar de sucursal.');

        $edit->set('form.branchId', (string) $lock->branch_id)
            ->set('form.notes', 'Con funda nueva')
            ->call('save')
            ->assertHasNoErrors();

        $this->assertSame(['Con funda nueva', GpsDeviceStatus::Reserved], [$lock->refresh()->notes, $lock->status]);
    }

    // Inventory, movements and record

    public function test_the_list_counts_filters_and_says_where_a_reserved_lock_is_with_the_actions_it_allows(): void
    {
        $this->lock('HBR142');
        $this->reserved('HBR143', 'Se guarda para la prueba de apertura remota del jueves.');

        $counters = Livewire::test(StatusCounters::class)->assertSeeInOrder(['Disponible', 'Reservado', 'Despachado']);
        $this->assertSame([1, 1], array_slice(array_column($counters->viewData('counters'), 'count'), 0, 2));

        Livewire::test(GpsDevicesTable::class)
            ->set('filterComponents.status', 'reserved')
            ->assertSeeInOrder(['HBR143', 'Reservado', 'En bodega', 'reservado', 'Se guarda para la prueba de apertura remota del jueves.'])
            ->assertSeeInOrder(['Liberar reserva', 'Enviar a mantenimiento', 'Libera la reserva primero', 'Desactivar', 'Libera la reserva primero'])
            ->assertDontSee(['HBR142', '</i> Reservar'], false)
            ->set('filterComponents.status', 'available')
            ->assertSee(['HBR142', 'Reservar'])
            ->assertDontSee(['HBR143', 'Liberar reserva', 'Libera la reserva primero']);
    }

    public function test_the_reservation_and_its_release_are_listed_in_the_movements_with_their_reason(): void
    {
        $lock = $this->reserved('HBR143', 'Se guarda para la prueba de apertura remota del jueves.');
        $this->travelTo('2026-12-08 21:40:00');
        app(ReleaseGpsDeviceReservation::class)->handle($lock, 'La prueba se hizo con otro candado.', $this->user);

        Livewire::test(GpsDeviceMovementsTable::class)->assertSeeInOrder([
            '08/12/2026', '16:40', 'HBR143', 'Liberación de reserva', 'La prueba se hizo con otro candado.', 'Reservado', 'Disponible', 'Usuario De Bodega',
            '07/12/2026', '10:15', 'HBR143', 'Reserva', 'Se guarda para la prueba de apertura remota del jueves.', 'Disponible', 'Reservado', 'Usuario De Bodega',
        ]);
    }

    public function test_each_reservation_is_an_entry_of_the_record_of_the_lock(): void
    {
        $lock = $this->reserved('HBR143', 'Se guarda para la prueba.');
        $this->travelTo('2026-12-08 21:40:00');
        app(ReleaseGpsDeviceReservation::class)->handle($lock, 'Ya no hace falta.', $this->user);
        $this->travelTo('2026-12-09 14:00:00');
        app(ReserveGpsDevice::class)->handle($lock->refresh(), 'Otra prueba.', $this->user);

        $this->get(route('intranet.gps-devices.show', $lock))
            ->assertOk()
            ->assertSeeInOrder([
                'Reservado', 'En bodega · reservado', 'Otra prueba.',
                'Reserva', 'Desde el 09/12/2026', 'Reserva', '09/12/2026 09:00 · Usuario De Bodega · Motivo: Otra prueba.',
                'Reserva', '07/12/2026 a 08/12/2026 · 1 día',
                'Reserva', '07/12/2026 10:15 · Usuario De Bodega · Motivo: Se guarda para la prueba.',
                'Liberación de reserva', '08/12/2026 16:40 · Usuario De Bodega · Motivo: Ya no hace falta.',
            ]);
    }

    /**
     * Open the window that reserves the lock.
     */
    private function reservation(GpsDevice $lock): Testable
    {
        return Livewire::test(ReservationModal::class)
            ->dispatch('reserve-gps-device', gpsDeviceId: $lock->id)
            ->assertSet('form.openModal', true);
    }

    /**
     * Open the window that releases the reservation of the lock.
     */
    private function release(GpsDevice $lock): Testable
    {
        return Livewire::test(ReservationReleaseModal::class)
            ->dispatch('release-gps-device-reservation', gpsDeviceId: $lock->id)
            ->assertSet('form.openModal', true);
    }

    /**
     * Create a lock reserved now by the user.
     */
    private function reserved(string $code, string $reason = 'Prueba'): GpsDevice
    {
        $lock = $this->lock($code);
        app(ReserveGpsDevice::class)->handle($lock, $reason, $this->user);

        return $lock->refresh();
    }

    /**
     * @param  array<string, mixed>  $attributes
     */
    private function lock(string $code, array $attributes = []): GpsDevice
    {
        return GpsDevice::factory()->create(['code' => $code, 'branch_id' => $this->user->branch_id, ...$attributes]);
    }
}
