<?php

namespace Tests\Feature;

use App\Enums\Permission;
use App\Livewire\Tables\KitsTable;
use App\Models\Branch;
use App\Models\Certification;
use App\Models\Checkpoint;
use App\Models\Company;
use App\Models\Kit;
use App\Models\User;
use App\Models\YardZone;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Livewire\Livewire;
use Tests\TestCase;

class BranchSessionTest extends TestCase
{
    use RefreshDatabase;

    private Branch $paita;

    private Branch $callao;

    private User $admin;

    protected function setUp(): void
    {
        parent::setUp();

        $company = Company::factory()->create(['trade_name' => 'Macromar Logistics']);
        $this->paita = Branch::factory()->create(['company_id' => $company->id, 'name' => 'Depot Paita - Macromar', 'code' => 'PAI']);
        $this->callao = Branch::factory()->create(['company_id' => $company->id, 'name' => 'Depot Callao', 'code' => 'CAL']);
        $this->admin = User::factory()->withAllPermissions()->create(['branch_id' => $this->paita->id]);
    }

    public function test_the_admin_chooses_another_branch_from_the_profile_menu_and_works_in_it(): void
    {
        Branch::factory()->trashed()->create(['company_id' => $this->paita->company_id, 'name' => 'Sucursal Cerrada']);

        $this->actingAs($this->admin)
            ->get(route('intranet.dashboard'))
            ->assertOk()
            ->assertSeeInOrder(['Sucursal: Depot Paita - Macromar', 'Perfil', 'Cambiar sucursal', 'Cerrar sesión'])
            ->assertSee(route('intranet.branches.choose'));
        $this->get(route('intranet.branches.choose'))
            ->assertOk()
            ->assertSeeText('¿Con qué sucursal deseas trabajar?')
            ->assertSeeInOrder(['Depot Callao', 'Depot Paita - Macromar', 'Actual'])
            ->assertDontSeeText('Sucursal Cerrada');
        $this->post(route('intranet.branches.switch', $this->callao))
            ->assertRedirect(route('intranet.dashboard'))
            ->assertSessionHas('toast.text', 'Ahora trabajas en Depot Callao.')
            ->assertSessionHas('branch', ['id' => $this->callao->id, 'name' => 'Depot Callao']);

        $this->assertSame($this->paita->id, $this->admin->fresh()->branch_id);
        $this->assertSame($this->callao->id, Kit::factory()->create()->branch_id);
    }

    public function test_a_deactivated_branch_cannot_be_chosen(): void
    {
        $closed = Branch::factory()->trashed()->create();

        $this->actingAs($this->admin)->post(route('intranet.branches.switch', $closed))->assertNotFound();
    }

    public function test_without_the_permission_the_option_is_hidden_and_the_screen_refused(): void
    {
        $inspector = User::factory()->withPermissions(Permission::DashboardView)->create(['branch_id' => $this->paita->id]);

        $this->actingAs($inspector)
            ->get(route('intranet.dashboard'))
            ->assertOk()
            ->assertSeeText('Sucursal: Depot Paita - Macromar')
            ->assertDontSeeText('Cambiar sucursal');
        $this->get(route('intranet.branches.choose'))->assertForbidden();
        $this->post(route('intranet.branches.switch', $this->callao))->assertForbidden();
        $this->assertSame($this->paita->id, session('branch.id'));
    }

    public function test_lists_and_routes_only_find_the_records_of_the_branch_of_the_session(): void
    {
        $this->actingAs($this->admin);
        $paitaKit = Kit::factory()->create(['pouch_code' => 'KIT-PAITA']);
        $callaoKit = Kit::factory()->create(['branch_id' => $this->callao->id, 'pouch_code' => 'KIT-CALLAO']);
        $callaoCertification = Certification::factory()->create(['branch_id' => $this->callao->id]);

        Livewire::test(KitsTable::class)
            ->assertSeeText('KIT-PAITA')
            ->assertDontSeeText('KIT-CALLAO');
        $this->get(route('intranet.certifications.show', $callaoCertification))->assertNotFound();

        $this->assertSame($this->paita->id, $paitaKit->branch_id);
        $this->assertNull(Kit::query()->find($callaoKit->id));
    }

    public function test_without_a_session_a_record_takes_the_branch_it_comes_from(): void
    {
        $certification = Certification::factory()->create(['yard_zone_id' => YardZone::factory()->create(['branch_id' => $this->callao->id])->id, 'branch_id' => null]);

        $checkpoint = Checkpoint::factory()->create(['certification_id' => $certification->id, 'branch_id' => null]);

        $this->assertSame($this->callao->id, $certification->branch_id);
        $this->assertSame($this->callao->id, $checkpoint->branch_id);
    }
}
