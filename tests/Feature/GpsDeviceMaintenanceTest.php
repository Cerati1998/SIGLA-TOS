<?php

namespace Tests\Feature;

use App\Enums\GpsDeviceMovementType;
use App\Enums\GpsDeviceStatus;
use App\Livewire\GpsDevices\MaintenanceModal;
use App\Livewire\GpsDevices\MaintenanceReturnModal;
use App\Livewire\Tables\GpsDevicesTable;
use App\Models\GpsDevice;
use App\Models\GpsDeviceAssignment;
use App\Models\GpsDeviceMaintenance;
use App\Models\GpsDeviceMovement;
use App\Models\Kit;
use App\Models\Provider;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Livewire\Features\SupportTesting\Testable;
use Livewire\Livewire;
use PHPUnit\Framework\Attributes\TestWith;
use Tests\TestCase;

class GpsDeviceMaintenanceTest extends TestCase
{
    use RefreshDatabase;

    private User $user;

    protected function setUp(): void
    {
        parent::setUp();

        $this->app->setLocale('es');
        // In Lima it is still December 2.
        $this->travelTo('2026-12-03 03:30:00');
        $this->user = User::factory()->withAllPermissions()->create();
        $this->actingAs($this->user);
    }

    public function test_an_available_lock_is_sent_to_maintenance_today_in_lima_by_default_and_leaves_its_movement(): void
    {
        $lock = GpsDevice::factory()->create(['code' => 'HBR142']);
        $provider = Provider::factory()->create();

        $this->departure($lock)
            ->assertSet('form.departedOn', '2026-12-02')
            ->assertSee('HBR142')
            ->set('form.expectedReturnOn', '2026-12-12')
            ->set('form.reason', ' No responde a la apertura remota. ')
            ->set('form.providerId', $provider->id)
            ->call('save')
            ->assertHasNoErrors()
            ->assertSet('form.openModal', false)
            ->assertDispatched('toast', icon: 'success', text: 'HBR142 salió a mantenimiento.')
            ->assertDispatched('refreshDatatable');

        $maintenance = GpsDeviceMaintenance::query()->sole();
        $movement = GpsDeviceMovement::query()->sole();

        $this->assertSame(
            ['2026-12-02', '2026-12-12', 'No responde a la apertura remota.', $provider->id, $this->user->id, null],
            [$maintenance->departed_on->toDateString(), $maintenance->expected_return_on?->toDateString(), $maintenance->reason, $maintenance->provider_id, $maintenance->departed_by, $maintenance->returned_on],
        );
        $this->assertSame(GpsDeviceStatus::InMaintenance, $lock->refresh()->status);
        $this->assertSame(
            [GpsDeviceMovementType::MaintenanceDeparture, GpsDeviceStatus::Available, GpsDeviceStatus::InMaintenance, $maintenance->id, $this->user->id],
            [$movement->type, $movement->from_status, $movement->to_status, $movement->gps_device_maintenance_id, $movement->user_id],
        );
    }

    public function test_the_expected_return_and_the_provider_are_optional_and_the_departure_can_be_in_the_past(): void
    {
        $this->departure(GpsDevice::factory()->create())
            ->set('form.departedOn', '2026-11-20')
            ->set('form.reason', 'Cambio de batería')
            ->call('save')
            ->assertHasNoErrors();

        $maintenance = GpsDeviceMaintenance::query()->sole();

        $this->assertSame(['2026-11-20', null, null], [$maintenance->departed_on->toDateString(), $maintenance->expected_return_on, $maintenance->provider_id]);
    }

    #[TestWith(['form.departedOn', '', 'Elige la fecha de salida.'])]
    #[TestWith(['form.departedOn', '2026-12-03', 'La fecha de salida no puede ser futura.'])]
    #[TestWith(['form.expectedReturnOn', '2026-12-01', 'El retorno previsto no puede ser anterior a la salida.'])]
    #[TestWith(['form.reason', '   ', 'Escribe el motivo.'])]
    #[TestWith(['form.providerId', 999, 'Elige un proveedor activo.'])]
    public function test_the_departure_is_validated(string $field, string|int $value, string $message): void
    {
        $lock = GpsDevice::factory()->create();

        $this->departure($lock)
            ->set('form.reason', 'Cambio de batería')
            ->set($field, $value)
            ->call('save')
            ->assertHasErrors($field)
            ->assertSee($message);

        $this->assertSame([0, GpsDeviceStatus::Available], [GpsDeviceMaintenance::query()->count(), $lock->refresh()->status]);
    }

    public function test_a_deactivated_provider_is_not_accepted(): void
    {
        $this->departure(GpsDevice::factory()->create())
            ->set('form.reason', 'Cambio de batería')
            ->set('form.providerId', Provider::factory()->create(['deleted_at' => now()])->id)
            ->call('save')
            ->assertHasErrors(['form.providerId' => 'exists']);
    }

    public function test_a_lock_dispatched_after_the_window_was_opened_does_not_leave(): void
    {
        $lock = GpsDevice::factory()->create(['code' => 'HBR142']);
        $window = $this->departure($lock)->set('form.reason', 'Cambio de batería');

        $lock->update(['status' => GpsDeviceStatus::Dispatched]);
        GpsDeviceAssignment::factory()->create(['gps_device_id' => $lock->id, 'kit_id' => Kit::factory()->create(['pouch_code' => 'KIT-000051'])->id]);

        $window->call('save')
            ->assertHasErrors('form.gpsDeviceId')
            ->assertSee('HBR142 ya no está Disponible: está Despachado con KIT-000051.');

        $this->assertSame(0, GpsDeviceMaintenance::query()->count());
    }

    #[TestWith([GpsDeviceStatus::Dispatched])]
    #[TestWith([GpsDeviceStatus::Installed])]
    #[TestWith([GpsDeviceStatus::Removed])]
    #[TestWith([GpsDeviceStatus::InMaintenance])]
    public function test_only_an_available_lock_leaves(GpsDeviceStatus $status): void
    {
        $lock = GpsDevice::factory()->create(['status' => $status]);

        $this->departure($lock)->set('form.reason', 'Cambio de batería')->call('save')->assertHasErrors('form.gpsDeviceId');

        $this->assertSame($status, $lock->refresh()->status);
    }

    public function test_the_lock_comes_back_available_with_its_real_day_and_leaves_its_movement(): void
    {
        $maintenance = $this->maintenance('CND-0001', ['departed_on' => '2026-11-20', 'expected_return_on' => '2026-11-28', 'reason' => 'Cambio de batería']);

        $this->arrival($maintenance)
            ->assertSet('form.returnedOn', '2026-12-02')
            ->assertSee(['CND-0001', '20/11/2026', '28/11/2026', 'Atrasado', 'Cambio de batería'])
            ->set('form.returnedOn', '2026-11-30')
            ->set('form.notes', ' Batería nueva ')
            ->call('save')
            ->assertHasNoErrors()
            ->assertDispatched('toast', icon: 'success', text: 'CND-0001 volvió de mantenimiento.');

        $maintenance->refresh();
        $movement = GpsDeviceMovement::query()->sole();

        $this->assertSame(['2026-11-30', 'Batería nueva', $this->user->id], [$maintenance->returned_on?->toDateString(), $maintenance->return_notes, $maintenance->returned_by]);
        $this->assertSame(GpsDeviceStatus::Available, $maintenance->gpsDevice->status);
        $this->assertSame(
            [GpsDeviceMovementType::MaintenanceReturn, GpsDeviceStatus::InMaintenance, GpsDeviceStatus::Available, $maintenance->id],
            [$movement->type, $movement->from_status, $movement->to_status, $movement->gps_device_maintenance_id],
        );
    }

    #[TestWith(['', 'Elige la fecha de retorno.'])]
    #[TestWith(['2026-11-19', 'El retorno no puede ser anterior a la salida (20/11/2026).'])]
    #[TestWith(['2026-12-03', 'La fecha de retorno no puede ser futura.'])]
    public function test_the_return_is_validated(string $returnedOn, string $message): void
    {
        $maintenance = $this->maintenance('CND-0001', ['departed_on' => '2026-11-20']);

        $this->arrival($maintenance)
            ->set('form.returnedOn', $returnedOn)
            ->call('save')
            ->assertHasErrors('form.returnedOn')
            ->assertSee($message);

        $this->assertNull($maintenance->refresh()->returned_on);
    }

    public function test_a_return_registered_by_someone_else_is_not_registered_again(): void
    {
        $maintenance = $this->maintenance('CND-0001');
        $window = $this->arrival($maintenance);

        $maintenance->update(['returned_on' => '2026-12-02', 'returned_by' => User::factory()->withAllPermissions()->create()->id]);

        $window->call('save')
            ->assertHasErrors('form.gpsDeviceId')
            ->assertSee('CND-0001 ya no está En mantenimiento: otro usuario registró su retorno.');

        $this->arrival($maintenance)
            ->assertSet('form.openModal', false)
            ->assertDispatched('toast', icon: 'warning');
    }

    #[TestWith(['2026-12-01', true])]
    #[TestWith(['2026-12-02', false])]
    #[TestWith([null, false])]
    public function test_a_lock_is_overdue_from_the_day_after_the_expected_one_in_lima(?string $expectedReturnOn, bool $isOverdue): void
    {
        $this->maintenance('CND-0001', ['departed_on' => '2026-11-20', 'expected_return_on' => $expectedReturnOn]);

        $table = Livewire::test(GpsDevicesTable::class)->assertSee(['CND-0001', 'En mantenimiento']);

        $isOverdue ? $table->assertSee(['Atrasado', 'Vuelve 01/12/2026']) : $table->assertDontSee('Atrasado');
    }

    public function test_the_list_filters_the_locks_in_maintenance_and_each_row_offers_what_its_status_allows(): void
    {
        $this->maintenance('CND-0001');
        GpsDevice::factory()->create(['code' => 'HBR142']);
        GpsDevice::factory()->dispatched()->create(['code' => 'HBR140']);

        Livewire::test(GpsDevicesTable::class)
            ->set('filterComponents.status', 'in_maintenance')
            ->assertSee(['CND-0001', 'Retorno de mantenimiento'])
            ->assertDontSee(['HBR142', 'Enviar a mantenimiento'])
            ->set('filterComponents.status', 'available')
            ->assertSee(['HBR142', 'Editar', 'Conectividad', 'Enviar a mantenimiento', 'Desactivar'])
            ->assertDontSee('Retorno de mantenimiento')
            ->set('filterComponents.status', 'dispatched')
            ->assertSee(['HBR140', 'Editar', 'Conectividad'])
            ->assertDontSee(['Enviar a mantenimiento', 'Retorno de mantenimiento', 'Desactivar']);
    }

    /**
     * Open the window that sends the lock to maintenance.
     */
    private function departure(GpsDevice $lock): Testable
    {
        return Livewire::test(MaintenanceModal::class)
            ->dispatch('send-gps-device-to-maintenance', gpsDeviceId: $lock->id)
            ->assertSet('form.openModal', true);
    }

    /**
     * Open the window that brings the lock back.
     */
    private function arrival(GpsDeviceMaintenance $maintenance): Testable
    {
        return Livewire::test(MaintenanceReturnModal::class)
            ->dispatch('return-gps-device-from-maintenance', gpsDeviceId: $maintenance->gps_device_id);
    }

    /**
     * @param  array<string, mixed>  $attributes
     */
    private function maintenance(string $code, array $attributes = []): GpsDeviceMaintenance
    {
        return GpsDeviceMaintenance::factory()->create([
            'gps_device_id' => GpsDevice::factory()->create(['code' => $code, 'status' => GpsDeviceStatus::InMaintenance])->id,
            ...$attributes,
        ]);
    }
}
