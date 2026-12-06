<?php

namespace App\GraphQL\Users\Mutations;

use App\GraphQL\Users\UserAdministrationAuthorizer;
use App\Models\Role;
use App\Models\User;
use Illuminate\Database\Eloquent\Collection;
use Illuminate\Support\Facades\Validator;
use Illuminate\Support\Facades\DB;
use Illuminate\Validation\ValidationException;

class UpsertUserRolesMutation
{
    public function __construct(private readonly UserAdministrationAuthorizer $authorizer) {}

    /** @param array{user_id: string, role_ids: array<int, string>} $args
     *  @return Collection<int, Role>
     */
    public function __invoke(mixed $root, array $args): Collection
    {
        $this->authorizer->authorize();

        Validator::make($args, [
            'user_id' => ['required', 'uuid', 'exists:users,id'],
            'role_ids' => ['present', 'array'],
            'role_ids.*' => ['required', 'uuid', 'exists:roles,id'],
        ])->validate();

        $user = User::query()->findOrFail($args['user_id']);
        $roleIds = collect($args['role_ids'])->unique()->values()->all();
        if (Role::query()->whereIn('id', $roleIds)->where('role_type', 'custom')->exists()) {
            throw ValidationException::withMessages([
                'role_ids' => 'Custom roles must be assigned within their organization scope.',
            ]);
        }

        DB::transaction(function () use ($user, $roleIds): void {
            $user->roles()->sync($roleIds);
            $user->roleAssignments()->where('scope_type', 'global')->delete();
            foreach ($roleIds as $roleId) {
                $user->roleAssignments()->create([
                    'role_id' => $roleId,
                    'scope_type' => 'global',
                    'status' => 'active',
                ]);
            }
        });

        return $user->roles()->orderBy('label')->orderBy('key')->get();
    }
}

