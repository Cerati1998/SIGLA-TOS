<?php

namespace App\Models;

use App\Enums\Permission;
use Spatie\Permission\Models\Role as SpatieRole;

/**
 * A role of the intranet (H24). The base roles carry a key, so the admin role keeps its protections even if the admin
 * renames it: it cannot be deleted, and it always keeps the permissions to manage users and roles.
 *
 * @property int $id
 * @property string|null $key
 * @property string $name
 * @property string $guard_name
 */
class Role extends SpatieRole
{
    public const ADMIN = 'admin';

    /**
     * The permissions the admin role always keeps, so that nobody is left out (decision of the user of 2026-12-10).
     *
     * @var list<Permission>
     */
    public const ADMIN_FIXED_PERMISSIONS = [Permission::UsersManage, Permission::RolesManage];

    /**
     * Whether this is the admin role.
     */
    public function isAdmin(): bool
    {
        return $this->key === self::ADMIN;
    }
}
