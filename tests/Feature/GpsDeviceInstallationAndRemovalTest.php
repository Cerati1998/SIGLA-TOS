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
use App\Livewire\Certifications\AnnulModal;
use App\Livewire\Certifications\Details;
use App\Livewire\Checkpoints\GpsDeviceRemoval;
use App\Livewire\Checkpoints\StepForm;
use App\Models\Certification;
use App\Models\CertificationPhoto;
use App\Models\CertificationStep;
use App\Models\Checkpoint;
use App\Models\CheckpointMark;
use App\Models\CheckpointStep;
use App\Models\GpsDevice;
use App\Models\GpsDeviceAssignment;
use App\Models\GpsDeviceModel;
use App\Models\GpsDeviceMovement;
use App\Models\Kit;
use App\Models\Reinspection;
use App\Models\User;
use App\Models\Worker;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Livewire\Livewire;
use RuntimeException;
use Tests\TestCase;

class GpsDeviceInstallationAndRemovalTest extends TestCase
{
    use RefreshDatabase;

    private User $inspector;

    private GpsDevice $lock;

    private Kit $kit;

    private Certification $certification;

    protected function setUp(): void
    {
        parent::setUp();

        $this->app->setLocale('es');
        $this->travelTo('2026-12-02 15:20:00');
        $this->inspector = User::factory()->withAllPermissions()->create(['name' => 'Inspector Uno']);
        $this->actingAs($this->inspector);

        $this->lock = GpsDevice::factory()->create([
            'code' => 'HBR140',
            'monitoring_asset_id' => 282463,
            'gps_device_model_id' => GpsDeviceModel::factory()->create(['name' => 'Hunter Block'])->id,
            'branch_id' => $this->inspector->branch_id,
        ]);
        $this->kit = Kit::factory()->create(['status' => KitStatus::Built]);
        app(DispatchKits::class)->handle(Worker::factory()->create(), [$this->kit->id], [$this->kit->id => $this->lock->id], $this->inspector);
        $this->kit->refresh();
        $this->certification = $this->certification($this->kit);
    }

    public function test_the_assignment_keeps_the_id_the_lock_had_in_the_monitoring_platform_when_it_left(): void
    {
        $this->lock->refresh()->update(['monitoring_asset_id' => 999]);

        $this->assertSame(282463, GpsDeviceAssignment::query()->sole()->monitoring_asset_id);
    }

    public function test_the_inspector_confirms_the_installation_in_the_detail_of_the_certification(): void
    {
        Livewire::test(Details::class, ['certification' => $this->certification])
            ->assertSeeInOrder(['Candado instalado', 'HBR140', 'Despachado'])
            ->call('confirmGpsDeviceInstalled')
            ->assertDispatched('toast', icon: 'success', title: 'Candado instalado')
            ->assertSee('Instalado el 02/12/2026 10:20 por Inspector Uno')
            ->assertDontSeeHtml('askGpsDeviceInstalled" data-code');

        $movement = $this->lastMovement();

        $this->assertSame(GpsDeviceStatus::Installed, $this->lock->refresh()->status);
        $this->assertSame(
            [GpsDeviceMovementType::Installation, GpsDeviceStatus::Dispatched, GpsDeviceMovementOrigin::Confirmed, $this->certification->id, $this->inspector->id],
            [$movement->type, $movement->from_status, $movement->origin, $movement->certification_id, $movement->user_id],
        );
    }

    public function test_the_installation_is_not_confirmed_twice_nor_once_the_certification_was_closed(): void
    {
        $screen = Livewire::test(Details::class, ['certification' => $this->certification]);

        app(CloseCertification::class)->handle($this->certification, $this->inspector);

        $screen->call('confirmGpsDeviceInstalled')
            ->assertDispatched('toast', icon: 'warning', title: 'No se pudo confirmar');

        $this->assertSame(1, GpsDeviceMovement::query()->where('type', GpsDeviceMovementType::Installation)->count());
    }

    public function test_closing_the_certification_takes_the_installation_for_granted(): void
    {
        app(CloseCertification::class)->handle($this->certification, $this->inspector);

        $this->assertSame(GpsDeviceStatus::Installed, $this->lock->refresh()->status);
        $this->assertSame(GpsDeviceMovementOrigin::Assumed, $this->lastMovement()->origin);

        Livewire::test(Details::class, ['certification' => $this->certification->refresh()])
            ->assertSee('Instalado al cerrar la certificación, el 02/12/2026 10:20 · asumido');
    }

    public function test_reopening_and_closing_again_does_not_move_the_lock(): void
    {
        app(CloseCertification::class)->handle($this->certification, $this->inspector);
        $this->certification->refresh()->update(['closed_at' => null, 'closed_by' => null]);

        app(CloseCertification::class)->handle($this->certification, $this->inspector);

        $this->assertSame(GpsDeviceStatus::Installed, $this->lock->refresh()->status);
        $this->assertSame(1, GpsDeviceMovement::query()->where('type', GpsDeviceMovementType::Installation)->count());
    }

    public function test_the_inspector_confirms_the_removal_in_the_last_step_of_the_checkpoint(): void
    {
        $checkpoint = $this->checkpoint();

        Livewire::test(StepForm::class, ['checkpoint' => $checkpoint])
            ->assertSee(['Retira el candado HBR140', 'Sin confirmar el retiro', 'quedará Retirado, como asumido']);

        Livewire::test(GpsDeviceRemoval::class, ['checkpoint' => $checkpoint])
            ->assertSee(['Retira el candado HBR140', 'Hunter Block'])
            ->call('confirmRemoved')
            ->assertDispatched('toast', icon: 'success', title: 'Candado retirado')
            ->assertDispatched('gps-device-removed')
            ->assertSee('Retirado el 02/12/2026 10:20 por Inspector Uno')
            ->assertDontSee('Retira el candado');

        $movement = $this->lastMovement();
        $assignment = GpsDeviceAssignment::query()->sole();

        $this->assertSame(GpsDeviceStatus::Removed, $this->lock->refresh()->status);
        $this->assertNotNull($assignment->released_at);
        $this->assertSame(
            [GpsDeviceMovementType::CheckpointRemoval, GpsDeviceStatus::Installed, GpsDeviceMovementOrigin::Confirmed, $checkpoint->id, $this->certification->id],
            [$movement->type, $movement->from_status, $movement->origin, $movement->checkpoint_id, $movement->certification_id],
        );

        Livewire::test(StepForm::class, ['checkpoint' => $checkpoint])
            ->assertDontSee('Sin confirmar el retiro')
            ->call('finish')
            ->assertHasNoErrors();

        $this->assertSame(1, GpsDeviceMovement::query()->where('type', GpsDeviceMovementType::CheckpointRemoval)->count());
    }

    public function test_closing_the_checkpoint_takes_the_removal_for_granted_without_blocking_it(): void
    {
        $checkpoint = $this->checkpoint();

        Livewire::test(StepForm::class, ['checkpoint' => $checkpoint])->call('finish')->assertHasNoErrors();

        $this->assertTrue($checkpoint->refresh()->isClosed());
        $this->assertSame(GpsDeviceStatus::Removed, $this->lock->refresh()->status);
        $this->assertSame(GpsDeviceMovementOrigin::Assumed, $this->lastMovement()->origin);

        Livewire::test(GpsDeviceRemoval::class, ['checkpoint' => $checkpoint, 'readOnly' => true])
            ->assertSee('Retirado al cerrar el checkpoint, el 02/12/2026 10:20 · asumido')
            ->call('confirmRemoved')
            ->assertDispatched('toast', icon: 'warning');
    }

    public function test_a_lock_still_dispatched_is_also_removed_when_the_checkpoint_is_closed(): void
    {
        $this->certification->update(['closed_at' => now(), 'closed_by' => $this->inspector->id]);
        $checkpoint = Checkpoint::factory()->create(['certification_id' => $this->certification->id]);

        app(CloseCheckpoint::class)->handle($checkpoint, null, $this->inspector);

        $this->assertSame(GpsDeviceStatus::Removed, $this->lock->refresh()->status);
        $this->assertSame(GpsDeviceStatus::Dispatched, $this->lastMovement()->from_status);
    }

    public function test_with_a_series_that_asks_for_a_reinspection_the_lock_stays_installed_and_is_not_removed(): void
    {
        $checkpoint = $this->checkpoint();
        $this->incorrectMark($checkpoint);

        Livewire::test(StepForm::class, ['checkpoint' => $checkpoint])->assertDontSee('Retira el candado');
        Livewire::test(GpsDeviceRemoval::class, ['checkpoint' => $checkpoint])
            ->call('confirmRemoved')
            ->assertDispatched('toast', icon: 'warning');

        $this->assertSame(GpsDeviceStatus::Installed, $this->lock->refresh()->status);
    }

    public function test_in_the_second_round_the_notice_goes_over_the_button_to_finish(): void
    {
        $checkpoint = $this->checkpoint();
        $mark = $this->incorrectMark($checkpoint);
        $reinspection = Reinspection::factory()->create(['checkpoint_id' => $checkpoint->id, 'certification_id' => $this->certification->id]);
        $reinspection->forceFill(['closed_at' => now(), 'closed_by' => $this->inspector->id])->save();
        $mark->forceFill(['reinspection_id' => $reinspection->id, 'is_correct' => true])->save();

        Livewire::test(StepForm::class, ['checkpoint' => $checkpoint->refresh()])
            ->assertSee(['Vuelve de reinspección', 'Retira el candado HBR140'])
            ->call('finish')
            ->assertHasNoErrors();

        $this->assertSame(GpsDeviceStatus::Removed, $this->lock->refresh()->status);
    }

    public function test_a_unit_without_a_lock_shows_nothing_and_closes_as_always(): void
    {
        $certification = $this->certification(Kit::factory()->create(['status' => KitStatus::Dispatched]));

        Livewire::test(Details::class, ['certification' => $certification])->assertDontSee(['Candado GPS', 'Candado instalado']);

        app(CloseCertification::class)->handle($certification, $this->inspector);
        $checkpoint = Checkpoint::factory()->create(['certification_id' => $certification->id]);

        Livewire::test(GpsDeviceRemoval::class, ['checkpoint' => $checkpoint])->assertDontSee('candado');
        Livewire::test(StepForm::class, ['checkpoint' => $checkpoint])->call('finish')->assertHasNoErrors();

        $this->assertSame(GpsDeviceStatus::Dispatched, $this->lock->refresh()->status);
    }

    public function test_the_certification_keeps_the_lock_of_its_unit_after_it_left_with_another_kit(): void
    {
        Livewire::test(StepForm::class, ['checkpoint' => $this->checkpoint()])->call('finish');

        $this->lock->refresh()->update(['status' => GpsDeviceStatus::Available]);
        $otherKit = Kit::factory()->create(['status' => KitStatus::Built]);
        app(DispatchKits::class)->handle(Worker::factory()->create(), [$otherKit->id], [$otherKit->id => $this->lock->id], $this->inspector);

        Livewire::test(Details::class, ['certification' => $this->certification->refresh()])
            ->assertSeeInOrder(['Candado GPS', 'HBR140', 'Retirado al cerrar el checkpoint', 'Retirado'])
            ->assertDontSee('Candado instalado');
    }

    public function test_annulling_with_the_kit_reused_takes_the_lock_back_to_dispatched_with_it(): void
    {
        Livewire::test(Details::class, ['certification' => $this->certification])->call('confirmGpsDeviceInstalled');

        $this->annul(CertificationKitDecision::Reuse);

        $movement = $this->lastMovement();

        $this->assertSame([GpsDeviceStatus::Dispatched, $this->lock->id], [$this->lock->refresh()->status, $this->kit->refresh()->activeGpsDeviceAssignment?->gps_device_id]);
        $this->assertSame(
            [GpsDeviceMovementType::AnnulmentReuse, GpsDeviceStatus::Installed, 'Se canceló el servicio'],
            [$movement->type, $movement->from_status, $movement->reason],
        );
    }

    public function test_annulling_with_the_kit_reused_leaves_no_movement_for_a_lock_still_dispatched(): void
    {
        $this->annul(CertificationKitDecision::Reuse);

        $this->assertSame([GpsDeviceMovementType::Dispatch], GpsDeviceMovement::query()->pluck('type')->all());
    }

    public function test_annulling_with_the_kit_disabled_releases_the_lock_as_removed(): void
    {
        Livewire::test(AnnulModal::class)
            ->call('open', $this->certification->id)
            ->assertSee(['El kit conserva su candado HBR140.', 'El candado HBR140 pasa a Retirado y bodega confirma su retorno.']);

        $this->annul(CertificationKitDecision::Disable);

        $movement = $this->lastMovement();

        $this->assertSame(GpsDeviceStatus::Removed, $this->lock->refresh()->status);
        $this->assertNull($this->kit->refresh()->activeGpsDeviceAssignment);
        $this->assertSame([GpsDeviceMovementType::AnnulmentRemoval, 'Se canceló el servicio'], [$movement->type, $movement->reason]);
    }

    public function test_a_closing_that_fails_leaves_the_lock_as_it_was(): void
    {
        GpsDeviceMovement::creating(fn () => throw new RuntimeException('Sin conexión'));

        try {
            app(CloseCertification::class)->handle($this->certification, $this->inspector);
            $this->fail('El cierre debía fallar.');
        } catch (RuntimeException) {
            GpsDeviceMovement::flushEventListeners();
        }

        $this->assertNull($this->certification->refresh()->closed_at);
        $this->assertSame([KitStatus::Dispatched, GpsDeviceStatus::Dispatched], [$this->kit->refresh()->status, $this->lock->refresh()->status]);
    }

    private function annul(CertificationKitDecision $decision): void
    {
        app(AnnulCertification::class)->handle($this->certification->refresh(), 'Se canceló el servicio', $decision, $this->inspector);
    }

    private function lastMovement(): GpsDeviceMovement
    {
        return GpsDeviceMovement::query()->where('gps_device_id', $this->lock->id)->latest('id')->firstOrFail();
    }

    /**
     * Close the certification and open its checkpoint, without steps.
     */
    private function checkpoint(): Checkpoint
    {
        app(CloseCertification::class)->handle($this->certification, $this->inspector);

        return Checkpoint::factory()->create(['certification_id' => $this->certification->id]);
    }

    /**
     * Add a verification step with a series marked as incorrect.
     */
    private function incorrectMark(Checkpoint $checkpoint): CheckpointMark
    {
        $step = CheckpointStep::factory()->verification()->create(['checkpoint_id' => $checkpoint->id]);

        return CheckpointMark::factory()->create(['checkpoint_step_id' => $step->id, 'is_correct' => false]);
    }

    /**
     * Create a certification in progress with its two inspections complete.
     */
    private function certification(Kit $kit): Certification
    {
        $certification = Certification::factory()->create(['kit_id' => $kit->id]);

        foreach ([CertificationStep::factory(), CertificationStep::factory()->external()] as $position => $factory) {
            $step = $factory->create(['certification_id' => $certification->id, 'position' => $position + 1]);
            CertificationPhoto::factory()->create(['certification_step_id' => $step->id, 'uploaded_by' => $this->inspector->id]);
        }

        return $certification;
    }
}
