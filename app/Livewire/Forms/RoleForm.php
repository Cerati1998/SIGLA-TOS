<?php

namespace App\Livewire\Forms;

use App\Actions\Roles\SaveRole;
use App\Enums\Permission;
use App\Models\Role;
use Illuminate\Validation\Rule;
use Livewire\Attributes\Locked;
use Livewire\Form;
use Spatie\Permission\Models\Permission as SpatiePermission;

class RoleForm extends Form
{
    #[Locked]
    public ?int $roleId = null;

    public string $name = '';

    /**
     * The values of the permissions marked.
     *
     * @var list<string>
     */
    public array $permissions = [];

    /**
     * Fill the form with the role being edited.
     */
    public function setRole(Role $role): void
    {
        $this->roleId = $role->id;
        $this->name = $role->name;
        $this->permissions = array_values($role->permissions->map(fn (SpatiePermission $permission): string => $permission->name)->all());
    }

    /**
     * Get the validation rules of the form. A role may be saved without permissions.
     *
     * @return array<string, array<int, mixed>>
     */
    protected function rules(): array
    {
        return [
            'name' => ['required', 'string', 'max:100', Rule::unique('roles', 'name')->ignore($this->roleId)],
            'permissions' => ['array'],
            'permissions.*' => ['string', 'distinct', Rule::enum(Permission::class)],
        ];
    }

    /**
     * Get the messages that change from the default ones.
     *
     * @return array<string, string>
     */
    protected function messages(): array
    {
        return [
            'name.required' => 'Escribe el nombre del rol.',
            'name.unique' => 'Ya existe un rol con ese nombre.',
        ];
    }

    /**
     * Get the names of the fields for the validation messages.
     *
     * @return array<string, string>
     */
    protected function validationAttributes(): array
    {
        return [
            'name' => 'nombre del rol',
            'permissions' => 'permisos',
            'permissions.*' => 'permiso',
        ];
    }

    /**
     * Validate the form and save the role with the permissions marked.
     */
    public function store(SaveRole $saveRole, ?Role $role): Role
    {
        $this->name = trim($this->name);
        $this->validate();

        return $saveRole->handle($role, $this->name, array_map(fn (string $permission): Permission => Permission::from($permission), $this->permissions));
    }
}
