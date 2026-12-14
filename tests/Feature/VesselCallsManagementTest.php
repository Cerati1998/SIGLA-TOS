<?php

namespace Tests\Feature;

use App\Enums\Permission;
use App\Livewire\Tables\VesselCallsTable;
use App\Livewire\VesselCalls\CreateModal;
use App\Livewire\VesselCalls\EditModal;
use App\Livewire\Vessels\CreateModal as VesselCreateModal;
use App\Models\Certification;
use App\Models\User;
use App\Models\Vessel;
use App\Models\VesselCall;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Carbon;
use Livewire\Livewire;
use Tests\TestCase;

class VesselCallsManagementTest extends TestCase
{
    use RefreshDatabase;

    private Vessel $jalan;

    protected function setUp(): void
    {
        parent::setUp();

        Carbon::setTestNow('2026-12-14 15:00:00');
        $this->actingAs(User::factory()->withAllPermissions()->create());
        $this->jalan = Vessel::factory()->create(['name' => 'MAERSK JALAN']);
    }

    public function test_only_the_roles_with_its_permission_open_the_screen(): void
    {
        $this->actingAs(User::factory()->withPermissions(Permission::VesselsManage)->create())
            ->get(route('intranet.vessel-calls.index'))
            ->assertForbidden();

        Livewire::test(VesselCallsTable::class)->assertForbidden();

        $this->postJson(route('intranet.vessels.options'))->assertForbidden();
    }

    public function test_the_menu_of_certificacion_leads_to_the_list_with_the_week_and_the_certifications_of_each_call(): void
    {
        $call = VesselCall::factory()->create(['vessel_id' => $this->jalan->id, 'voyage' => '649N', 'eta' => '2026-12-18']);
        Certification::factory()->count(2)->create(['vessel_call_id' => $call->id]);

        $this->get(route('intranet.vessel-calls.index'))
            ->assertOk()
            ->assertSeeInOrder(['Certificación', 'Solicitudes de retiro', 'Anuncios', 'Inspección'])
            ->assertSee(route('intranet.vessel-calls.index'));

        Livewire::test(VesselCallsTable::class)
            ->assertSeeInOrder(['MAERSK JALAN', '649N', '18/12/2026', '51', '2'])
            ->assertDontSeeHtml('title="Eliminar"');
    }

    public function test_the_calls_without_eta_go_first_then_the_latest_eta_and_the_old_ones_are_filtered_out_at_first(): void
    {
        VesselCall::factory()->create(['vessel_id' => $this->jalan->id, 'voyage' => '640N', 'eta' => '2026-10-23']);
        VesselCall::factory()->create(['vessel_id' => $this->jalan->id, 'voyage' => '647N', 'eta' => '2026-11-27']);
        VesselCall::factory()->create(['vessel_id' => $this->jalan->id, 'voyage' => '649N', 'eta' => '2026-12-18']);
        VesselCall::factory()->withoutEta()->create(['vessel_id' => $this->jalan->id, 'voyage' => '651N']);

        Livewire::test(VesselCallsTable::class)
            ->assertSet('appliedFilters.eta_from', '2026-11-15')
            ->assertSeeInOrder(['651N', 'Sin ETA', '649N', '647N'])
            ->assertDontSeeText('640N');

        Livewire::test(VesselCallsTable::class)
            ->set('filterComponents.eta_from', '')
            ->set('filterComponents.eta_until', '2026-11-30')
            ->assertSeeInOrder(['651N', '647N', '640N'])
            ->assertDontSeeText('649N');
    }

    public function test_the_list_is_searched_by_vessel_or_voyage(): void
    {
        VesselCall::factory()->create(['vessel_id' => $this->jalan->id, 'voyage' => '649N', 'eta' => '2026-12-18']);
        VesselCall::factory()->create(['vessel_id' => Vessel::factory()->create(['name' => 'MSC ROMANE'])->id, 'voyage' => 'FA548R', 'eta' => '2026-12-20']);

        Livewire::test(VesselCallsTable::class)
            ->set('search', 'jalan')
            ->assertSeeText('649N')
            ->assertDontSeeText('FA548R');

        Livewire::test(VesselCallsTable::class)
            ->set('search', 'FA548')
            ->assertSeeText('MSC ROMANE')
            ->assertDontSeeText('MAERSK JALAN');
    }

    public function test_a_call_is_created_with_its_voyage_normalized(): void
    {
        Livewire::test(CreateModal::class)
            ->set('form.openModal', true)
            ->set('form.vesselId', $this->jalan->id)
            ->set('form.voyage', ' 649 n ')
            ->set('form.eta', '2026-12-18')
            ->call('save')
            ->assertHasNoErrors()
            ->assertSet('form.openModal', false)
            ->assertDispatched('toast', icon: 'success', title: 'Anuncio de nave creado')
            ->assertDispatched('refreshDatatable');

        $call = VesselCall::query()->sole();

        $this->assertSame([$this->jalan->id, '649N', '2026-12-18'], [$call->vessel_id, $call->voyage, $call->eta?->toDateString()]);
    }

    public function test_the_fields_of_a_call_are_validated_and_the_voyage_does_not_repeat_for_the_same_vessel(): void
    {
        $this->app->setLocale('es');

        VesselCall::factory()->create(['vessel_id' => $this->jalan->id, 'voyage' => '649N']);
        $deactivated = Vessel::factory()->trashed()->create();

        Livewire::test(CreateModal::class)
            ->call('save')
            ->assertHasErrors(['form.vesselId' => 'required', 'form.voyage' => 'required']);

        Livewire::test(CreateModal::class)
            ->set('form.vesselId', $this->jalan->id)
            ->set('form.voyage', '649 N')
            ->set('form.eta', '18/12/2026')
            ->call('save')
            ->assertHasErrors(['form.voyage' => 'unique', 'form.eta' => 'date_format'])
            ->assertSeeText('Esta nave ya tiene un anuncio con ese viaje.');

        Livewire::test(CreateModal::class)
            ->set('form.vesselId', $deactivated->id)
            ->set('form.voyage', '649N')
            ->call('save')
            ->assertHasErrors(['form.vesselId' => 'exists']);

        Livewire::test(CreateModal::class)
            ->set('form.vesselId', Vessel::factory()->create()->id)
            ->set('form.voyage', '649N')
            ->call('save')
            ->assertHasNoErrors();

        $this->assertSame(2, VesselCall::query()->count());
    }

    public function test_the_voyage_and_the_eta_of_a_call_are_edited_but_not_its_vessel(): void
    {
        $call = VesselCall::factory()->withoutEta()->create(['vessel_id' => $this->jalan->id, 'voyage' => '649N']);
        $other = Vessel::factory()->create();

        Livewire::test(EditModal::class)
            ->dispatch('edit-vessel-call', vesselCallId: $call->id)
            ->assertSet('form.openModal', true)
            ->assertSet('form.vesselName', 'MAERSK JALAN')
            ->assertSet('form.eta', '')
            ->set('form.vesselId', $other->id)
            ->set('form.voyage', '650n')
            ->set('form.eta', '2026-12-25')
            ->call('save')
            ->assertHasNoErrors()
            ->assertDispatched('toast', icon: 'success', title: 'Anuncio de nave actualizado');

        $call->refresh();

        $this->assertSame([$this->jalan->id, '650N', '2026-12-25'], [$call->vessel_id, $call->voyage, $call->eta?->toDateString()]);
    }

    public function test_only_a_call_without_certifications_is_deleted(): void
    {
        $empty = VesselCall::factory()->create(['vessel_id' => $this->jalan->id, 'voyage' => '649N']);
        $used = VesselCall::factory()->create(['vessel_id' => $this->jalan->id, 'voyage' => '650N']);
        Certification::factory()->create(['vessel_call_id' => $used->id]);

        Livewire::test(VesselCallsTable::class)
            ->call('delete', $used->id)
            ->assertDispatched('toast', icon: 'warning', title: 'No se puede eliminar')
            ->call('delete', $empty->id)
            ->assertDispatched('toast', icon: 'success', title: 'Anuncio de nave eliminado');

        $this->assertModelMissing($empty);
        $this->assertModelExists($used);
    }

    public function test_the_vessel_select_offers_the_active_vessels_and_a_vessel_created_with_agregar_is_announced(): void
    {
        Vessel::factory()->trashed()->create(['name' => 'MAERSK KINLOSS']);

        $this->postJson(route('intranet.vessels.options'), ['search' => 'maersk'])
            ->assertOk()
            ->assertJsonCount(1)
            ->assertJsonPath('0.name', 'MAERSK JALAN');

        Livewire::test(VesselCreateModal::class)
            ->set('form.name', 'MSC ROMANE')
            ->call('save')
            ->assertDispatched('vessel-created', vesselId: Vessel::query()->where('name', 'MSC ROMANE')->value('id'));
    }

    public function test_the_detail_of_a_certification_shows_the_vessel_the_voyage_and_the_eta_of_its_call(): void
    {
        $call = VesselCall::factory()->create(['vessel_id' => $this->jalan->id, 'voyage' => '643N', 'eta' => '2026-10-23']);
        $linked = Certification::factory()->create(['vessel_call_id' => $call->id]);

        $this->get(route('intranet.certifications.show', $linked))
            ->assertOk()
            ->assertSeeInOrder(['Nave y viaje', 'MAERSK JALAN · 643N', 'ETA', '23/10/2026']);
    }
}
