<?php

namespace App\GraphQL\Users\Mutations;

use App\Authorization\RoleAssignmentService;
use App\Models\Role;
use App\Models\User;
use App\Models\UserRoleAssignment;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Facades\Validator;
use Illuminate\Auth\AuthenticationException;

class AssignUserRoleMutation
{
    public function __construct(
        private readonly RoleAssignmentService $assignments,
    ) {}

    public function __invoke(mixed $root, array $args): UserRoleAssignment
    {
        Validator::make($args, [
            'user_id' => ['required', 'uuid', 'exists:users,id'],
            'role_id' => ['required', 'uuid', 'exists:roles,id'],
            'scope_type' => ['required', 'in:global,organization,course'],
            'scope_id' => ['nullable', 'uuid'],
            'starts_at' => ['nullable', 'date'],
            'expires_at' => ['nullable', 'date', 'after:starts_at'],
        ])->validate();

        $actor = Auth::guard('sanctum')->user();
        if (! $actor) {
            throw new AuthenticationException('Authentication is required.');
        }

        return $this->assignments->assign(
            User::query()->findOrFail($args['user_id']),
            Role::query()->where('is_active', true)->findOrFail($args['role_id']),
            $args['scope_type'],
            $args['scope_id'] ?? null,
            $actor,
            $args['starts_at'] ?? null,
            $args['expires_at'] ?? null,
        );
    }
}
