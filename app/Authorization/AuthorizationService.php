<?php

namespace App\Authorization;

use App\Models\Course;
use App\Models\Organization;
use App\Models\Permission;
use App\Models\Role;
use App\Models\User;
use App\Models\UserRoleAssignment;
use Illuminate\Database\Eloquent\Collection;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Support\Carbon;

class AuthorizationService
{
    /** Return null for an unrestricted global grant, otherwise the assigned course IDs. */
    public function visibleCourseIds(User $user, string $permissionKey): ?array
    {
        $permission = Permission::query()->where('key', $permissionKey)->where('is_active', true)->first();
        if (! $permission || $permission->is_global_only) {
            return [];
        }

        $assignments = $this->activeAssignments($user, $permission);

        if ($assignments->contains(fn ($assignment) => $this->isGlobalSystemAssignment($assignment))) {
            return null;
        }

        $courseIds = [];
        $organizationIds = [];
        $memberships = $user->organizationMemberships()->pluck('organization_id')->all();

        foreach ($assignments as $assignment) {
            if ($assignment->scope_type === 'course' && $assignment->scope_id !== null) {
                $organizationId = Course::query()->whereKey($assignment->scope_id)->value('organization_id');
                if ($organizationId !== null && in_array($organizationId, $memberships, true)
                    && ($assignment->role->role_type === 'system'
                        || $assignment->role->organization_id === $organizationId)) {
                    $courseIds[] = $assignment->scope_id;
                }
            }

            if ($assignment->scope_type === 'organization' && in_array($assignment->scope_id, $memberships, true)
                && ($assignment->role->role_type === 'system'
                    || $assignment->role->organization_id === $assignment->scope_id)) {
                $organizationIds[] = $assignment->scope_id;
            }
        }

        $query = Course::query()->whereRaw('1 = 0');
        if ($courseIds !== []) {
            $query->orWhereIn('id', array_unique($courseIds));
        }
        if ($organizationIds !== []) {
            $query->orWhereIn('organization_id', array_unique($organizationIds));
        }

        return $query->pluck('id')->all();
    }

    public function allowsAnyCourse(User $user, string $permissionKey): bool
    {
        $ids = $this->visibleCourseIds($user, $permissionKey);

        return $ids === null || $ids !== [];
    }

    /** Return null for global access; otherwise return organizations visible to the user. */
    public function visibleOrganizationIds(User $user, string $permissionKey): ?array
    {
        $permission = Permission::query()->where('key', $permissionKey)->where('is_active', true)->first();
        if (! $permission || $permission->is_global_only) {
            return [];
        }

        $assignments = $this->activeAssignments($user, $permission);
        if ($assignments->contains(fn ($assignment) => $this->isGlobalSystemAssignment($assignment))) {
            return null;
        }

        $membershipIds = $user->organizationMemberships()->pluck('organization_id')->all();

        return $assignments->filter(fn ($assignment) => $assignment->scope_type === 'organization'
            && in_array($assignment->scope_id, $membershipIds, true)
            && ($assignment->role->role_type === 'system'
                || $assignment->role->organization_id === $assignment->scope_id))
            ->pluck('scope_id')->unique()->values()->all();
    }

    public function allowsAnyOrganization(User $user, string $permissionKey): bool
    {
        $ids = $this->visibleOrganizationIds($user, $permissionKey);

        return $ids === null || $ids !== [];
    }

    public function allows(User $user, string $permissionKey, ?Model $resource = null): bool
    {
        $permission = Permission::query()->where('key', $permissionKey)->where('is_active', true)->first();
        if (! $permission) {
            return false;
        }

        if ($permission->is_global_only && $resource !== null) {
            return false;
        }

        $assignments = $this->activeAssignments($user, $permission);
        $allowed = false;

        foreach ($assignments as $assignment) {
            if ($this->isGlobalSystemAssignment($assignment)) {
                return true;
            }

            if (! $this->appliesTo($user, $assignment, $resource)) {
                continue;
            }

            // Explicit deny takes precedence over allow, regardless of assignment order.
            if ($this->effectFor($assignment, $permission) === 'deny') {
                return false;
            }

            $allowed = true;
        }

        return $allowed;
    }

    private function appliesTo(User $user, UserRoleAssignment $assignment, ?Model $resource): bool
    {
        /** @var Role $role */
        $role = $assignment->role;

        if ($resource instanceof Organization) {
            return $assignment->scope_type === 'organization'
                && $assignment->scope_id === $resource->getKey()
                && $user->organizationMemberships()->where('organization_id', $resource->getKey())->exists()
                && ($role->role_type === 'system'
                    || $role->organization_id === $resource->getKey());
        }

        if ($resource instanceof Course && $resource->organization_id !== null) {
            if ($assignment->scope_type === 'course'
                && $assignment->scope_id === $resource->getKey()
                && $user->organizationMemberships()->where('organization_id', $resource->organization_id)->exists()
                && ($role->role_type === 'system'
                    || $role->organization_id === $resource->organization_id)) {
                return true;
            }

            return $assignment->scope_type === 'organization'
                && $assignment->scope_id === $resource->organization_id
                && $user->organizationMemberships()->where('organization_id', $resource->organization_id)->exists()
                && ($role->role_type === 'system'
                    || $role->organization_id === $resource->organization_id);
        }

        return false;
    }

    private function effectFor(UserRoleAssignment $assignment, Permission $permission): string
    {
        $attached = $assignment->role->permissions->firstWhere('id', $permission->id);

        return $attached?->pivot->effect ?? 'allow';
    }

    /**
     * @return Collection<int, UserRoleAssignment>
     */
    private function activeAssignments(User $user, Permission $permission)
    {
        $now = Carbon::now();

        return $user->roleAssignments()
            ->where('status', 'active')
            ->where(fn ($query) => $query->whereNull('starts_at')->orWhere('starts_at', '<=', $now))
            ->where(fn ($query) => $query->whereNull('expires_at')->orWhere('expires_at', '>', $now))
            ->whereHas('role', fn ($query) => $query->where('is_active', true)
                ->whereHas('permissions', fn ($permissions) => $permissions->where('permissions.id', $permission->id)))
            ->with(['role', 'role.permissions' => fn ($permissions) => $permissions->where('permissions.id', $permission->id)])
            ->get();
    }

    private function isGlobalSystemAssignment(UserRoleAssignment $assignment): bool
    {
        return $assignment->scope_type === 'global' && $assignment->scope_id === null
            && $assignment->role->role_type === 'system';
    }
}
