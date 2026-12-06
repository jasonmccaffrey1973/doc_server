<?php

namespace App\GraphQL\Organizations\Mutations;

use App\Models\UserOrganization;
use Illuminate\Support\Facades\Validator;
use App\Models\Organization;
use Illuminate\Support\Facades\Gate;

class RemoveUserFromOrganizationMutation
{
    /** @param array{user_id: string, organization_id: string} $args */
    public function __invoke(mixed $root, array $args): bool
    {
        Validator::make($args, [
            'user_id' => ['required', 'uuid', 'exists:users,id'],
            'organization_id' => ['required', 'uuid', 'exists:organizations,id'],
        ])->validate();

        Gate::authorize('manageMembers', Organization::query()->findOrFail($args['organization_id']));

        return UserOrganization::query()
            ->where('user_id', $args['user_id'])
            ->where('organization_id', $args['organization_id'])
            ->delete() > 0;
    }
}
