<?php

namespace App\GraphQL\Organizations\Queries;

use App\GraphQL\Users\UserAdministrationAuthorizer;
use App\Models\Organization;

class OrganizationQuery
{
    public function __construct(private readonly UserAdministrationAuthorizer $authorizer) {}

    /** @param array{id: string} $args */
    public function __invoke(mixed $root, array $args): ?Organization
    {
        $this->authorizer->authorize();

        return Organization::query()->find($args['id']);
    }
}
