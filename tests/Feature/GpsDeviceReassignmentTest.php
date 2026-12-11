<?php

namespace Tests\Feature;

use App\Actions\Certifications\AnnulCertification;
use App\Actions\Certifications\CloseCertification;
use App\Actions\Checkpoints\CloseCheckpoint;
use App\Actions\KitDispatches\DispatchKits;
use App\Enums\CertificationKitDecision;
use App\Enums\GpsDeviceMovementOrigin;
use App\Enums\GpsDeviceMovementType;
use App\Enums\GpsDeviceStatus;
use App\Enums\KitStatus;
use App\Livewire\Certifications\Details;
use App\Livewire\Checkpoints\StepForm;
use App\Livewire\GpsDevices\ReassignModal;
use App\Livewire\GpsDevices\ReturnModal;
use App\Livewire\Kits\DeviceScanner;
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
use App\Models\GpsDeviceModel;
use App\Models\GpsDeviceMovement;
use App\Models\Kit;
use App\Models\KitDispatch;
use App\Models\Reinspection;
use App\Models\User;
use App\Models\Worker;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Livewire\Features\SupportTesting\Testable;
use Livewire\Livewire;
use PHPUnit\Framework\Attributes\TestWith;
use RuntimeException;
use Tests\TestCase;

class GpsDeviceReassignmentTest extends TestCase
{
    use RefreshDatabase;

    private User $user;

    private Kit $kit;

    private GpsDevice $outgoing;

    private GpsDevice $incoming;

    protected function setUp(): void
    {
        parent::setUp();

        $this->app->setLocale('es');
        $this->travelTo('2026-12-01 14:15:00');
        $this->user = User::factory()->withAllPermissions()->create(['name' => 'Bodega Uno']);
        $this->actingAs($this->user);

        $model = GpsDeviceModel::factory()->create(['name' => 'Hunter Block']);
        $this->outgoing = GpsDevice::factory()->create(['code' => 'HBR141', 'gps_device_model_id' => $model->id, 'branch_id' => $this->user->branch_id]);
        $this->incoming = GpsDevice::factory()->create(['code' => 'HBR142', 'gps_device_model_id' => $model->id, 'branch_id' => $this->user->branch_id, 'monitoring_asset_id' => 282465]);
        $this->kit = Kit::factory()->create(['status' => KitStatus::Built, 'pouch_code' => 'KIT-000047']);
        app(DispatchKits::class)->handle(Worker::factory()->create(), [$this->kit->id], [$this->kit->id => $this->outgoing->id], $this->user);
        $this->kit->refresh();
    }

    public function test_the_lock_of_a_kit_that_is_not_certified_yet_is_replaced_and_the_new_one_is_dispatched(): void
    {
        Livewire::test(GpsDevicesTable::class)->assertSee('Reasignar');

        $this->window()
            ->assertSee(['KIT-000047', 'Sin certificación', 'HBR141', 'Despachado', 'queda Despachado con el kit.'])
            ->set('form.replacementId', $this->incoming->id)
            ->set('form.reason', ' Dejó de reportar ')
            ->call('save')
            ->assertHasNoErrors()
            ->assertSet('form.openModal', false)
            ->assertDispatched('toast', icon: 'success', text: 'HBR142 reemplazó a HBR141 en KIT-000047.')
            ->assertDispatched('refreshDatatable');

        [$oldAssignment, $newAssignment] = GpsDeviceAssignment::query()->orderBy('id')->get()->all();
        $exit = $this->lastMovement($this->outgoing);
        $entry = $this->lastMovement($this->incoming);

        $this->assertSame([GpsDeviceStatus::Removed, GpsDeviceStatus::Dispatched], [$this->outgoing->refresh()->status, $this->incoming->refresh()->status]);
        $this->assertNotNull($oldAssignment->released_at);
        $this->assertSame(
            [$this->incoming->id, $this->kit->id, null, 282465, null],
            [$newAssignment->gps_device_id, $newAssignment->kit_id, $newAssignment->kit_dispatch_id, $newAssignment->monitoring_asset_id, $newAssignment->released_at],
        );
        $this->assertSame(
            [GpsDeviceMovementType::ReassignmentRemoval, GpsDeviceStatus::Dispatched, GpsDeviceStatus::Removed, $oldAssignment->id, null, 'Dejó de reportar', $this->user->id],
            [$exit->type, $exit->from_status, $exit->to_status, $exit->gps_device_assignment_id, $exit->origin, $exit->reason, $exit->user_id],
        );
        $this->assertSame(
            [GpsDeviceMovementType::ReassignmentEntry, GpsDeviceStatus::Available, GpsDeviceStatus::Dispatched, $newAssignment->id, null, 'Dejó de reportar', $this->user->id],
            [$entry->type, $entry->from_status, $entry->to_status, $entry->gps_device_assignment_id, $entry->origin, $entry->reason, $entry->user_id],
        );

        Livewire::test(DeviceScanner::class, ['kit' => $this->kit->refresh()])->assertSeeText('Lleva el candado HBR142')->assertDontSee('HBR141');
    }

    public function test_the_pdf_of_the_dispatch_keeps_the_lock_that_was_delivered(): void
    {
        $this->reassign();

        $this->assertSame(['HBR141'], KitDispatch::query()->sole()->gpsDeviceAssignments->map(fn (GpsDeviceAssignment $assignment): string => $assignment->gpsDevice->code)->all());
    }

    public function test_with_the_certification_in_progress_the_new_one_is_dispatched_and_the_inspector_confirms_it_again(): void
    {
        $certification = $this->certification();
        Livewire::test(Details::class, ['certification' => $certification])->call('confirmGpsDeviceInstalled');

        $this->reassign();

        $this->assertSame(GpsDeviceStatus::Dispatched, $this->incoming->refresh()->status);
        $this->assertSame($certification->id, $this->lastMovement($this->incoming)->certification_id);

        Livewire::test(Details::class, ['certification' => $certification->refresh()])
            ->assertSeeInOrder(['Candado instalado', 'HBR141', 'Retirado el 01/12/2026 09:15 · reasignación', 'HBR142', 'Despachado'])
            ->assertDontSee('Dejó de reportar')
            ->call('confirmGpsDeviceInstalled')
            ->assertSee('Instalado el 01/12/2026 09:15 por Bodega Uno');

        $this->assertSame(GpsDeviceStatus::Installed, $this->incoming->refresh()->status);
    }

    public function test_with_the_certification_closed_the_new_one_is_installed_as_assumed_and_the_checkpoint_removes_it(): void
    {
        $certification = $this->closedCertification();

        $this->window()->assertSee(['ABCU1234567', 'Cerrada', 'queda Instalado, como asumido, porque la certificación está cerrada.']);
        $this->reassign();

        $this->assertSame([GpsDeviceStatus::Installed, GpsDeviceMovementOrigin::Assumed], [$this->incoming->refresh()->status, $this->lastMovement($this->incoming)->origin]);

        Livewire::test(Details::class, ['certification' => $certification->refresh()])
            ->assertSeeInOrder(['HBR141', 'Retirado el 01/12/2026 09:15 · reasignación', 'HBR142', 'Instalado al reasignar, el 01/12/2026 09:15 · asumido'])
            ->assertDontSee('Dejó de reportar');

        $checkpoint = Checkpoint::factory()->create(['certification_id' => $certification->id]);
        Livewire::test(StepForm::class, ['checkpoint' => $checkpoint])->assertSee('Retira el candado HBR142')->call('finish')->assertHasNoErrors();

        $this->assertSame(GpsDeviceStatus::Removed, $this->incoming->refresh()->status);
        $this->assertSame(GpsDeviceMovementType::ReassignmentRemoval, $this->lastMovement($this->outgoing)->type);
    }

    public function test_in_reinspection_the_new_one_is_installed_as_assumed(): void
    {
        $certification = $this->closedCertification();
        Reinspection::factory()->create([
            'certification_id' => $certification->id,
            'checkpoint_id' => Checkpoint::factory()->create(['certification_id' => $certification->id])->id,
        ]);

        $this->window()->assertSee(['En reinspección', 'porque la certificación está en reinspección.']);
        $this->reassign();

        $this->assertSame([GpsDeviceStatus::Installed, GpsDeviceMovementOrigin::Assumed], [$this->incoming->refresh()->status, $this->lastMovement($this->incoming)->origin]);
    }

    public function test_with_the_certification_reopened_the_new_one_is_dispatched_until_it_is_closed_again(): void
    {
        $certification = $this->closedCertification();
        CertificationReopening::factory()->create(['certification_id' => $certification->id]);
        $certification->update(['closed_at' => null, 'closed_by' => null]);

        $this->reassign();
        $this->assertSame(GpsDeviceStatus::Dispatched, $this->incoming->refresh()->status);

        app(CloseCertification::class)->handle($certification, $this->user);
        $this->assertSame(GpsDeviceStatus::Installed, $this->incoming->refresh()->status);
    }

    public function test_a_kit_reused_after_its_certification_was_annulled_admits_the_replacement(): void
    {
        $certification = $this->certification();
        app(AnnulCertification::class)->handle($certification, 'Se canceló el servicio', CertificationKitDecision::Reuse, $this->user);

        $this->reassign();

        $this->assertSame([GpsDeviceStatus::Dispatched, null], [$this->incoming->refresh()->status, $this->lastMovement($this->incoming)->certification_id]);
    }

    public function test_a_kit_disabled_with_its_certification_annulled_does_not_admit_the_replacement(): void
    {
        app(AnnulCertification::class)->handle($this->certification(), 'Se canceló el servicio', CertificationKitDecision::Disable, $this->user);

        Livewire::test(GpsDevicesTable::class)->assertSee('HBR141')->assertDontSee('Reasignar');
        Livewire::test(ReassignModal::class)
            ->dispatch('reassign-gps-device', gpsDeviceId: $this->outgoing->id)
            ->assertSet('form.openModal', false)
            ->assertDispatched('toast', icon: 'warning');
    }

    #[TestWith(['form.replacementId', null, 'Elige el candado que entra.'])]
    #[TestWith(['form.replacementId', 999, 'Elige el candado que entra.'])]
    #[TestWith(['form.reason', '   ', 'Escribe el motivo de la reasignación.'])]
    public function test_the_replacement_is_validated(string $field, string|int|null $value, string $message): void
    {
        $this->filledWindow()->set($field, $value)->call('save')->assertHasErrors($field)->assertSee($message);

        $this->assertNothingChanged();
    }

    #[TestWith([GpsDeviceStatus::Dispatched])]
    #[TestWith([GpsDeviceStatus::Installed])]
    #[TestWith([GpsDeviceStatus::Removed])]
    #[TestWith([GpsDeviceStatus::InMaintenance])]
    public function test_the_one_that_enters_has_to_be_available(GpsDeviceStatus $status): void
    {
        $window = $this->filledWindow();
        $this->incoming->update(['status' => $status]);

        $window->call('save')->assertHasErrors('form.replacementId')->assertSee('HBR142 ya no está Disponible. Elige otro.');

        $this->assertNothingChanged();
    }

    public function test_the_one_that_enters_is_of_the_branch_of_the_user_but_the_one_that_leaves_can_be_of_another(): void
    {
        $window = $this->filledWindow();
        $this->incoming->update(['branch_id' => Branch::factory()->create()->id]);
        $window->call('save')->assertHasErrors('form.replacementId');
        $this->assertNothingChanged();

        $this->incoming->update(['branch_id' => $this->user->branch_id]);
        $this->outgoing->refresh()->update(['branch_id' => Branch::factory()->create()->id]);
        $this->reassign();

        $this->assertSame(GpsDeviceStatus::Removed, $this->outgoing->refresh()->status);
    }

    public function test_a_lock_removed_in_the_checkpoint_meanwhile_is_not_replaced(): void
    {
        $certification = $this->closedCertification();
        $window = $this->filledWindow();

        app(CloseCheckpoint::class)->handle(Checkpoint::factory()->create(['certification_id' => $certification->id]), null, $this->user);

        $window->call('save')->assertHasErrors('form.gpsDeviceId')->assertSee('HBR141 ya se retiró en el checkpoint: no se puede reasignar.');

        $this->assertNothingChanged();
    }

    public function test_a_lock_that_is_already_in_another_trip_is_not_replaced_by_a_window_of_the_earlier_one(): void
    {
        $window = $this->filledWindow();

        $other = GpsDevice::factory()->create(['code' => 'HBR150', 'branch_id' => $this->user->branch_id]);
        $this->window()->set('form.replacementId', $other->id)->set('form.reason', 'Dejó de reportar')->call('save')->assertHasNoErrors();
        Livewire::test(ReturnModal::class)->dispatch('confirm-gps-device-return', gpsDeviceId: $this->outgoing->id)->call('save')->assertHasNoErrors();
        $otherKit = Kit::factory()->create(['status' => KitStatus::Built]);
        app(DispatchKits::class)->handle(Worker::factory()->create(), [$otherKit->id], [$otherKit->id => $this->outgoing->id], $this->user);

        $window->call('save')->assertHasErrors('form.gpsDeviceId')->assertSee('HBR141 ya no está con su kit: no se puede reasignar.');

        $this->assertSame([GpsDeviceStatus::Dispatched, GpsDeviceStatus::Available], [$this->outgoing->refresh()->status, $this->incoming->refresh()->status]);
    }

    public function test_a_replacement_that_fails_leaves_both_locks_as_they_were(): void
    {
        $window = $this->filledWindow();

        GpsDeviceMovement::creating(fn (GpsDeviceMovement $movement) => $movement->type === GpsDeviceMovementType::ReassignmentEntry ? throw new RuntimeException('Sin conexión') : null);

        try {
            $window->call('save');
            $this->fail('La reasignación debía fallar.');
        } catch (RuntimeException) {
            GpsDeviceMovement::flushEventListeners();
        }

        $this->assertNothingChanged();
        $this->assertSame(GpsDeviceStatus::Dispatched, $this->outgoing->refresh()->status);
    }

    public function test_the_one_that_left_waits_for_its_return_with_its_origin_and_its_reason(): void
    {
        $this->reassign();

        Livewire::test(RemovedGpsDevicesTable::class)
            ->set('filterComponents.origin', 'reassignment')
            ->assertSee(['HBR141', 'KIT-000047', 'Reasignación', 'Bodega Uno', 'Dejó de reportar'])
            ->set('filterComponents.origin', 'annulment')
            ->assertDontSee('HBR141');

        Livewire::test(ReturnModal::class)
            ->dispatch('confirm-gps-device-return', gpsDeviceId: $this->outgoing->id)
            ->assertSee('Retirado el 01/12/2026 09:15 por Bodega Uno, al reasignar el candado de KIT-000047. Motivo: Dejó de reportar')
            ->call('save')
            ->assertHasNoErrors();

        $this->assertSame([GpsDeviceStatus::Available, GpsDeviceStatus::Dispatched], [$this->outgoing->refresh()->status, $this->incoming->refresh()->status]);
    }

    /**
     * Check that neither lock changed hands.
     */
    private function assertNothingChanged(): void
    {
        $this->assertSame(1, GpsDeviceAssignment::query()->count());
        $this->assertSame(0, GpsDeviceMovement::query()->whereIn('type', [GpsDeviceMovementType::ReassignmentRemoval, GpsDeviceMovementType::ReassignmentEntry])->count());
    }

    /**
     * Open the window that replaces the lock of the kit.
     */
    private function window(): Testable
    {
        return Livewire::test(ReassignModal::class)
            ->dispatch('reassign-gps-device', gpsDeviceId: $this->outgoing->id)
            ->assertSet('form.openModal', true);
    }

    private function filledWindow(): Testable
    {
        return $this->window()->set('form.replacementId', $this->incoming->id)->set('form.reason', 'Dejó de reportar');
    }

    private function reassign(): void
    {
        $this->filledWindow()->call('save')->assertHasNoErrors();
    }

    private function lastMovement(GpsDevice $lock): GpsDeviceMovement
    {
        return GpsDeviceMovement::query()->where('gps_device_id', $lock->id)->latest('id')->firstOrFail();
    }

    /**
     * Create the certification of the kit, in progress, with its two inspections complete.
     */
    private function certification(): Certification
    {
        $certification = Certification::factory()->create(['kit_id' => $this->kit->id, 'container' => 'ABCU1234567']);

        foreach ([CertificationStep::factory(), CertificationStep::factory()->external()] as $position => $factory) {
            $step = $factory->create(['certification_id' => $certification->id, 'position' => $position + 1]);
            CertificationPhoto::factory()->create(['certification_step_id' => $step->id, 'uploaded_by' => $this->user->id]);
        }

        return $certification;
    }

    private function closedCertification(): Certification
    {
        $certification = $this->certification();
        app(CloseCertification::class)->handle($certification, $this->user);

        return $certification->refresh();
    }
}
