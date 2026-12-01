<?php

namespace App\GraphQL\Organizations\Mutations;

use App\GraphQL\Users\UserAdministrationAuthorizer;
use App\Models\UserOrganization;
use Illuminate\Support\Facades\Validator;

class AssignUserToOrganizationMutation
{
    public function __construct(private readonly UserAdministrationAuthorizer $authorizer) {}

    /** @param array{user_id: string, organization_id: string, role?: string|null, title?: string|null} $args */
    public function __invoke(mixed $root, array $args): UserOrganization
    {
        $this->authorizer->authorize();

        Validator::make($args, [
            'user_id' => ['required', 'uuid', 'exists:users,id'],
            'organization_id' => ['required', 'uuid', 'exists:organizations,id'],
            'role' => ['nullable', 'string', 'max:255'],
            'title' => ['nullable', 'string', 'max:255'],
        ])->validate();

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
