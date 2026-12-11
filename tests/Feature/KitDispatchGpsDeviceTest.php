<?php

namespace Tests\Feature;

use App\Actions\KitDispatches\DispatchKits;
use App\Actions\Kits\BuildKitContents;
use App\Enums\CertificationKitDecision;
use App\Enums\GpsDeviceDestination;
use App\Enums\GpsDeviceMovementType;
use App\Enums\GpsDeviceStatus;
use App\Enums\KitStatus;
use App\Livewire\Certifications\Details;
use App\Livewire\GpsDevices\EditModal;
use App\Livewire\KitDispatches\CreateModal;
use App\Livewire\Kits\DeviceScanner;
use App\Livewire\Tables\GpsDevicesTable;
use App\Models\Branch;
use App\Models\Certification;
use App\Models\GpsDevice;
use App\Models\GpsDeviceAssignment;
use App\Models\GpsDeviceModel;
use App\Models\GpsDeviceMovement;
use App\Models\Kit;
use App\Models\KitDispatch;
use App\Models\User;
use App\Models\Worker;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Validation\ValidationException;
use Livewire\Features\SupportTesting\Testable;
use Livewire\Livewire;
use Tests\TestCase;

class KitDispatchGpsDeviceTest extends TestCase
{
    use RefreshDatabase;

    private User $user;

    private Worker $receiver;

    private GpsDeviceModel $hunterBlock;

    protected function setUp(): void
    {
        parent::setUp();

        $this->user = User::factory()->withAllPermissions()->create(['name' => 'Bodeguero Uno']);
        $this->actingAs($this->user);

        $this->receiver = Worker::factory()->create(['full_name' => 'Trabajador De Ejemplo Dos']);
        $this->hunterBlock = GpsDeviceModel::factory()->create(['name' => 'Hunter Block']);
    }

    public function test_each_kit_is_dispatched_with_its_lock_which_becomes_dispatched_and_leaves_its_movement(): void
    {
        $first = $this->builtKit('KIT-000046');
        $second = $this->builtKit('KIT-000047');
        $firstLock = $this->lock('HBR140');
        $secondLock = $this->lock('HBR141');

        $this->window([$first->id => $firstLock->id, $second->id => $secondLock->id])
            ->call('save')
            ->assertHasNoErrors();

        $dispatch = KitDispatch::query()->sole();

        $this->assertSame([$first->id => $firstLock->id, $second->id => $secondLock->id], $dispatch->gpsDeviceAssignments()->pluck('gps_device_id', 'kit_id')->all());
        $this->assertSame([GpsDeviceStatus::Dispatched, GpsDeviceStatus::Dispatched], [$firstLock->refresh()->status, $secondLock->refresh()->status]);

        $assignment = GpsDeviceAssignment::query()->where('gps_device_id', $firstLock->id)->sole();
        $movement = GpsDeviceMovement::query()->where('gps_device_id', $firstLock->id)->sole();

        $this->assertSame([GpsDeviceDestination::Kit, null], [$assignment->destination, $assignment->released_at]);
        $this->assertSame(
            [GpsDeviceMovementType::Dispatch, GpsDeviceStatus::Available, GpsDeviceStatus::Dispatched, $this->user->id, $assignment->id],
            [$movement->type, $movement->from_status, $movement->to_status, $movement->user_id, $movement->gps_device_assignment_id],
        );
        $this->assertNotNull($movement->created_at);
    }

    public function test_a_marked_kit_without_its_lock_stops_the_dispatch_and_is_named(): void
    {
        $first = $this->builtKit('KIT-000046');
        $second = $this->builtKit('KIT-000051');

        $this->window([$first->id => $this->lock('HBR140')->id, $second->id => null])
            ->call('confirmDispatch')
            ->assertHasErrors('form.kitIds')
            ->assertSee('Elige el candado de KIT-000051.')
            ->assertDontSee('Elige el candado de KIT-000046.</li>', false)
            ->assertNotDispatched('confirm-kit-dispatch')
            ->call('save')
            ->assertHasErrors('form.kitIds');

        $this->assertNothingDispatched();
    }

    public function test_the_same_lock_cannot_go_with_two_kits_of_the_dispatch(): void
    {
        $first = $this->builtKit('KIT-000046');
        $second = $this->builtKit('KIT-000047');
        $lock = $this->lock('HBR140');

        $this->window([$first->id => $lock->id, $second->id => $lock->id])
            ->call('confirmDispatch')
            ->assertHasErrors('form.kitIds')
            ->assertSee('HBR140 ya va en KIT-000046.');

        $this->expectException(ValidationException::class);

        app(DispatchKits::class)->handle($this->receiver, [$first->id, $second->id], [$first->id => $lock->id, $second->id => $lock->id], $this->user);
    }

    public function test_a_lock_taken_by_someone_else_after_it_was_chosen_stops_the_whole_dispatch(): void
    {
        $first = $this->builtKit('KIT-000046');
        $second = $this->builtKit('KIT-000047');
        $lock = $this->lock('HBR141');
        $window = $this->window([$first->id => $this->lock('HBR140')->id, $second->id => $lock->id]);

        $lock->update(['status' => GpsDeviceStatus::Dispatched]);

        $window->call('save')
            ->assertHasErrors('form.kitIds')
            ->assertSee('No se despachó ningún kit.')
            ->assertSee('HBR141 ya no está Disponible en tu sucursal. Elige otro para KIT-000047.');

        $this->assertNothingDispatched();
        $this->assertSame([KitStatus::Built, KitStatus::Built], [$first->refresh()->status, $second->refresh()->status]);
        $this->assertSame(1, GpsDevice::query()->where('status', GpsDeviceStatus::Available)->count());
    }

    public function test_a_lock_of_another_branch_or_deactivated_is_not_dispatched(): void
    {
        $kit = $this->builtKit('KIT-000046');
        $ofAnotherBranch = $this->lock('HBR150', ['branch_id' => Branch::factory()->create()->id]);
        $deactivated = $this->lock('HBR151', ['deleted_at' => now()]);

        foreach ([$ofAnotherBranch, $deactivated] as $lock) {
            $this->window([$kit->id => $lock->id])
                ->call('save')
                ->assertHasErrors('form.kitIds')
                ->assertSee("{$lock->code} ya no está Disponible en tu sucursal.");
        }

        $this->assertNothingDispatched();
    }

    public function test_the_search_offers_the_available_locks_of_the_branch_of_the_user_of_any_category_by_code(): void
    {
        $connected = $this->lock('HBR142', ['last_reported_at' => now()->subHour()]);
        $portable = $this->lock('CND-0001', ['gps_device_model_id' => GpsDeviceModel::factory()->create(['name' => 'Block R', 'category' => 'portable_tracker'])->id]);
        $this->lock('HBR140', ['status' => GpsDeviceStatus::Dispatched]);
        $this->lock('HBR150', ['branch_id' => Branch::factory()->create()->id]);
        $this->lock('HBR151', ['deleted_at' => now()]);

        $this->postJson(route('intranet.gps-devices.available-options'))
            ->assertOk()
            ->assertExactJson([
                ['id' => $portable->id, 'name' => 'CND-0001 · Block R', 'description' => 'GPS portátil · Sin verificar'],
                ['id' => $connected->id, 'name' => 'HBR142 · Hunter Block', 'description' => $this->hunterBlock->category->label().' · Conectado'],
            ]);

        $this->postJson(route('intranet.gps-devices.available-options'), ['search' => 'hbr'])
            ->assertJsonCount(1)
            ->assertJsonPath('0.id', $connected->id);

        $this->postJson(route('intranet.gps-devices.available-options'), ['taken' => [$connected->id]])
            ->assertJsonCount(1)
            ->assertJsonPath('0.id', $portable->id);

        $this->postJson(route('intranet.gps-devices.available-options'), ['selected' => [$connected->id], 'taken' => [$connected->id]])
            ->assertJsonPath('0.name', 'HBR142 · Hunter Block');
    }

    public function test_guests_cannot_search_the_locks(): void
    {
        auth()->logout();

        $this->postJson(route('intranet.gps-devices.available-options'))->assertUnauthorized();
    }

    public function test_the_lock_is_shown_in_the_pdf_of_the_dispatch_and_in_the_page_of_its_kit(): void
    {
        $kit = $this->builtKit('KIT-000046');
        $dispatch = $this->dispatchWithLock($kit, $this->lock('HBR140'));

        $html = $this->dispatchPdf($dispatch);

        $this->assertStringContainsString('<td>HBR140</td>', $html);
        $this->assertStringContainsString('Candado HBR140 · Hunter Block', $html);
        $this->get(route('intranet.kit-dispatches.pdf', $dispatch))->assertOk()->assertHeader('content-type', 'application/pdf');

        Livewire::test(DeviceScanner::class, ['kit' => $kit->refresh()])
            ->assertSeeText('Lleva el candado HBR140 · Hunter Block.');
    }

    public function test_the_pdf_of_the_dispatch_keeps_the_lock_that_left_with_the_kit_after_it_was_released(): void
    {
        $kit = $this->builtKit('KIT-000046');
        $dispatch = $this->dispatchWithLock($kit, $this->lock('HBR140'));
        $dispatch->gpsDeviceAssignments()->update(['released_at' => now()]);

        $this->assertStringContainsString('<td>HBR140</td>', $this->dispatchPdf($dispatch));
        $this->assertNull($kit->refresh()->activeGpsDeviceAssignment);
    }

    public function test_a_kit_dispatched_without_a_lock_before_h44_shows_none(): void
    {
        $kit = $this->builtKit('KIT-000020');
        $dispatch = KitDispatch::factory()->create(['receiver_id' => $this->receiver->id, 'created_by' => $this->user->id]);
        $dispatch->kits()->attach($kit);
        $kit->update(['status' => KitStatus::Dispatched]);

        $this->assertStringContainsString('<td>—</td>', $this->dispatchPdf($dispatch));

        Livewire::test(DeviceScanner::class, ['kit' => $kit->refresh()])->assertDontSee('Lleva el candado');
        Livewire::test(Details::class, ['certification' => Certification::factory()->create(['kit_id' => $kit->id])])->assertDontSee('Candado GPS');
    }

    public function test_the_detail_of_the_certification_shows_the_lock_of_its_kit_unless_it_was_annulled(): void
    {
        $kit = $this->builtKit('KIT-000046');
        $this->dispatchWithLock($kit, $this->lock('HBR140'));
        $certification = Certification::factory()->create(['kit_id' => $kit->id]);

        Livewire::test(Details::class, ['certification' => $certification])
            ->assertSeeInOrder(['Candado GPS', 'HBR140', 'Hunter Block', 'Despachado']);

        $annulled = Certification::factory()->create([
            'kit_id' => $kit->id,
            'annulled_at' => now(),
            'annulled_by' => $this->user->id,
            'annulment_reason' => 'Se canceló el servicio',
            'kit_decision' => CertificationKitDecision::Reuse,
        ]);

        Livewire::test(Details::class, ['certification' => $annulled])->assertDontSee('Candado GPS');
    }

    public function test_the_list_shows_and_filters_a_dispatched_lock_and_it_cannot_be_deactivated(): void
    {
        $dispatched = $this->lock('HBR140', ['status' => GpsDeviceStatus::Dispatched]);
        $available = $this->lock('HBR142');

        Livewire::test(GpsDevicesTable::class)
            ->set('filterComponents.status', 'dispatched')
            ->assertSee(['HBR140', 'Despachado'])
            ->assertDontSee('HBR142')
            ->assertDontSeeHtml('fa-ban')
            ->set('filterComponents.status', '')
            ->call('deactivate', $dispatched->id)
            ->assertDispatched('toast', icon: 'warning', title: 'No se puede desactivar', text: 'HBR140 está Despachado: se desactiva cuando vuelva a estar Disponible.')
            ->call('deactivate', $available->id)
            ->assertDispatched('toast', icon: 'success', title: 'Dispositivo GPS desactivado');

        $this->assertNotSoftDeleted($dispatched);
        $this->assertSoftDeleted($available);
    }

    public function test_the_branch_of_a_dispatched_lock_cannot_change_but_its_other_data_can(): void
    {
        $lock = $this->lock('HBR140', ['status' => GpsDeviceStatus::Dispatched]);
        $otherBranch = Branch::factory()->create();

        Livewire::test(EditModal::class)
            ->dispatch('edit-gps-device', gpsDeviceId: $lock->id)
            ->assertSee('no se desactiva ni se cambia de sucursal hasta que vuelva a estar Disponible.')
            ->set('form.branchId', (string) $otherBranch->id)
            ->call('save')
            ->assertHasErrors('form.branchId')
            ->set('form.branchId', (string) $lock->branch_id)
            ->set('form.notes', 'Revisar el arco')
            ->call('save')
            ->assertHasNoErrors();

        $this->assertSame([$this->user->branch_id, 'Revisar el arco'], [$lock->refresh()->branch_id, $lock->notes]);
    }

    public function test_the_branch_is_checked_with_the_status_as_it_is_when_saving(): void
    {
        $lock = $this->lock('HBR140');
        $window = Livewire::test(EditModal::class)
            ->dispatch('edit-gps-device', gpsDeviceId: $lock->id)
            ->assertDontSee('no se desactiva ni se cambia de sucursal')
            ->set('form.branchId', (string) Branch::factory()->create()->id);

        $lock->update(['status' => GpsDeviceStatus::Dispatched]);

        $window->call('save')->assertHasErrors('form.branchId');
        $this->assertSame($this->user->branch_id, $lock->refresh()->branch_id);
    }

    /**
     * Open the window of the dispatch with the kits marked and the lock chosen for each one.
     *
     * @param  array<int, int|null>  $gpsDeviceIds  The id of the lock, by the id of the kit.
     * @return Testable<CreateModal>
     */
    private function window(array $gpsDeviceIds): mixed
    {
        return Livewire::test(CreateModal::class)
            ->set('form.receiverId', $this->receiver->id)
            ->set('form.kitIds', array_keys($gpsDeviceIds))
            ->set('form.gpsDevices', array_map(
                fn (int $kitId, ?int $gpsDeviceId): array => ['kitId' => $kitId, 'gpsDeviceId' => $gpsDeviceId],
                array_keys($gpsDeviceIds),
                $gpsDeviceIds,
            ));
    }

    /**
     * Check that no kit left and no lock moved.
     */
    private function assertNothingDispatched(): void
    {
        $this->assertSame([0, 0, 0], [KitDispatch::query()->count(), GpsDeviceAssignment::query()->count(), GpsDeviceMovement::query()->count()]);
    }

    private function dispatchWithLock(Kit $kit, GpsDevice $lock): KitDispatch
    {
        return app(DispatchKits::class)->handle($this->receiver, [$kit->id], [$kit->id => $lock->id], $this->user);
    }

    private function dispatchPdf(KitDispatch $dispatch): string
    {
        $dispatch = $dispatch->fresh(['receiver', 'creator', 'kits', 'gpsDeviceAssignments.gpsDevice.gpsDeviceModel']);

        $this->assertNotNull($dispatch);

        return view('pdf.kits.dispatch', [
            'dispatch' => $dispatch,
            'kits' => $dispatch->kits->map(fn (Kit $kit): array => app(BuildKitContents::class)->handle($kit))->all(),
            'generatedBy' => 'Bodeguero Uno',
        ])->render();
    }

    private function builtKit(string $pouchCode): Kit
    {
        return Kit::factory()->create(['pouch_code' => $pouchCode, 'status' => KitStatus::Built]);
    }

    /**
     * Create a lock available in the branch of the user.
     *
     * @param  array<string, mixed>  $attributes
     */
    private function lock(string $code, array $attributes = []): GpsDevice
    {
        return GpsDevice::factory()->create([
            'code' => $code,
            'gps_device_model_id' => $this->hunterBlock->id,
            'branch_id' => $this->user->branch_id,
            ...$attributes,
        ]);
    }
}
