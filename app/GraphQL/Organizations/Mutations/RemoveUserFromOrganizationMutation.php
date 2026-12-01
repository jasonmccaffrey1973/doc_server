<?php

namespace App\GraphQL\Organizations\Mutations;

use App\GraphQL\Users\UserAdministrationAuthorizer;
use App\Models\UserOrganization;
use Illuminate\Support\Facades\Validator;

class RemoveUserFromOrganizationMutation
{
    public function __construct(private readonly UserAdministrationAuthorizer $authorizer) {}

    /** @param array{user_id: string, organization_id: string} $args */
    public function __invoke(mixed $root, array $args): bool
    {
        $this->authorizer->authorize();

        Validator::make($args, [
            'user_id' => ['required', 'uuid', 'exists:users,id'],
            'organization_id' => ['required', 'uuid', 'exists:organizations,id'],
        ])->validate();

        return UserOrganization::query()
            ->where('user_id', $args['user_id'])
            ->where('organization_id', $args['organization_id'])
            ->delete() > 0;
    }
}
