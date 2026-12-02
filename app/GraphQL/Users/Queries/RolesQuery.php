<?php

namespace App\GraphQL\Users\Queries;

use App\GraphQL\Users\UserAdministrationAuthorizer;
use App\Models\Role;
use Illuminate\Database\Eloquent\Collection;

class RolesQuery
{
    public function __construct(private readonly UserAdministrationAuthorizer $authorizer) {}

    /** @return Collection<int, Role> */
    public function __invoke(): Collection
    {
        $this->authorizer->authorize();

        return Role::query()->orderBy('label')->orderBy('key')->get();
    }
}

