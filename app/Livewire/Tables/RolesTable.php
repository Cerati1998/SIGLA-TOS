<?php

namespace App\Livewire\Tables;

use App\Enums\Permission;
use App\Livewire\Attributes\RequiresPermission;
use App\Models\Role;
use Illuminate\Contracts\View\View;
use Illuminate\Database\Eloquent\Builder;
use Rappasoft\LaravelLivewireTables\Views\Column;

/**
 * The list of roles, with how many users have each one and how many permissions it has marked (H24, criterion 3).
 */
#[RequiresPermission(Permission::RolesManage)]
class RolesTable extends BaseTable
{
    /**
     * Configure the table.
     */
    public function configure(): void
    {
        parent::configure();

        $this->setDefaultSort('id')
            ->setAdditionalSelects(['roles.id as id', 'roles.key as key'])
            ->setSearchPlaceholder('Nombre del rol')
            ->setEmptyMessage('No se encontraron roles.')
            ->setConfigurableAreas([
                'toolbar-right-end' => 'pages.roles.partials.options',
                'after-wrapper' => 'partials.panel.table-footer',
            ]);
    }

    /**
     * Get the query of the table, with how many users and permissions each role has.
     *
     * @return Builder<Role>
     */
    public function builder(): Builder
    {
        return Role::query()->withCount(['users', 'permissions']);
    }

    /**
     * Get the columns of the table.
     *
     * @return array<int, Column>
     */
    public function columns(): array
    {
        $permissions = count(Permission::cases());

        return [
            Column::make('Rol', 'name')->searchable(),
            Column::make('Usuarios')
                ->label(fn (Role $row): string => (string) $row->getAttribute('users_count')),
            Column::make('Permisos')
                ->label(fn (Role $row): string => sprintf('%d de %d', $row->getAttribute('permissions_count'), $permissions)),
            Column::make('Acciones')
                ->label(fn (Role $row): View => view('pages.roles.partials.actions', ['role' => $row])),
        ];
    }

    /**
     * Delete the given role, only if no user has it. The admin role is never deleted (H24, criterion 3).
     */
    public function delete(int $id): void
    {
        $role = $this->builder()->findOrFail($id);

        if ($role->isAdmin()) {
            $this->dispatch('toast', icon: 'warning', title: 'No se puede eliminar', text: 'El rol Administrador no se elimina.');

            return;
        }

        $users = (int) $role->getAttribute('users_count');

        if ($users > 0) {
            $this->dispatch('toast', icon: 'warning', title: 'No se puede eliminar', text: sprintf(
                'El rol %s %s. Cámbiales el rol primero.',
                $role->name,
                $users === 1 ? 'lo tiene 1 usuario' : "lo tienen {$users} usuarios",
            ));

            return;
        }

        $role->delete();

        $this->dispatch('toast', icon: 'success', title: 'Rol eliminado', text: sprintf('Se eliminó el rol %s.', $role->name));
    }
}
