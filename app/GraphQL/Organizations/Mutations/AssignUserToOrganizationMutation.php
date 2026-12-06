<?php

namespace App\GraphQL\Organizations\Mutations;

use App\Models\UserOrganization;
use Illuminate\Support\Facades\Validator;
use App\Models\Organization;
use Illuminate\Support\Facades\Gate;

class AssignUserToOrganizationMutation
{
    /** @param array{user_id: string, organization_id: string, role?: string|null, title?: string|null} $args */
    public function __invoke(mixed $root, array $args): UserOrganization
    {
        Validator::make($args, [
            'user_id' => ['required', 'uuid', 'exists:users,id'],
            'organization_id' => ['required', 'uuid', 'exists:organizations,id'],
            'role' => ['nullable', 'string', 'max:255'],
            'title' => ['nullable', 'string', 'max:255'],
        ])->validate();

        Gate::authorize('manageMembers', Organization::query()->findOrFail($args['organization_id']));

        $membership = UserOrganization::query()->firstOrNew([
            'user_id' => $args['user_id'],
            'organization_id' => $args['organization_id'],
        ]);
        $membership->fill([
            'role' => $args['role'] ?? null,
            'title' => $args['title'] ?? null,
        ])->save();

        return $membership->refresh();
    }
}
