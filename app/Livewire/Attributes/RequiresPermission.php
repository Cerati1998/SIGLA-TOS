<?php

namespace App\Livewire\Attributes;

use App\Enums\Permission;
use Attribute;
use Illuminate\Support\Facades\Gate;
use Livewire\Features\SupportAttributes\Attribute as LivewireAttribute;
use Livewire\Features\SupportAttributes\AttributeLevel;

/**
 * Checks on the server that the user has at least one of these permissions (H24, criterion 8), because `@can` only
 * hides. On the class it runs on every request of the component, the first render and each later one; on a method it
 * runs before that action.
 */
#[Attribute(Attribute::TARGET_CLASS | Attribute::TARGET_METHOD)]
class RequiresPermission extends LivewireAttribute
{
    /**
     * @var list<Permission>
     */
    public array $permissions;

    public function __construct(Permission ...$permissions)
    {
        $this->permissions = array_values($permissions);
    }

    /**
     * Check the permission of the component on each request.
     */
    public function boot(): void
    {
        if ($this->getLevel() === AttributeLevel::ROOT) {
            $this->ensureAllowed();
        }
    }

    /**
     * Check the permission of the action before running it.
     */
    public function call(): void
    {
        $this->ensureAllowed();
    }

    /**
     * Stop with a 403 if the user has none of the permissions.
     */
    private function ensureAllowed(): void
    {
        abort_unless(Gate::any(array_map(fn (Permission $permission): string => $permission->value, $this->permissions)), 403);
    }
}
