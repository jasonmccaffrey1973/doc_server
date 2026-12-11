<?php

namespace App\GraphQL\Roles\Queries;

use App\GraphQL\Roles\RoleAdministrationAuthorizer;
use App\Models\Permission;
use Illuminate\Database\Eloquent\Collection;

class PermissionsQuery
{
    public function __construct(private readonly RoleAdministrationAuthorizer $authorizer) {}

    /** @return Collection<int, Permission> */
    public function __invoke(): Collection
    {
        $this->authorizer->authorizeCatalog();

        return Permission::query()
            ->where('is_active', true)
            ->orderBy('category')
            ->orderBy('sort_order')
            ->orderBy('key')
            ->get();
    }
}
