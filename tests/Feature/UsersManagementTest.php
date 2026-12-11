<?php

namespace Tests\Feature;

use App\Livewire\Tables\UsersTable;
use App\Livewire\Users\CreateModal;
use App\Livewire\Users\EditModal;
use App\Models\Branch;
use App\Models\Identity;
use App\Models\Role;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Facades\Hash;
use Livewire\Features\SupportTesting\Testable;
use Livewire\Livewire;
use Tests\TestCase;

class UsersManagementTest extends TestCase
{
    use RefreshDatabase;

    private User $admin;

    protected function setUp(): void
    {
        parent::setUp();

        $this->admin = User::factory()->withAllPermissions()->create();
    }

    public function test_guests_cannot_enter_the_users_screen(): void
    {
        $this->get(route('intranet.users.index'))->assertRedirect(route('login'));
    }

    public function test_the_list_shows_active_and_deactivated_users_with_their_status(): void
    {
        User::factory()->withAllPermissions()->create(['name' => 'Ana Activa']);
        User::factory()->withAllPermissions()->trashed()->create(['name' => 'Dora Desactivada']);

        $this->actingAs($this->admin)
            ->get(route('intranet.users.index'))
            ->assertOk()
            ->assertSeeText('Ana Activa')
            ->assertSeeText('Dora Desactivada')
            ->assertSeeText('Activo')
            ->assertSeeText('Inactivo');
    }

    public function test_the_list_filters_by_search_and_status(): void
    {
        User::factory()->withAllPermissions()->create(['name' => 'Ana Activa', 'email' => 'ana@example.com']);
        User::factory()->withAllPermissions()->trashed()->create(['name' => 'Dora Desactivada', 'email' => 'dora@example.com']);

        $this->actingAs($this->admin);

        Livewire::test(UsersTable::class)
            ->set('search', 'dora@')
            ->assertSeeText('Dora Desactivada')
            ->assertDontSeeText('Ana Activa')
            ->set('search', '')
            ->set('filterComponents.status', 'active')
            ->assertSeeText('Ana Activa')
            ->assertDontSeeText('Dora Desactivada')
            ->set('filterComponents.status', 'inactive')
            ->assertSeeText('Dora Desactivada')
            ->assertDontSeeText('Ana Activa');
    }

    public function test_the_list_shows_the_branch_of_each_user_even_if_it_was_deactivated(): void
    {
        $activeBranch = Branch::factory()->create(['name' => 'Sucursal Activa']);
        $deactivatedBranch = Branch::factory()->trashed()->create(['name' => 'Sucursal Cerrada']);
        User::factory()->withAllPermissions()->create(['name' => 'Ana Activa', 'branch_id' => $activeBranch->id]);
        User::factory()->withAllPermissions()->trashed()->create(['name' => 'Dora Desactivada', 'branch_id' => $deactivatedBranch->id]);

        $this->actingAs($this->admin);

        Livewire::test(UsersTable::class)
            ->set('search', 'Ana')
            ->assertSeeHtmlInOrder(['Ana Activa', 'Sucursal Activa'])
            ->set('search', 'Dora')
            ->assertSeeHtmlInOrder(['Dora Desactivada', 'Sucursal Cerrada']);
    }

    public function test_the_list_filters_by_branch_even_if_it_was_deactivated(): void
    {
        $activeBranch = Branch::factory()->create();
        $deactivatedBranch = Branch::factory()->trashed()->create();
        User::factory()->withAllPermissions()->create(['name' => 'Ana Activa', 'branch_id' => $activeBranch->id]);
        User::factory()->withAllPermissions()->trashed()->create(['name' => 'Dora Desactivada', 'branch_id' => $deactivatedBranch->id]);

        $this->actingAs($this->admin);

        Livewire::test(UsersTable::class)
            ->set('filterComponents.branch', (string) $activeBranch->id)
            ->assertSeeText('Ana Activa')
            ->assertDontSeeText('Dora Desactivada')
            ->set('filterComponents.branch', (string) $deactivatedBranch->id)
            ->assertSeeText('Dora Desactivada')
            ->assertDontSeeText('Ana Activa');
    }

    public function test_the_status_and_branch_filters_work_together(): void
    {
        $branch = Branch::factory()->create();
        User::factory()->withAllPermissions()->create(['name' => 'Ana Activa', 'branch_id' => $branch->id]);
        User::factory()->withAllPermissions()->trashed()->create(['name' => 'Dora Desactivada', 'branch_id' => $branch->id]);

        $this->actingAs($this->admin);

        Livewire::test(UsersTable::class)
            ->set('filterComponents.branch', (string) $branch->id)
            ->set('filterComponents.status', 'active')
            ->assertSeeText('Ana Activa')
            ->assertDontSeeText('Dora Desactivada');
    }

    public function test_each_row_passes_its_user_to_the_actions(): void
    {
        $user = User::factory()->withAllPermissions()->create(['name' => "Ana O'Brien"]);

        $this->actingAs($this->admin);

        Livewire::test(UsersTable::class)
            ->assertSeeHtml('x-data="{ id: '.$user->id.', name: ')
            ->assertSeeHtml('title="Desactivar"');
    }

    public function test_a_user_is_created_with_a_random_password_that_is_shown_and_lets_them_log_in(): void
    {
        $identity = Identity::factory()->create();
        $branch = Branch::factory()->create();

        $this->actingAs($this->admin);

        $component = Livewire::test(CreateModal::class)
            ->set('form.openModal', true)
            ->set('form.name', 'Nuevo Usuario')
            ->set('form.email', 'nuevo@example.com')
            ->set('form.identityId', $identity->id)
            ->set('form.documentNumber', '12345678')
            ->set('form.branchId', (string) $branch->id)
            ->set('form.roleId', (string) Role::query()->where('key', 'warehouse')->value('id'))
            ->call('save')
            ->assertHasNoErrors()
            ->assertSet('form.openModal', false)
            ->assertSet('showPassword', true)
            ->assertDispatched('refreshDatatable')
            ->assertSeeText('No se volverá a mostrar');

        $password = $component->get('generatedPassword');
        $user = User::query()->where('email', 'nuevo@example.com')->firstOrFail();

        $this->assertIsString($password);
        $this->assertSame('Nuevo Usuario', $user->name);
        $this->assertSame($identity->id, $user->identity_id);
        $this->assertSame('12345678', $user->document_number);
        $this->assertSame($branch->id, $user->branch_id);
        $this->assertNotSame($password, $user->password);
        $this->assertTrue(Hash::check($password, $user->password));

        Auth::logout();

        $this->post(route('login.store'), ['email' => 'nuevo@example.com', 'password' => $password])
            ->assertRedirect(route('intranet.dashboard', absolute: false));
        $this->assertAuthenticatedAs($user);
    }

    public function test_two_users_cannot_share_an_email_even_if_one_is_deactivated(): void
    {
        User::factory()->withAllPermissions()->create(['email' => 'activo@example.com']);
        User::factory()->withAllPermissions()->trashed()->create(['email' => 'inactivo@example.com']);
        $this->app->setLocale('es');

        $this->actingAs($this->admin);

        foreach (['activo@example.com', 'inactivo@example.com'] as $email) {
            Livewire::test(CreateModal::class)
                ->set('form.openModal', true)
                ->set('form.name', 'Otro Usuario')
                ->set('form.email', $email)
                ->call('save')
                ->assertHasErrors(['form.email' => 'unique'])
                ->assertSeeText('El valor de correo electrónico ya está en uso.')
                ->assertSet('form.openModal', true)
                ->assertSet('generatedPassword', null);
        }

        $this->assertDatabaseCount('users', 3);
    }

    public function test_the_new_button_opens_the_create_modal_in_the_browser(): void
    {
        $this->actingAs($this->admin);

        Livewire::test(UsersTable::class)
            ->assertSeeHtml('x-on:click="$openModal(\'user-create\')"');
    }

    public function test_closing_the_create_modal_forgets_its_validation_errors(): void
    {
        $this->actingAs($this->admin);

        Livewire::test(CreateModal::class)
            ->call('save')
            ->assertHasErrors(['form.name', 'form.email'])
            ->call('clearErrors')
            ->assertHasNoErrors();
    }

    public function test_closing_the_password_window_forgets_the_password(): void
    {
        $this->actingAs($this->admin);

        $this->fillDocumentAndBranch(Livewire::test(CreateModal::class))
            ->set('form.name', 'Nuevo Usuario')
            ->set('form.email', 'nuevo@example.com')
            ->call('save')
            ->assertSet('showPassword', true)
            ->call('closePassword')
            ->assertSet('showPassword', false)
            ->assertSet('generatedPassword', null)
            ->assertDontSeeText('No se volverá a mostrar');
    }

    public function test_a_user_can_be_edited_keeping_their_own_email(): void
    {
        $user = User::factory()->withAllPermissions()->create(['email' => 'igual@example.com']);
        $password = $user->password;

        $this->actingAs($this->admin);

        Livewire::test(EditModal::class)
            ->dispatch('edit-user', userId: $user->id)
            ->assertSet('form.openModal', true)
            ->assertSet('form.email', 'igual@example.com')
            ->set('form.name', 'Nombre Editado')
            ->call('save')
            ->assertHasNoErrors()
            ->assertSet('form.openModal', false)
            ->assertDispatched('refreshDatatable');

        $user->refresh();

        $this->assertSame('Nombre Editado', $user->name);
        $this->assertSame('igual@example.com', $user->email);
        $this->assertSame($password, $user->password);
    }

    public function test_editing_cannot_take_the_email_of_another_user(): void
    {
        $user = User::factory()->withAllPermissions()->create();
        User::factory()->withAllPermissions()->create(['email' => 'ocupado@example.com']);

        $this->actingAs($this->admin);

        Livewire::test(EditModal::class)
            ->call('edit', $user->id)
            ->set('form.email', 'ocupado@example.com')
            ->call('save')
            ->assertHasErrors(['form.email' => 'unique']);
    }

    public function test_a_new_user_needs_a_document_and_a_branch(): void
    {
        $this->actingAs($this->admin);

        Livewire::test(CreateModal::class)
            ->set('form.name', 'Nuevo Usuario')
            ->set('form.email', 'nuevo@example.com')
            ->call('save')
            ->assertHasErrors([
                'form.identityId' => 'required',
                'form.documentNumber' => 'required',
                'form.branchId' => 'required',
            ])
            ->assertSet('generatedPassword', null);

        $this->assertDatabaseMissing('users', ['email' => 'nuevo@example.com']);
    }

    public function test_two_users_cannot_share_a_document_even_if_one_is_deactivated(): void
    {
        $identity = Identity::factory()->create();
        $branch = Branch::factory()->create();
        User::factory()->withAllPermissions()->recycle($identity)->create(['document_number' => '11111111']);
        User::factory()->withAllPermissions()->recycle($identity)->trashed()->create(['document_number' => '22222222']);
        $this->app->setLocale('es');

        $this->actingAs($this->admin);

        foreach (['11111111', '22222222'] as $documentNumber) {
            Livewire::test(CreateModal::class)
                ->set('form.name', 'Otro Usuario')
                ->set('form.email', 'otro@example.com')
                ->set('form.identityId', $identity->id)
                ->set('form.documentNumber', $documentNumber)
                ->set('form.branchId', (string) $branch->id)
                ->set('form.roleId', (string) Role::query()->where('key', 'warehouse')->value('id'))
                ->call('save')
                ->assertHasErrors(['form.documentNumber' => 'unique'])
                ->assertSeeText('El valor de número de documento ya está en uso.');
        }

        $this->assertDatabaseMissing('users', ['email' => 'otro@example.com']);
    }

    public function test_the_same_number_can_be_used_with_another_document_type(): void
    {
        User::factory()->withAllPermissions()->create(['document_number' => '11111111']);

        $this->actingAs($this->admin);

        $this->fillDocumentAndBranch(Livewire::test(CreateModal::class), '11111111')
            ->set('form.name', 'Otro Usuario')
            ->set('form.email', 'otro@example.com')
            ->call('save')
            ->assertHasNoErrors();

        $this->assertDatabaseHas('users', ['email' => 'otro@example.com', 'document_number' => '11111111']);
    }

    public function test_a_document_number_cannot_be_longer_than_fifteen_characters(): void
    {
        $this->actingAs($this->admin);

        $this->fillDocumentAndBranch(Livewire::test(CreateModal::class), str_repeat('1', 16))
            ->call('save')
            ->assertHasErrors(['form.documentNumber' => 'max']);
    }

    public function test_the_document_type_must_exist_and_the_branch_must_be_active(): void
    {
        $deactivatedBranch = Branch::factory()->trashed()->create();

        $this->actingAs($this->admin);

        Livewire::test(CreateModal::class)
            ->set('form.identityId', 'no-existe')
            ->set('form.branchId', (string) $deactivatedBranch->id)
            ->call('save')
            ->assertHasErrors(['form.identityId' => 'exists', 'form.branchId' => 'exists']);
    }

    public function test_the_form_offers_the_document_types_and_only_the_active_branches(): void
    {
        Identity::factory()->create(['description' => 'Pasaporte de prueba']);
        Branch::factory()->create(['name' => 'Sucursal Activa']);
        Branch::factory()->trashed()->create(['name' => 'Sucursal Cerrada']);

        $this->actingAs($this->admin);

        Livewire::test(CreateModal::class)
            ->assertSeeText('Pasaporte de prueba')
            ->assertDontSeeText('Pasaporte de prueba - Pasaporte de prueba')
            ->assertSeeText('Sucursal Activa')
            ->assertDontSeeText('Sucursal Cerrada');
    }

    public function test_the_list_does_not_show_the_document_number(): void
    {
        User::factory()->withAllPermissions()->create(['name' => 'Ana Activa', 'document_number' => '87654321']);

        $this->actingAs($this->admin)
            ->get(route('intranet.users.index'))
            ->assertSeeText('Ana Activa')
            ->assertDontSeeText('87654321');
    }

    public function test_the_document_and_the_branch_of_a_user_can_be_edited(): void
    {
        $user = User::factory()->withAllPermissions()->create();
        $identity = Identity::factory()->create();
        $branch = Branch::factory()->create();

        $this->actingAs($this->admin);

        Livewire::test(EditModal::class)
            ->dispatch('edit-user', userId: $user->id)
            ->assertSet('form.identityId', $user->identity_id)
            ->assertSet('form.documentNumber', $user->document_number)
            ->assertSet('form.branchId', (string) $user->branch_id)
            ->set('form.identityId', $identity->id)
            ->set('form.documentNumber', '99999999')
            ->set('form.branchId', (string) $branch->id)
            ->call('save')
            ->assertHasNoErrors();

        $user->refresh();

        $this->assertSame($identity->id, $user->identity_id);
        $this->assertSame('99999999', $user->document_number);
        $this->assertSame($branch->id, $user->branch_id);
    }

    public function test_editing_cannot_take_the_document_of_another_user(): void
    {
        $identity = Identity::factory()->create();
        User::factory()->withAllPermissions()->recycle($identity)->create(['document_number' => '11111111']);
        $user = User::factory()->withAllPermissions()->recycle($identity)->create(['document_number' => '22222222']);

        $this->actingAs($this->admin);

        Livewire::test(EditModal::class)
            ->dispatch('edit-user', userId: $user->id)
            ->set('form.documentNumber', '11111111')
            ->call('save')
            ->assertHasErrors(['form.documentNumber' => 'unique']);

        $this->assertSame('22222222', $user->refresh()->document_number);
    }

    public function test_a_deactivated_user_can_still_be_opened_for_editing(): void
    {
        $user = User::factory()->withAllPermissions()->trashed()->create(['name' => 'Dora Desactivada']);

        $this->actingAs($this->admin);

        Livewire::test(EditModal::class)
            ->call('edit', $user->id)
            ->assertSet('form.openModal', true)
            ->assertSet('form.name', 'Dora Desactivada');
    }

    public function test_deactivating_keeps_the_record_and_blocks_the_login(): void
    {
        $user = User::factory()->withAllPermissions()->create(['email' => 'baja@example.com']);

        $this->actingAs($this->admin);

        Livewire::test(UsersTable::class)->call('deactivate', $user->id)->assertOk();

        $this->assertSoftDeleted($user);

        Auth::logout();

        $this->post(route('login.store'), ['email' => 'baja@example.com', 'password' => 'password']);

        $this->assertGuest();
    }

    public function test_deactivating_closes_the_open_session_of_that_user(): void
    {
        $user = User::factory()->withAllPermissions()->create();

        $this->post(route('login.store'), ['email' => $user->email, 'password' => 'password']);
        $this->get(route('intranet.dashboard'))->assertOk();

        $user->delete();
        Auth::forgetGuards();

        $this->get(route('intranet.dashboard'))->assertRedirect(route('login'));
    }

    public function test_reactivating_lets_the_user_log_in_again(): void
    {
        $user = User::factory()->withAllPermissions()->trashed()->create(['email' => 'vuelve@example.com']);

        $this->actingAs($this->admin);

        Livewire::test(UsersTable::class)->call('reactivate', $user->id)->assertOk();

        $this->assertNotSoftDeleted($user);

        Auth::logout();

        $this->post(route('login.store'), ['email' => 'vuelve@example.com', 'password' => 'password']);

        $this->assertAuthenticatedAs($user);
    }

    public function test_a_user_of_a_deactivated_branch_cannot_be_reactivated_until_moved(): void
    {
        $user = User::factory()->withAllPermissions()->trashed()->create();
        $user->branch()->firstOrFail()->delete();

        $this->actingAs($this->admin);

        Livewire::test(UsersTable::class)
            ->call('reactivate', $user->id)
            ->assertDispatched('toast', icon: 'warning', title: 'Sucursal desactivada');

        $this->assertSoftDeleted($user);

        $user->update(['branch_id' => Branch::factory()->create()->id]);

        Livewire::test(UsersTable::class)->call('reactivate', $user->id);

        $this->assertNotSoftDeleted($user);
    }

    public function test_deactivating_an_already_deactivated_user_only_warns(): void
    {
        $user = User::factory()->withAllPermissions()->trashed()->create();
        $deletedAt = $user->deleted_at;

        $this->actingAs($this->admin);

        Livewire::test(UsersTable::class)
            ->call('deactivate', $user->id)
            ->assertOk()
            ->assertDispatched('toast', icon: 'warning');

        $this->assertEquals($deletedAt, $user->fresh()->deleted_at);
    }

    public function test_users_cannot_deactivate_themselves(): void
    {
        $this->actingAs($this->admin);

        Livewire::test(UsersTable::class)
            ->assertDontSeeHtml('title="Desactivar"')
            ->call('deactivate', $this->admin->id)
            ->assertForbidden();

        $this->assertNotSoftDeleted($this->admin);
    }

    public function test_users_cannot_reactivate_themselves(): void
    {
        $this->actingAs($this->admin);
        $this->admin->delete();

        Livewire::test(UsersTable::class)
            ->call('reactivate', $this->admin->id)
            ->assertForbidden();

        $this->assertSoftDeleted($this->admin);
    }

    public function test_users_cannot_change_their_own_role(): void
    {
        $ownRole = $this->admin->roles->first();
        $otherRole = Role::query()->create(['name' => 'Otro rol', 'guard_name' => 'web']);

        $this->actingAs($this->admin);

        Livewire::test(EditModal::class)
            ->dispatch('edit-user', userId: $this->admin->id)
            ->assertSeeText('No puedes cambiar tu propio rol.')
            ->set('form.roleId', (string) $otherRole->id)
            ->call('save')
            ->assertHasErrors(['form.roleId']);

        $this->assertTrue($this->admin->fresh()->hasRole($ownRole));
    }

    public function test_users_can_edit_their_own_data_keeping_their_role(): void
    {
        $this->actingAs($this->admin);

        Livewire::test(EditModal::class)
            ->dispatch('edit-user', userId: $this->admin->id)
            ->set('form.name', 'Mi Nombre Nuevo')
            ->call('save')
            ->assertHasNoErrors();

        $this->assertSame('Mi Nombre Nuevo', $this->admin->fresh()->name);
    }

    public function test_the_menu_links_to_the_users_list(): void
    {
        $this->actingAs($this->admin)
            ->get(route('intranet.dashboard'))
            ->assertSee('href="'.route('intranet.users.index').'"', false);
    }

    /**
     * Fill the document and branch fields with valid values.
     */
    private function fillDocumentAndBranch(Testable $component, string $documentNumber = '12345678'): Testable
    {
        return $component
            ->set('form.identityId', Identity::factory()->create()->id)
            ->set('form.documentNumber', $documentNumber)
            ->set('form.branchId', (string) Branch::factory()->create()->id)
            ->set('form.roleId', (string) Role::query()->where('key', 'warehouse')->value('id'));
    }
}
