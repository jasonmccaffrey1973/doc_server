<?php

namespace App\GraphQL\Users\Mutations;

use App\Authorization\RoleAssignmentService;
use App\Models\UserRoleAssignment;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Facades\Validator;
use Illuminate\Auth\AuthenticationException;

class RevokeUserRoleAssignmentMutation
{
    public function __construct(
        private readonly RoleAssignmentService $assignments,
    ) {}

    public function __invoke(mixed $root, array $args): bool
    {
        Validator::make($args, ['id' => ['required', 'uuid', 'exists:user_role_assignments,id']])->validate();
        $assignment = UserRoleAssignment::query()->findOrFail($args['id']);
        $actor = Auth::guard('sanctum')->user();
        if (! $actor) {
            throw new AuthenticationException('Authentication is required.');
        }
        $this->assignments->revoke($assignment, $actor);
        return true;
    }
}
