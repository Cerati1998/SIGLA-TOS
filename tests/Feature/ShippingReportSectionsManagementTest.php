<?php

namespace Tests\Feature;

use App\Enums\Permission;
use App\Livewire\ShippingReportSections\CreateModal;
use App\Livewire\ShippingReportSections\EditModal;
use App\Livewire\ShippingReportSections\OrderModal;
use App\Livewire\Tables\ShippingReportSectionsTable;
use App\Models\SecurityDeviceType;
use App\Models\ShippingReportSection;
use App\Models\User;
use Database\Seeders\SecurityDeviceTypeSeeder;
use Database\Seeders\ShippingReportSectionSeeder;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Livewire\Livewire;
use Tests\TestCase;

class ShippingReportSectionsManagementTest extends TestCase
{
    use RefreshDatabase;

    private SecurityDeviceType $tape;

    protected function setUp(): void
    {
        parent::setUp();

        $this->actingAs(User::factory()->withAllPermissions()->create());
        $this->tape = SecurityDeviceType::factory()->create(['name' => 'Cinta de inspección']);
    }

    public function test_the_seeder_loads_the_19_sections_in_their_order_without_repeating_them(): void
    {
        $this->seed(SecurityDeviceTypeSeeder::class);
        ShippingReportSection::factory()->trashed()->create(['name' => 'Interior Centro']);

        $this->seed(ShippingReportSectionSeeder::class);
        $this->seed(ShippingReportSectionSeeder::class);

        $this->assertSame(19, ShippingReportSection::withTrashed()->count());
        $active = ShippingReportSection::query()->with('securityDeviceType')->orderBy('sort_order')->get();
        $this->assertSame(range(1, 18), $active->pluck('sort_order')->all());
        $this->assertSame(['Damper1 Superior', 'Cinta de inspección'], [$active->first()?->name, $active->first()?->securityDeviceType->name]);
        $this->assertSame(['Precinto Retorno Full Candado', 'Sello botella'], [$active->last()?->name, $active->last()?->securityDeviceType->name]);
        $this->assertSoftDeleted('shipping_report_sections', ['name' => 'Interior Centro']);
    }

    public function test_only_the_roles_with_its_permission_open_the_screen(): void
    {
        $this->actingAs(User::factory()->withPermissions(Permission::CertificationSectionsManage)->create())
            ->get(route('intranet.shipping-report-sections.index'))
            ->assertForbidden();

        Livewire::test(CreateModal::class)->assertForbidden();
    }

    public function test_the_secciones_menu_leads_to_the_list_in_its_order_with_the_deactivated_ones_last(): void
    {
        ShippingReportSection::factory()->trashed()->create(['name' => 'Precinto Aduana']);
        ShippingReportSection::factory()->create(['name' => 'Damper1 Superior', 'security_device_type_id' => $this->tape->id]);
        ShippingReportSection::factory()->create(['name' => 'Damper1 Inferior', 'security_device_type_id' => $this->tape->id]);

        $this->get(route('intranet.shipping-report-sections.index'))
            ->assertOk()
            ->assertSeeInOrder(['Maestros', 'Secciones', 'Certificación', 'Reporte naviera'])
            ->assertSee(route('intranet.shipping-report-sections.index'))
            ->assertSee(route('intranet.certification-sections.index'));

        Livewire::test(ShippingReportSectionsTable::class)
            ->assertSeeInOrder(['Damper1 Superior', 'Cinta de inspección', 'Activa', 'Damper1 Inferior', 'Precinto Aduana', 'Desactivada']);
    }

    public function test_the_list_is_searched_by_name_and_filtered_by_type_and_status(): void
    {
        $seal = SecurityDeviceType::factory()->create(['name' => 'Sello botella']);
        ShippingReportSection::factory()->create(['name' => 'Damper1 Superior', 'security_device_type_id' => $this->tape->id]);
        ShippingReportSection::factory()->create(['name' => 'Precinto Vacio candado', 'security_device_type_id' => $seal->id]);
        ShippingReportSection::factory()->trashed()->create(['name' => 'Precinto Aduana', 'security_device_type_id' => $seal->id]);

        Livewire::test(ShippingReportSectionsTable::class)
            ->set('search', 'damper')
            ->assertSeeText('Damper1 Superior')
            ->assertDontSeeText('Precinto Vacio candado');

        Livewire::test(ShippingReportSectionsTable::class)
            ->set('filterComponents.type', (string) $seal->id)
            ->set('filterComponents.status', 'active')
            ->assertSeeText('Precinto Vacio candado')
            ->assertDontSeeText('Damper1 Superior')
            ->assertDontSeeText('Precinto Aduana');
    }

    public function test_a_section_is_created_at_the_end_of_the_order(): void
    {
        ShippingReportSection::factory()->create(['name' => 'Damper1 Superior']);

        Livewire::test(CreateModal::class)
            ->set('form.openModal', true)
            ->set('form.name', ' Damper1 Inferior ')
            ->set('form.securityDeviceTypeId', $this->tape->id)
            ->call('save')
            ->assertHasNoErrors()
            ->assertSet('form.openModal', false)
            ->assertDispatched('toast', icon: 'success', title: 'Sección creada')
            ->assertDispatched('refreshDatatable');

        $this->assertDatabaseHas('shipping_report_sections', ['name' => 'Damper1 Inferior', 'security_device_type_id' => $this->tape->id, 'sort_order' => 2]);
    }

    public function test_the_name_and_an_active_type_are_required_and_the_name_does_not_repeat_even_if_deactivated(): void
    {
        $this->app->setLocale('es');

        ShippingReportSection::factory()->trashed()->create(['name' => 'Precinto Aduana']);
        $deactivatedType = SecurityDeviceType::factory()->create(['deleted_at' => now()]);

        Livewire::test(CreateModal::class)
            ->call('save')
            ->assertHasErrors(['form.name' => 'required', 'form.securityDeviceTypeId' => 'required'])
            ->assertSeeText('El campo tipo de dispositivo es obligatorio.');

        Livewire::test(CreateModal::class)
            ->set('form.name', 'Precinto Aduana')
            ->set('form.securityDeviceTypeId', $deactivatedType->id)
            ->call('save')
            ->assertHasErrors(['form.name' => 'unique', 'form.securityDeviceTypeId' => 'exists']);

        $this->assertSame(1, ShippingReportSection::withTrashed()->count());
    }

    public function test_a_section_is_edited_and_keeps_its_type_even_if_the_type_was_deactivated(): void
    {
        $section = ShippingReportSection::factory()->create(['name' => 'Damper1 Superior', 'security_device_type_id' => $this->tape->id]);
        $this->tape->delete();

        Livewire::test(EditModal::class)
            ->dispatch('edit-shipping-report-section', shippingReportSectionId: $section->id)
            ->assertSet('form.openModal', true)
            ->assertSet('form.securityDeviceTypeId', $this->tape->id)
            ->set('form.name', 'Damper 1 Superior')
            ->call('save')
            ->assertHasNoErrors()
            ->assertDispatched('toast', icon: 'success', title: 'Sección actualizada');

        $this->assertSame(['Damper 1 Superior', $this->tape->id], [$section->refresh()->name, $section->security_device_type_id]);
    }

    public function test_the_order_changes_by_dragging_or_moving_up_and_down(): void
    {
        [$first, $second, $third] = ShippingReportSection::factory()->count(3)->sequence(
            ['name' => 'SELLO DE NAVIERA (CBP)'], ['name' => 'SELLO DE NAVIERA (GWF)'], ['name' => 'CINTA EMPTY (PNB)'],
        )->create()->all();

        Livewire::test(OrderModal::class)
            ->call('sort', $third->id, 0)
            ->assertDispatched('refreshDatatable');

        $this->assertSame([2, 3, 1], [$first->refresh()->sort_order, $second->refresh()->sort_order, $third->refresh()->sort_order]);

        Livewire::test(OrderModal::class)->call('move', $second->id, -1);

        $this->assertSame([3, 2, 1], [$first->refresh()->sort_order, $second->refresh()->sort_order, $third->refresh()->sort_order]);
    }

    public function test_a_deactivated_section_leaves_the_order_and_a_reactivated_one_goes_to_the_end(): void
    {
        [$first, $second, $third] = ShippingReportSection::factory()->count(3)->create()->all();

        Livewire::test(ShippingReportSectionsTable::class)
            ->call('deactivate', $first->id)
            ->assertDispatched('toast', icon: 'success', title: 'Sección desactivada');

        $this->assertSoftDeleted($first);
        $this->assertSame([null, 1, 2], [$first->refresh()->sort_order, $second->refresh()->sort_order, $third->refresh()->sort_order]);

        Livewire::test(ShippingReportSectionsTable::class)
            ->call('reactivate', $first->id)
            ->assertDispatched('toast', icon: 'success', title: 'Sección reactivada');

        $this->assertSame([3, 1, 2], [$first->refresh()->sort_order, $second->refresh()->sort_order, $third->refresh()->sort_order]);
        $this->assertNotSoftDeleted($first);
    }

    public function test_deactivating_needs_its_own_permission(): void
    {
        $section = ShippingReportSection::factory()->create();

        Livewire::actingAs(User::factory()->withPermissions(Permission::ShippingReportSectionsManage)->create())
            ->test(ShippingReportSectionsTable::class)
            ->assertDontSeeHtml('title="Desactivar"')
            ->call('deactivate', $section->id)
            ->assertForbidden();

        $this->assertNotSoftDeleted($section);
    }
}
