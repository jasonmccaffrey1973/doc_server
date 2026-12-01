<?php

namespace App\GraphQL\Organizations\Queries;

use App\GraphQL\Users\UserAdministrationAuthorizer;
use App\Models\Organization;
use Illuminate\Database\Eloquent\Collection;

class OrganizationsQuery
{
    public function __construct(private readonly UserAdministrationAuthorizer $authorizer) {}

    /** @return Collection<int, Organization> */
    public function __invoke(): Collection
    {
        $this->authorizer->authorize();

        return Organization::query()->orderBy('name')->get();
    }
}
