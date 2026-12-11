<?php

namespace App\GraphQL\Roles\Mutations;

use App\Authorization\RolePermissionUpdater;
use App\GraphQL\Roles\RoleAdministrationAuthorizer;
use App\Models\Role;
use App\Models\User;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Facades\Validator;

class UpdateRolePermissionsMutation
{
    public function __construct(
        private readonly RoleAdministrationAuthorizer $authorizer,
        private readonly RolePermissionUpdater $updater,
    ) {}

    /**
     * @param  array<string, mixed>  $args
     */
    public function __invoke(mixed $root, array $args): Role
    {
        Validator::make($args, [
            'role_id' => ['required', 'uuid', 'exists:roles,id'],
            'permissions' => ['present', 'array'],
        ])->validate();

        $role = Role::query()->findOrFail($args['role_id']);
        $this->authorizer->authorize(
            'manage_permissions',
            $role->organization_id !== null ? $role->organization : null,
        );

        $assignments = array_map(
            fn (array $entry): array => [
                'permission_key' => $entry['permission_key'],
                'effect' => strtolower((string) ($entry['effect'] ?? 'allow')),
            ],
            $args['permissions'],
        );

        /** @var User $actor */
        $actor = Auth::guard('sanctum')->user();

        return $this->updater->update($role, $assignments, $actor);
    }
}
