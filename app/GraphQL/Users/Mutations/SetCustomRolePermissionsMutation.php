<?php

namespace App\GraphQL\Users\Mutations;

use App\Authorization\RolePermissionUpdater;
use App\GraphQL\Users\UserAdministrationAuthorizer;
use App\Models\Role;
use App\Models\User;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Facades\Validator;

class SetCustomRolePermissionsMutation
{
    public function __construct(
        private readonly UserAdministrationAuthorizer $authorizer,
        private readonly RolePermissionUpdater $updater,
    ) {}

    public function __invoke(mixed $root, array $args): Role
    {
        $this->authorizer->authorize();
        Validator::make($args, [
            'role_id' => ['required', 'uuid', 'exists:roles,id'],
            'permission_keys' => ['present', 'array'],
            'permission_keys.*' => ['required', 'string'],
        ])->validate();

        $role = Role::query()->findOrFail($args['role_id']);

        /** @var User $actor */
        $actor = Auth::guard('sanctum')->user();

        return $this->updater->update(
            $role,
            array_map(
                fn (string $permissionKey): array => ['permission_key' => $permissionKey, 'effect' => 'allow'],
                $args['permission_keys'],
            ),
            $actor,
        );
    }
}
