<?php

namespace App\GraphQL\Users\Mutations;

use App\Authorization\AuthorizationService;
use App\GraphQL\Users\UserAdministrationAuthorizer;
use App\Models\Organization;
use App\Models\Permission;
use App\Models\Role;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Validator;
use Illuminate\Support\Facades\Auth;
use Illuminate\Validation\ValidationException;

class SetCustomRolePermissionsMutation
{
    public function __construct(
        private readonly UserAdministrationAuthorizer $authorizer,
        private readonly AuthorizationService $authorization,
    ) {}

    public function __invoke(mixed $root, array $args): Role
    {
        $this->authorizer->authorize();
        Validator::make($args, [
            'role_id' => ['required', 'uuid', 'exists:roles,id'],
            'permission_keys' => ['present', 'array'],
            'permission_keys.*' => ['required', 'string', 'exists:permissions,key'],
        ])->validate();

        $role = Role::query()->findOrFail($args['role_id']);
        if ($role->role_type !== 'custom') {
            throw ValidationException::withMessages(['role_id' => 'System role permissions are managed by application code.']);
        }

        $permissions = Permission::query()->whereIn('key', array_unique($args['permission_keys']))
            ->where('is_active', true)->get();
        if ($permissions->count() !== count(array_unique($args['permission_keys']))
            || $permissions->contains(fn (Permission $permission) => ! $permission->is_delegable || $permission->is_global_only)) {
            throw ValidationException::withMessages(['permission_keys' => 'One or more permissions are inactive or cannot be delegated.']);
        }

        $organization = Organization::query()->findOrFail($role->organization_id);
        $actor = Auth::guard('sanctum')->user();
        foreach ($permissions as $permission) {
            if (! $this->authorization->allows($actor, $permission->key, $organization)) {
                throw ValidationException::withMessages(['permission_keys' => 'You cannot delegate a permission you do not hold in this organization.']);
            }
        }

        DB::transaction(fn () => $role->permissions()->sync($permissions->modelKeys()));
        return $role->fresh('permissions');
    }
}
