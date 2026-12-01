<?php

namespace App\GraphQL\Organizations\Mutations;

use App\GraphQL\Users\UserAdministrationAuthorizer;
use App\Models\Organization;

class DeleteOrganizationMutation
{
    public function __construct(private readonly UserAdministrationAuthorizer $authorizer) {}

    /** @param array{id: string} $args */
    public function __invoke(mixed $root, array $args): bool
    {
        $this->authorizer->authorize();

        return (bool) Organization::query()->findOrFail($args['id'])->delete();
    }
}
