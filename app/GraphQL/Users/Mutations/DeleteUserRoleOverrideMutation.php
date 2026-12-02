<?php

namespace App\GraphQL\Users\Mutations;

use App\GraphQL\Users\UserAdministrationAuthorizer;
use App\Models\UserRoleOverride;

class DeleteUserRoleOverrideMutation
{
    public function __construct(private readonly UserAdministrationAuthorizer $authorizer) {}

    /** @param array{id: string} $args */
    public function __invoke(mixed $root, array $args): bool
    {
        $this->authorizer->authorize();

        $override = UserRoleOverride::query()->findOrFail($args['id']);

        return (bool) $override->delete();
    }
}

