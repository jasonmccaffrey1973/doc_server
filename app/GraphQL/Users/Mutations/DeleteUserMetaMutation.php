<?php

namespace App\GraphQL\Users\Mutations;

use App\GraphQL\Users\UserAdministrationAuthorizer;
use App\Models\UserMeta;

class DeleteUserMetaMutation
{
    public function __construct(private readonly UserAdministrationAuthorizer $authorizer) {}

    /** @param array{id: string} $args */
    public function __invoke(mixed $root, array $args): bool
    {
        $this->authorizer->authorize();

        return (bool) UserMeta::query()->findOrFail($args['id'])->delete();
    }
}
