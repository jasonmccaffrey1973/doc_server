<?php

namespace App\GraphQL\Roles\Queries;

use App\GraphQL\Roles\RoleAdministrationAuthorizer;
use App\Models\Role;

class SingleRoleQuery
{
    public function __construct(private readonly RoleAdministrationAuthorizer $authorizer) {}

    /**
     * @param  array<string, mixed>  $args
     */
    public function __invoke(mixed $root, array $args): Role
    {
        $role = Role::query()->findOrFail($args['id']);
        $this->authorizer->authorizeView($role);

        return $role;
    }
}
