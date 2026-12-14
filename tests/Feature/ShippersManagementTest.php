<?php

namespace Tests\Feature;

use App\Enums\Permission;
use App\Livewire\Shippers\CreateModal;
use App\Livewire\Shippers\EditModal;
use App\Livewire\Tables\ShippersTable;
use App\Models\Identity;
use App\Models\Shipper;
use App\Models\User;
use Database\Seeders\IdentitySeeder;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\Http;
use Livewire\Features\SupportLockedProperties\CannotUpdateLockedPropertyException;
use Livewire\Livewire;
use Tests\TestCase;

class ShippersManagementTest extends TestCase
{
    use RefreshDatabase;

    private const string RUC_URL = 'https://lookup.test/ruc';

    protected function setUp(): void
    {
        parent::setUp();

        $this->seed(IdentitySeeder::class);
        $this->actingAs(User::factory()->withAllPermissions()->create());
        $this->app->setLocale('es');

        config([
            'services.sunat.ruc_url' => self::RUC_URL,
            'services.sunat.dni_url' => 'https://lookup.test/dni',
            'services.sunat.token' => 'test-token',
        ]);
        Http::preventStrayRequests();
    }

    public function test_guests_cannot_open_the_screen(): void
    {
        auth()->logout();

        $this->get(route('intranet.shippers.index'))->assertRedirect(route('login'));
    }

    public function test_the_menu_leads_to_the_list_with_active_and_deactivated_shippers(): void
    {
        Shipper::factory()->create(['document_number' => '20000000011', 'business_name' => 'Transportes Activos', 'phone' => null]);
        Shipper::factory()->trashed()->create(['business_name' => 'Transportes Cerrados']);

        $this->get(route('intranet.shippers.index'))
            ->assertOk()
            ->assertSeeInOrder(['Maestros', 'Terceros', 'Proveedores', 'Clientes', 'Embarcadores', 'Trabajadores'])
            ->assertSee(route('intranet.shippers.index'))
            ->assertSeeText('20000000011')
            ->assertSeeText('Transportes Activos')
            ->assertSeeText('Transportes Cerrados')
            ->assertSeeText('Desactivado');
    }

    public function test_the_list_is_ordered_by_business_name_and_filters_by_search_and_status(): void
    {
        Shipper::factory()->create(['document_number' => '20000000002', 'business_name' => 'Zeta Cargo']);
        $alfa = Shipper::factory()->create(['document_number' => '20000000001', 'business_name' => 'Alfa Transportes']);
        Shipper::factory()->trashed()->create(['document_number' => '20999999999', 'business_name' => 'Media Inactiva']);

        Livewire::test(ShippersTable::class)
            ->assertSeeInOrder(['Alfa Transportes', 'Media Inactiva', 'Zeta Cargo'])
            ->assertSeeHtml("id: {$alfa->id},");

        Livewire::test(ShippersTable::class)
            ->set('search', 'Zeta')
            ->assertSeeText('Zeta Cargo')
            ->assertDontSeeText('Alfa Transportes');

        Livewire::test(ShippersTable::class)
            ->set('search', '20999999999')
            ->assertSeeText('Media Inactiva')
            ->assertDontSeeText('Alfa Transportes');

        Livewire::test(ShippersTable::class)
            ->set('filterComponents.status', 'inactive')
            ->assertSeeText('Media Inactiva')
            ->assertDontSeeText('Zeta Cargo');
    }

    public function test_the_list_shows_the_email_and_the_phone_or_a_dash(): void
    {
        Shipper::factory()->create(['business_name' => 'Con Contacto', 'email' => 'despachos@ejemplo.test', 'phone' => '012345678']);
        Shipper::factory()->create(['business_name' => 'Sin Contacto', 'email' => null, 'phone' => null]);

        Livewire::test(ShippersTable::class)
            ->assertSeeInOrder(['Correo', 'Teléfono', 'Con Contacto', 'despachos@ejemplo.test', '012345678', 'Sin Contacto', '—', '—']);
    }

    public function test_the_screen_and_its_actions_follow_the_permissions_of_the_role(): void
    {
        $shipper = Shipper::factory()->create();

        foreach (['admin', 'supervisor'] as $key) {
            $this->actingAs(User::factory()->withRole($key)->create())
                ->get(route('intranet.shippers.index'))
                ->assertOk()
                ->assertSeeText('Nuevo embarcador');
        }

        $warehouse = User::factory()->withRole('warehouse')->create();

        $this->actingAs($warehouse)->get(route('intranet.shippers.index'))->assertForbidden();
        Livewire::actingAs($warehouse)->test(CreateModal::class)->assertForbidden();

        $editor = User::factory()->withPermissions(Permission::ShippersManage)->create();

        $this->actingAs($editor)
            ->get(route('intranet.shippers.index'))
            ->assertOk()
            ->assertSeeHtml('title="Editar"')
            ->assertDontSeeHtml('title="Desactivar"');
        Livewire::actingAs($editor)->test(ShippersTable::class)->call('deactivate', $shipper->id)->assertForbidden();
        $this->assertNotSoftDeleted($shipper);
    }

    public function test_a_shipper_is_created_with_its_ruc_and_its_optional_data(): void
    {
        Livewire::test(CreateModal::class)
            ->set('form.openModal', true)
            ->set('form.documentNumber', ' 20123456789 ')
            ->set('form.businessName', 'Transportes del Sur S.A.C.')
            ->set('form.address', 'Av. Ejemplo 123')
            ->set('form.email', 'flota@transportes.test')
            ->set('form.phone', '987654321')
            ->call('save')
            ->assertHasNoErrors()
            ->assertSet('form.openModal', false)
            ->assertDispatched('toast', icon: 'success', title: 'Embarcador creado')
            ->assertDispatched('refreshDatatable');

        $this->assertDatabaseHas('shippers', [
            'identity_id' => Identity::RUC,
            'document_number' => '20123456789',
            'business_name' => 'Transportes del Sur S.A.C.',
            'address' => 'Av. Ejemplo 123',
            'email' => 'flota@transportes.test',
            'phone' => '987654321',
        ]);
    }

    public function test_the_optional_data_is_stored_empty_when_left_blank(): void
    {
        Livewire::test(CreateModal::class)
            ->set('form.documentNumber', '20123456789')
            ->set('form.businessName', 'Transportes Mínimos')
            ->call('save')
            ->assertHasNoErrors();

        $this->assertDatabaseHas('shippers', ['document_number' => '20123456789', 'address' => null, 'email' => null, 'phone' => null]);
    }

    public function test_the_document_type_cannot_be_changed_from_ruc(): void
    {
        $this->expectException(CannotUpdateLockedPropertyException::class);

        Livewire::test(CreateModal::class)->set('form.identityId', Identity::DNI);
    }

    public function test_the_fields_of_a_shipper_are_validated(): void
    {
        Livewire::test(CreateModal::class)
            ->call('save')
            ->assertHasErrors(['form.documentNumber' => 'required', 'form.businessName' => 'required'])
            ->assertNotDispatched('toast');

        Livewire::test(CreateModal::class)
            ->set('form.documentNumber', '12345678')
            ->set('form.businessName', 'Embarcador')
            ->set('form.email', 'no-es-correo')
            ->call('save')
            ->assertHasErrors(['form.documentNumber' => 'digits', 'form.email' => 'email']);

        $this->assertDatabaseCount('shippers', 0);
    }

    public function test_a_ruc_cannot_be_repeated_even_if_the_other_shipper_is_deactivated(): void
    {
        Shipper::factory()->trashed()->create(['document_number' => '20123456789']);

        Livewire::test(CreateModal::class)
            ->set('form.documentNumber', '20123456789')
            ->set('form.businessName', 'Otro Embarcador')
            ->call('save')
            ->assertHasErrors(['form.documentNumber' => 'unique'])
            ->assertSeeText('Ya existe un embarcador con este RUC, aunque esté desactivado.');

        $this->assertDatabaseMissing('shippers', ['business_name' => 'Otro Embarcador']);
    }

    public function test_a_shipper_can_be_edited_even_if_it_is_deactivated(): void
    {
        $shipper = Shipper::factory()->trashed()->create(['business_name' => 'Nombre Anterior']);

        Livewire::test(EditModal::class)
            ->dispatch('edit-shipper', shipperId: $shipper->id)
            ->assertSet('form.openModal', true)
            ->assertSet('form.businessName', 'Nombre Anterior')
            ->set('form.businessName', 'Nombre Nuevo')
            ->set('form.phone', '')
            ->call('save')
            ->assertHasNoErrors()
            ->assertSet('form.openModal', false)
            ->assertDispatched('toast', icon: 'success', title: 'Embarcador actualizado');

        $shipper->refresh();

        $this->assertSame('Nombre Nuevo', $shipper->business_name);
        $this->assertNull($shipper->phone);
        $this->assertTrue($shipper->trashed());
    }

    public function test_a_shipper_can_be_deactivated_and_reactivated(): void
    {
        $shipper = Shipper::factory()->create();

        Livewire::test(ShippersTable::class)
            ->call('deactivate', $shipper->id)
            ->assertDispatched('toast', icon: 'success', title: 'Embarcador desactivado');

        $this->assertSoftDeleted($shipper);

        Livewire::test(ShippersTable::class)
            ->call('reactivate', $shipper->id)
            ->assertDispatched('toast', icon: 'success', title: 'Embarcador reactivado');

        $this->assertNotSoftDeleted($shipper);
    }

    public function test_a_found_ruc_fills_the_business_name_and_the_address(): void
    {
        Http::fake([self::RUC_URL.'*' => Http::response([
            'razon_social' => 'TRANSPORTES DEL SUR S.A.C.',
            'direccion' => 'AV. EJEMPLO 123',
        ])]);

        Livewire::test(CreateModal::class)
            ->set('form.documentNumber', '20123456789')
            ->call('lookup')
            ->assertHasNoErrors()
            ->assertSet('form.lookupStatus', 'found')
            ->assertSet('form.businessName', 'TRANSPORTES DEL SUR S.A.C.')
            ->assertSet('form.address', 'AV. EJEMPLO 123')
            ->set('form.businessName', 'Transportes del Sur')
            ->call('save')
            ->assertHasNoErrors();

        $this->assertDatabaseHas('shippers', ['document_number' => '20123456789', 'business_name' => 'Transportes del Sur']);
    }

    public function test_a_ruc_not_found_or_a_service_down_lets_the_data_be_filled_by_hand(): void
    {
        Http::fakeSequence(self::RUC_URL.'*')
            ->push(['message' => 'ruc no valido'], 422)
            ->push('', 500);

        Livewire::test(CreateModal::class)
            ->set('form.documentNumber', '20123456789')
            ->call('lookup')
            ->assertSet('form.lookupStatus', 'not_found')
            ->set('form.documentNumber', '20999999999')
            ->call('lookup')
            ->assertSet('form.lookupStatus', 'unavailable')
            ->set('form.businessName', 'Llenado a Mano')
            ->call('save')
            ->assertHasNoErrors();

        $this->assertDatabaseHas('shippers', ['document_number' => '20999999999', 'business_name' => 'Llenado a Mano']);
    }

    public function test_a_ruc_with_a_wrong_format_is_not_looked_up(): void
    {
        Http::fake();

        Livewire::test(CreateModal::class)
            ->set('form.documentNumber', '2012345')
            ->call('lookup')
            ->assertHasErrors(['form.documentNumber' => 'digits'])
            ->assertSeeText('El RUC debe tener 11 dígitos.')
            ->assertSet('form.lookupStatus', null);

        Http::assertNothingSent();
    }

    public function test_editing_only_looks_up_the_ruc_again_when_it_changes(): void
    {
        Http::fake([self::RUC_URL.'*' => Http::response(['razon_social' => 'NUEVA RAZON SOCIAL'])]);
        $shipper = Shipper::factory()->create(['document_number' => '20123456789', 'business_name' => 'Razón Guardada']);

        Livewire::test(EditModal::class)
            ->dispatch('edit-shipper', shipperId: $shipper->id)
            ->call('lookup')
            ->assertSet('form.businessName', 'Razón Guardada')
            ->assertSet('form.lookupStatus', null)
            ->set('form.documentNumber', '20999999999')
            ->call('lookup')
            ->assertSet('form.businessName', 'NUEVA RAZON SOCIAL');

        Http::assertSentCount(1);
    }
}
