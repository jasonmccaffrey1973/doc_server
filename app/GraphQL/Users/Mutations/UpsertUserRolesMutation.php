<?php

namespace App\GraphQL\Users\Mutations;

use App\GraphQL\Users\UserAdministrationAuthorizer;
use App\Models\Role;
use App\Models\User;
use Illuminate\Database\Eloquent\Collection;
use Illuminate\Support\Facades\Validator;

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

        $user->roles()->sync($roleIds);

        return $user->roles()->orderBy('label')->orderBy('key')->get();
    }
}

