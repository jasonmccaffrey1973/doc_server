<?php

namespace App\GraphQL\Roles\Queries;

use App\GraphQL\Roles\RoleAdministrationAuthorizer;
use App\Models\Permission;
use App\Models\Role;

class RolePermissionAssignmentsResolver
{
    public function __construct(private readonly RoleAdministrationAuthorizer $authorizer) {}

    /**
     * @return array<int, array{permission: Permission, effect: string}>
     */
    public function __invoke(Role $role): array
    {
        $this->authorizer->authorizeView($role);

        return $role->permissions()->get()
            ->map(fn (Permission $permission): array => [
                'permission' => $permission,
                'effect' => strtoupper($permission->pivot->effect ?? 'allow'),
            ])
            ->values()
            ->all();
    }
}
