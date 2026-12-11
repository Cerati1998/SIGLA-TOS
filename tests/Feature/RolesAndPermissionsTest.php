<?php

namespace Tests\Feature;

use App\Enums\Permission;
use App\Livewire\Roles\RoleEditor;
use App\Livewire\Tables\CertificationsTable;
use App\Livewire\Tables\ProvidersTable;
use App\Livewire\Tables\RolesTable;
use App\Livewire\Tables\UsersTable;
use App\Livewire\Users\CreateModal;
use App\Livewire\Users\EditModal;
use App\Models\Certification;
use App\Models\Identity;
use App\Models\Provider;
use App\Models\Role;
use App\Models\User;
use Database\Seeders\RolesAndPermissionsSeeder;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Livewire\Livewire;
use Tests\TestCase;

class RolesAndPermissionsTest extends TestCase
{
    use RefreshDatabase;

    /**
     * Get one of the base roles by its key.
     */
    private function role(string $key): Role
    {
        return Role::query()->where('key', $key)->firstOrFail();
    }

    public function test_the_base_roles_start_with_the_permissions_of_the_table(): void
    {
        $counts = Role::query()->withCount('permissions')->pluck('permissions_count', 'key')->all();

        $this->assertSame(['admin' => 59, 'supervisor' => 46, 'warehouse' => 25, 'certified_inspector' => 8, 'checkpoint_inspector' => 3], $counts);
        $this->assertFalse($this->role('admin')->hasPermissionTo(Permission::CertificationsStart->value));
        $this->assertTrue($this->role('supervisor')->hasPermissionTo(Permission::ProvidersManage->value));
        $this->assertFalse($this->role('supervisor')->hasPermissionTo(Permission::ProvidersDeactivate->value));
    }

    public function test_the_seeder_does_not_overwrite_the_permissions_the_admin_changed(): void
    {
        $this->role('warehouse')->revokePermissionTo(Permission::KitsCreate->value);

        app(RolesAndPermissionsSeeder::class)->run();

        $this->assertFalse($this->role('warehouse')->fresh()->hasPermissionTo(Permission::KitsCreate->value));
    }

    public function test_the_admin_users_of_the_seeder_get_the_admin_role_when_they_have_none(): void
    {
        $admin = User::factory()->create(['email' => 'admin@example.com']);
        $other = User::factory()->create();

        RolesAndPermissionsSeeder::giveAdminRoleTo(['admin@example.com']);

        $this->assertTrue($admin->fresh()->hasRole($this->role('admin')));
        $this->assertTrue($other->fresh()->roles->isEmpty());
    }

    public function test_a_user_without_a_role_sees_only_the_dashboard(): void
    {
        $user = User::factory()->create();

        $this->actingAs($user)->get(route('intranet.dashboard'))
            ->assertOk()
            ->assertSeeText('Sin rol')
            ->assertDontSeeText('Usuarios')
            ->assertDontSeeText('Bodega');

        $this->actingAs($user)->get(route('intranet.providers.index'))
            ->assertForbidden()
            ->assertSeeText('No tienes permiso para ver esta página')
            ->assertSeeText('Ir al inicio');
    }

    public function test_the_menu_shows_only_the_options_of_the_role_and_hides_empty_groups(): void
    {
        $user = User::factory()->withRole('checkpoint_inspector')->create();

        $this->actingAs($user)->get(route('intranet.dashboard'))
            ->assertSeeText('Inspector checkpoint')
            ->assertSeeText('Registrar checkpoint')
            ->assertSeeText('Checkpoints')
            ->assertDontSeeText('Solicitudes de retiro')
            ->assertDontSeeText('Administración')
            ->assertDontSeeText('Maestros');
    }

    public function test_each_route_and_livewire_action_checks_the_permission_on_the_server(): void
    {
        $supervisor = User::factory()->withRole('supervisor')->create();
        $provider = Provider::factory()->create();

        $this->actingAs($supervisor)->get(route('intranet.providers.index'))->assertOk();
        $this->actingAs($supervisor)->get(route('intranet.company.edit'))->assertForbidden();

        Livewire::actingAs($supervisor)->test(ProvidersTable::class)
            ->assertDontSeeHtml('title="Desactivar"')
            ->call('deactivate', $provider->id)
            ->assertForbidden();

        Livewire::actingAs(User::factory()->withRole('warehouse')->create())->test(UsersTable::class)->assertForbidden();
    }

    public function test_the_admin_gives_and_changes_the_only_role_of_a_user(): void
    {
        $admin = User::factory()->withRole('admin')->create();

        Livewire::actingAs($admin)->test(CreateModal::class)
            ->set('form.identityId', Identity::factory()->create()->id)
            ->set('form.documentNumber', '45678912')
            ->set('form.name', 'Nuevo Usuario')
            ->set('form.email', 'nuevo@example.com')
            ->set('form.branchId', (string) $admin->branch_id)
            ->call('save')
            ->assertHasErrors(['form.roleId' => 'required'])
            ->set('form.roleId', (string) $this->role('warehouse')->id)
            ->call('save')
            ->assertHasNoErrors();

        $user = User::query()->where('email', 'nuevo@example.com')->firstOrFail();
        $this->assertSame(['Usuario de bodega'], $user->roles->pluck('name')->all());

        Livewire::actingAs($admin)->test(EditModal::class)
            ->call('edit', $user->id)
            ->assertSet('form.roleId', (string) $this->role('warehouse')->id)
            ->set('form.roleId', (string) $this->role('supervisor')->id)
            ->call('save')
            ->assertHasNoErrors();

        $this->assertSame(['Supervisor'], $user->fresh()->roles->pluck('name')->all());
    }

    public function test_the_users_list_shows_the_role_or_sin_rol(): void
    {
        $admin = User::factory()->withRole('admin')->create(['name' => 'Ana Admin']);
        User::factory()->create(['name' => 'Nora Nueva']);

        Livewire::actingAs($admin)->test(UsersTable::class)
            ->assertSeeText('Administrador')
            ->assertSeeText('Sin rol')
            ->set('filterComponents.role', 'none')
            ->assertSeeText('Nora Nueva')
            ->assertDontSeeText('Ana Admin');
    }

    public function test_the_admin_creates_a_role_with_its_permissions(): void
    {
        $admin = User::factory()->withRole('admin')->create();

        $this->actingAs($admin)->get(route('intranet.roles.index'))->assertOk()->assertSeeText('Inspector checkpoint');
        $this->actingAs($admin)->get(route('intranet.roles.create'))->assertOk()->assertSeeText('Bodega · Ingresos');

        Livewire::actingAs($admin)->test(RoleEditor::class)
            ->call('save')
            ->assertHasErrors(['form.name' => 'required'])
            ->set('form.name', 'Supervisor')
            ->call('save')
            ->assertHasErrors(['form.name' => 'unique'])
            ->set('form.name', 'Supervisor de bodega')
            ->set('form.permissions', [Permission::KitsView->value, Permission::DispatchesView->value])
            ->call('save')
            ->assertHasNoErrors()
            ->assertRedirect(route('intranet.roles.index'));

        $role = Role::query()->where('name', 'Supervisor de bodega')->firstOrFail();
        $this->assertEqualsCanonicalizing([Permission::KitsView->value, Permission::DispatchesView->value], $role->permissions->pluck('name')->all());
    }

    public function test_the_admin_role_always_keeps_the_permissions_to_manage_users_and_roles(): void
    {
        $admin = User::factory()->withRole('admin')->create();
        $adminRole = $this->role('admin');

        Livewire::actingAs($admin)->test(RoleEditor::class, ['role' => $adminRole])
            ->set('form.name', 'Administración general')
            ->set('form.permissions', [Permission::BranchesManage->value])
            ->call('save')
            ->assertHasNoErrors();

        $adminRole->refresh();
        $this->assertSame('Administración general', $adminRole->name);
        $this->assertEqualsCanonicalizing(
            [Permission::BranchesManage->value, Permission::UsersManage->value, Permission::RolesManage->value],
            $adminRole->permissions->pluck('name')->all(),
        );
    }

    public function test_a_role_is_deleted_only_when_no_user_has_it_and_never_the_admin_role(): void
    {
        $admin = User::factory()->withRole('admin')->create();
        User::factory()->withRole('supervisor')->create();
        $unused = Role::query()->create(['name' => 'Sin uso', 'guard_name' => 'web']);

        Livewire::actingAs($admin)->test(RolesTable::class)
            ->call('delete', $this->role('supervisor')->id)
            ->assertDispatched('toast', icon: 'warning', title: 'No se puede eliminar')
            ->call('delete', $this->role('admin')->id)
            ->assertDispatched('toast', icon: 'warning')
            ->call('delete', $unused->id)
            ->assertDispatched('toast', icon: 'success', title: 'Rol eliminado');

        $this->assertModelExists($this->role('supervisor'));
        $this->assertModelMissing($unused);
    }

    public function test_only_who_manages_roles_uses_the_roles_screen(): void
    {
        $supervisor = User::factory()->withRole('supervisor')->create();

        $this->actingAs($supervisor)->get(route('intranet.roles.index'))->assertForbidden();
        Livewire::actingAs($supervisor)->test(RoleEditor::class)->assertForbidden();
    }

    public function test_the_certified_inspector_sees_only_the_certifications_they_started(): void
    {
        $inspector = User::factory()->withRole('certified_inspector')->create();
        $own = Certification::factory()->create(['container' => 'OWNU1234567', 'certified_by' => $inspector->id]);
        $other = Certification::factory()->create(['container' => 'OTHU7654321']);

        Livewire::actingAs($inspector)->test(CertificationsTable::class)
            ->assertSeeText('OWNU1234567')
            ->assertDontSeeText('OTHU7654321');

        $this->actingAs($inspector)->get(route('intranet.certifications.list'))->assertSeeText('Ves solo las certificaciones que hiciste tú.');
        $this->actingAs($inspector)->get(route('intranet.certifications.show', $own))->assertOk();
        $this->actingAs($inspector)->get(route('intranet.certifications.show', $other))->assertForbidden();

        Livewire::actingAs(User::factory()->withRole('supervisor')->create())->test(CertificationsTable::class)
            ->assertSeeText('OWNU1234567')
            ->assertSeeText('OTHU7654321');
    }

    public function test_the_role_form_rejects_permissions_the_system_does_not_define(): void
    {
        $admin = User::factory()->withRole('admin')->create();

        Livewire::actingAs($admin)->test(RoleEditor::class)
            ->set('form.name', 'Inventado')
            ->set('form.permissions', ['roles.invent'])
            ->call('save')
            ->assertHasErrors(['form.permissions.0']);

        $this->assertNull(Role::query()->where('name', 'Inventado')->first());
    }
}
