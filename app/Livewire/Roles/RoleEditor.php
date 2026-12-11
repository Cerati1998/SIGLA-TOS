<?php

namespace App\Livewire\Roles;

use App\Actions\Roles\SaveRole;
use App\Enums\Permission;
use App\Livewire\Attributes\RequiresPermission;
use App\Livewire\Forms\RoleForm;
use App\Models\Role;
use Illuminate\Contracts\View\View;
use Livewire\Attributes\Computed;
use Livewire\Component;

/**
 * The screen to create a role or to change its name and its permissions, marked by module (H24, criterion 3). The
 * boxes are marked in the browser and the server receives them once, when the role is saved.
 *
 * @property-read Role|null $role
 */
#[RequiresPermission(Permission::RolesManage)]
class RoleEditor extends Component
{
    public RoleForm $form;

    /**
     * Mount the component with the role to edit, if any.
     */
    public function mount(?Role $role = null): void
    {
        if ($role?->exists) {
            $this->form->setRole($role->load('permissions'));
        }
    }

    /**
     * Get the role being edited, with how many users have it, or null while a new one is created.
     */
    #[Computed]
    public function role(): ?Role
    {
        return $this->form->roleId === null ? null : Role::query()->withCount('users')->findOrFail($this->form->roleId);
    }

    /**
     * Get the permissions grouped by their module, in the order of the permission table.
     *
     * @return array<string, list<Permission>>
     */
    #[Computed]
    public function modules(): array
    {
        $modules = [];

        foreach (Permission::cases() as $permission) {
            $modules[$permission->module()][] = $permission;
        }

        return $modules;
    }

    /**
     * Save the role and go back to the list of roles.
     */
    public function save(SaveRole $saveRole): void
    {
        $role = $this->role;
        $saved = $this->form->store($saveRole, $role);

        session()->flash('toast', $role === null
            ? ['icon' => 'success', 'title' => 'Rol creado', 'text' => sprintf('Se creó el rol %s.', $saved->name)]
            : ['icon' => 'success', 'title' => 'Rol guardado', 'text' => $this->savedText($saved, (int) $role->getAttribute('users_count'))]);

        $this->redirectRoute('intranet.roles.index', navigate: true);
    }

    /**
     * Get the text of the notice after the role is saved, with the users the change reaches.
     */
    private function savedText(Role $role, int $users): string
    {
        return match ($users) {
            0 => sprintf('Se guardaron los cambios del rol %s.', $role->name),
            1 => sprintf('Los cambios del rol %s se aplican a su usuario desde su próxima acción.', $role->name),
            default => sprintf('Los cambios del rol %s se aplican a sus %d usuarios desde su próxima acción.', $role->name, $users),
        };
    }

    /**
     * Render the component.
     */
    public function render(): View
    {
        return view('pages.roles.role-editor');
    }
}
