<?php

namespace App\GraphQL\Users\Queries;

use App\GraphQL\Users\UserAdministrationAuthorizer;
use App\Models\User;
use Nuwave\Lighthouse\Execution\ResolveInfo;

class UserQuery
{
    /**
     * Resolve a single user by ID (UUID).
     *
     * @param  array{id: string}  $args
     */
    public function __construct(private readonly UserAdministrationAuthorizer $authorizer) {}

    public function __invoke(mixed $root, array $args, mixed $context, ResolveInfo $resolveInfo): ?User
    {
        $this->authorizer->authorize();

        return User::query()->find($args['id']);
    }
}
