<?php

namespace App\GraphQL\Roles\Queries;

use App\Authorization\RoleQuery;
use App\Models\User;
use Illuminate\Auth\AuthenticationException;
use Illuminate\Support\Facades\Auth;

class RolesGroupedByScopeQuery
{
    public function __construct(private readonly RoleQuery $roleQuery) {}

    /** @return array{globalRoles: mixed, organizations: mixed} */
    public function __invoke(mixed $root): array
    {
        /** @var User $user */
        $user = Auth::guard('sanctum')->user();
        if ($user === null) {
            throw new AuthenticationException('Unauthenticated.');
        }

        $grouped = $this->roleQuery->groupedFor($user);

        return [
            'globalRoles' => $grouped['global_roles'],
            'organizations' => $grouped['organizations'],
        ];
    }
}
