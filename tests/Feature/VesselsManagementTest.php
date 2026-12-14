<?php

namespace Tests\Feature;

use App\Enums\Permission;
use App\Enums\VesselType;
use App\Livewire\Tables\VesselsTable;
use App\Livewire\Vessels\CreateModal;
use App\Livewire\Vessels\EditModal;
use App\Models\User;
use App\Models\Vessel;
use Database\Seeders\VesselSeeder;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Livewire\Livewire;
use Tests\TestCase;

class VesselsManagementTest extends TestCase
{
    use RefreshDatabase;

    protected function setUp(): void
    {
        parent::setUp();

        $this->actingAs(User::factory()->withAllPermissions()->create());
    }

    public function test_the_seeder_loads_the_vessels_of_sigla1_without_repeating_them(): void
    {
        Vessel::factory()->onlyName()->trashed()->create(['name' => 'OCEANA']);

        $this->seed(VesselSeeder::class);
        $this->seed(VesselSeeder::class);

        $this->assertSame(count(VesselSeeder::VESSELS), Vessel::withTrashed()->count());
        $this->assertDatabaseHas('vessels', ['name' => 'DEL MONTE PRIDE', 'type' => 'container', 'imo_number' => '9869693', 'call_sign' => 'V7A4893']);
        $this->assertDatabaseHas('vessels', ['name' => 'CS BEST', 'imo_number' => '9350989', 'call_sign' => '9350989']);
        $this->assertDatabaseMissing('vessels', ['name' => 'REGAL BAY']);
        $this->assertDatabaseMissing('vessels', ['name' => 'VENTA']);
        $this->assertSoftDeleted('vessels', ['name' => 'OCEANA', 'imo_number' => null]);
    }

    public function test_only_the_roles_with_its_permission_open_the_screen(): void
    {
        $this->actingAs(User::factory()->withPermissions(Permission::ClientsManage)->create())
            ->get(route('intranet.vessels.index'))
            ->assertForbidden();

        Livewire::test(CreateModal::class)->assertForbidden();

        auth()->logout();

        $this->get(route('intranet.vessels.index'))->assertRedirect(route('login'));
    }

    public function test_the_menu_leads_to_the_list_with_the_missing_data_as_a_dash(): void
    {
        Vessel::factory()->create(['name' => 'MAERSK JALAN', 'type' => VesselType::Container, 'imo_number' => '9784245', 'call_sign' => '9V2034']);
        Vessel::factory()->onlyName()->trashed()->create(['name' => 'MAERSK KINLOSS']);

        $this->get(route('intranet.vessels.index'))
            ->assertOk()
            ->assertSeeInOrder(['Maestros', 'Líneas navieras', 'Naves', 'Configuración'])
            ->assertSee(route('intranet.vessels.index'));

        Livewire::test(VesselsTable::class)
            ->assertSeeInOrder(['MAERSK JALAN', 'Container', '9784245', '9V2034', 'Activa', 'MAERSK KINLOSS', '—', '—', '—', 'Desactivada']);
    }

    public function test_the_list_is_searched_by_name_or_imo_number_and_filtered_by_status(): void
    {
        Vessel::factory()->create(['name' => 'MAERSK JALAN', 'imo_number' => '9784245']);
        Vessel::factory()->trashed()->create(['name' => 'STAR TRADER', 'imo_number' => '9306196']);

        Livewire::test(VesselsTable::class)
            ->set('search', '9306196')
            ->assertSeeText('STAR TRADER')
            ->assertDontSeeText('MAERSK JALAN');

        Livewire::test(VesselsTable::class)
            ->set('search', 'jalan')
            ->assertSeeText('MAERSK JALAN')
            ->assertDontSeeText('STAR TRADER');

        Livewire::test(VesselsTable::class)
            ->set('filterComponents.status', 'active')
            ->assertSeeText('MAERSK JALAN')
            ->assertDontSeeText('STAR TRADER');
    }

    public function test_a_vessel_is_created_with_its_name_and_call_sign_normalized(): void
    {
        Livewire::test(CreateModal::class)
            ->set('form.openModal', true)
            ->set('form.name', '  Maersk   Jalan ')
            ->set('form.type', 'container')
            ->set('form.imoNumber', '9784245')
            ->set('form.callSign', ' 9v2034 ')
            ->call('save')
            ->assertHasNoErrors()
            ->assertSet('form.openModal', false)
            ->assertDispatched('toast', icon: 'success', title: 'Nave creada')
            ->assertDispatched('refreshDatatable');

        $this->assertDatabaseHas('vessels', ['name' => 'MAERSK JALAN', 'type' => 'container', 'imo_number' => '9784245', 'call_sign' => '9V2034']);
    }

    public function test_a_vessel_is_created_with_only_its_name(): void
    {
        Livewire::test(CreateModal::class)
            ->set('form.name', 'Maersk Kinloss')
            ->call('save')
            ->assertHasNoErrors();

        $this->assertDatabaseHas('vessels', ['name' => 'MAERSK KINLOSS', 'type' => null, 'imo_number' => null, 'call_sign' => null]);
    }

    public function test_the_fields_of_a_vessel_are_validated(): void
    {
        $this->app->setLocale('es');

        Livewire::test(CreateModal::class)
            ->call('save')
            ->assertHasErrors(['form.name' => 'required'])
            ->assertSeeText('El campo nombre es obligatorio.');

        Livewire::test(CreateModal::class)
            ->set('form.name', 'MAERSK JALAN')
            ->set('form.type', 'ferry')
            ->set('form.imoNumber', '97842')
            ->set('form.callSign', '9V-20')
            ->call('save')
            ->assertHasErrors(['form.type', 'form.imoNumber' => 'digits', 'form.callSign' => 'alpha_num'])
            ->assertSeeText('El campo número IMO debe tener 7 dígitos.')
            ->assertSeeText('El campo call sign solo debe contener letras y números.');

        Livewire::test(CreateModal::class)
            ->set('form.name', 'MAERSK JALAN')
            ->set('form.callSign', 'ABCD1234')
            ->call('save')
            ->assertHasErrors(['form.callSign' => 'max']);

        $this->assertDatabaseCount('vessels', 0);
    }

    public function test_the_name_and_the_imo_number_do_not_repeat_even_if_the_other_vessel_is_deactivated(): void
    {
        $this->app->setLocale('es');

        Vessel::factory()->trashed()->create(['name' => 'MAERSK JALAN', 'imo_number' => '9784245']);

        Livewire::test(CreateModal::class)
            ->set('form.name', 'maersk  jalan')
            ->set('form.imoNumber', '9784245')
            ->call('save')
            ->assertHasErrors(['form.name' => 'unique', 'form.imoNumber' => 'unique'])
            ->assertSeeText('El valor de nombre ya está en uso.');

        $this->assertDatabaseCount('vessels', 1);
    }

    public function test_a_vessel_can_be_edited_even_if_it_is_deactivated(): void
    {
        $vessel = Vessel::factory()->onlyName()->trashed()->create(['name' => 'MAERSK JALAN']);

        Livewire::test(EditModal::class)
            ->dispatch('edit-vessel', vesselId: $vessel->id)
            ->assertSet('form.openModal', true)
            ->assertSet('form.name', 'MAERSK JALAN')
            ->assertSet('form.type', '')
            ->set('form.type', 'bulk')
            ->set('form.imoNumber', '9784245')
            ->set('form.callSign', 'vrij7')
            ->call('save')
            ->assertHasNoErrors()
            ->assertSet('form.openModal', false)
            ->assertDispatched('toast', icon: 'success', title: 'Nave actualizada');

        $vessel->refresh();

        $this->assertSame([VesselType::Bulk, '9784245', 'VRIJ7'], [$vessel->type, $vessel->imo_number, $vessel->call_sign]);
        $this->assertTrue($vessel->trashed());
    }

    public function test_a_vessel_keeps_its_own_name_and_imo_number_when_it_is_edited(): void
    {
        $vessel = Vessel::factory()->create(['name' => 'MAERSK JALAN', 'imo_number' => '9784245']);

        Livewire::test(EditModal::class)
            ->dispatch('edit-vessel', vesselId: $vessel->id)
            ->set('form.callSign', '')
            ->call('save')
            ->assertHasNoErrors();

        $this->assertNull($vessel->refresh()->call_sign);
    }

    public function test_a_vessel_can_be_deactivated_and_reactivated(): void
    {
        $vessel = Vessel::factory()->create();

        Livewire::test(VesselsTable::class)
            ->assertSeeHtml('title="Desactivar"')
            ->call('deactivate', $vessel->id)
            ->assertDispatched('toast', icon: 'success', title: 'Nave desactivada');

        $this->assertSoftDeleted($vessel);

        Livewire::test(VesselsTable::class)
            ->call('reactivate', $vessel->id)
            ->assertDispatched('toast', icon: 'success', title: 'Nave reactivada');

        $this->assertNotSoftDeleted($vessel);
    }

    public function test_deactivating_needs_its_own_permission(): void
    {
        $vessel = Vessel::factory()->create();

        Livewire::actingAs(User::factory()->withPermissions(Permission::VesselsManage)->create())
            ->test(VesselsTable::class)
            ->assertDontSeeHtml('title="Desactivar"')
            ->call('deactivate', $vessel->id)
            ->assertForbidden();

        $this->assertNotSoftDeleted($vessel);
    }
}
