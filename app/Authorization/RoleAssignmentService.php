<?php

namespace App\Authorization;

use App\Models\Course;
use App\Models\Organization;
use App\Models\Role;
use App\Models\User;
use App\Models\UserRoleAssignment;
use Illuminate\Validation\ValidationException;

class RoleAssignmentService
{
    public function __construct(private readonly AuthorizationService $authorization) {}

    public function assign(
        User $subject,
        Role $role,
        string $scopeType,
        ?string $scopeId,
        User $actor,
        mixed $startsAt = null,
        mixed $expiresAt = null,
    ): UserRoleAssignment {
        $organizationId = match ($scopeType) {
            'global' => null,
            'organization' => Organization::query()->findOrFail($scopeId)->id,
            'course' => Course::query()->findOrFail($scopeId)->organization_id,
            default => throw ValidationException::withMessages(['scope_type' => 'Unsupported role scope.']),
        };
        $resource = match ($scopeType) {
            'organization' => Organization::query()->findOrFail($scopeId),
            'course' => Course::query()->findOrFail($scopeId),
            default => null,
        };

        if (($scopeType === 'global' && ($scopeId !== null || $role->role_type !== 'system'))
            || ($scopeType !== 'global' && $scopeId === null)) {
            throw ValidationException::withMessages(['scope_type' => 'The role is not valid for this scope.']);
        }

        if ($role->role_type === 'custom' && $role->organization_id !== $organizationId) {
            throw ValidationException::withMessages(['role_id' => 'A custom role can only be assigned within its organization.']);
        }

        if ($organizationId !== null && ! $subject->organizationMemberships()
            ->where('organization_id', $organizationId)->exists()) {
            throw ValidationException::withMessages(['user_id' => 'The user must belong to the scoped organization.']);
        }

        if ($scopeType !== 'global' && $role->permissions()->where('is_global_only', true)->exists()) {
            throw ValidationException::withMessages(['role_id' => 'This role includes a global-only permission.']);
        }

        $this->authorizeDelegation($actor, $role, $scopeType, $resource);

        return UserRoleAssignment::query()->updateOrCreate([
            'user_id' => $subject->id,
            'role_id' => $role->id,
            'scope_type' => $scopeType,
            'scope_id' => $scopeId,
        ], [
            'status' => 'active',
            'starts_at' => $startsAt,
            'expires_at' => $expiresAt,
            'assigned_by' => $actor->id,
            'revoked_by' => null,
            'revoked_at' => null,
        ]);
    }

    public function revoke(UserRoleAssignment $assignment, User $actor): void
    {
        $resource = match ($assignment->scope_type) {
            'organization' => Organization::query()->findOrFail($assignment->scope_id),
            'course' => Course::query()->findOrFail($assignment->scope_id),
            default => null,
        };
        $allowed = $assignment->scope_type === 'global'
            ? $this->authorization->allows($actor, 'users.manage')
            : $this->authorization->allows($actor, 'roles.assign', $resource);
        if (! $allowed) {
            throw new \Illuminate\Auth\Access\AuthorizationException('You may not revoke this role assignment.');
        }
        if ($assignment->scope_type !== 'global') {
            $this->authorizeDelegation($actor, $assignment->role, $assignment->scope_type, $resource);
        }

        $assignment->forceFill([
            'status' => 'revoked',
            'revoked_by' => $actor->id,
            'revoked_at' => now(),
        ])->save();
    }

    private function authorizeDelegation(User $actor, Role $role, string $scopeType, ?\Illuminate\Database\Eloquent\Model $resource): void
    {
        $scopePermission = $scopeType === 'global' ? 'users.manage' : 'roles.assign';
        if (! $this->authorization->allows($actor, $scopePermission, $resource)) {
            throw new \Illuminate\Auth\Access\AuthorizationException('You may not assign roles in this scope.');
        }

        foreach ($role->permissions()->where('permissions.is_active', true)->get() as $permission) {
            if (! $this->authorization->allows($actor, $permission->key, $resource)) {
                throw new \Illuminate\Auth\Access\AuthorizationException('You may not delegate one or more permissions in this role.');
            }
        }
    }
}
