<?php

namespace App\Authorization;

use App\Models\Organization;
use App\Models\Permission;
use App\Models\Role;
use App\Models\RolePermissionAudit;
use App\Models\User;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Validator;
use Illuminate\Validation\ValidationException;

class RolePermissionUpdater
{
    public function __construct(private readonly AuthorizationService $authorization) {}

    /**
     * Replace a role's permission assignments transactionally. Absent permissions
     * fall back to the system default (deny); explicit deny entries win at
     * evaluation time. Every effective change is written to the audit table.
     *
     * @param  array<int, array{permission_key: string, effect: string}>  $assignments
     */
    public function update(Role $role, array $assignments, User $actor): Role
    {
        if ($role->is_system) {
            throw ValidationException::withMessages(['role_id' => 'System role permissions are managed by application code.']);
        }

        $keys = collect($assignments)->pluck('permission_key')->filter()->unique()->values()->all();
        Validator::make(
            ['permissions' => $keys],
            ['permissions' => ['present', 'array'], 'permissions.*' => ['required', 'string', 'exists:permissions,key']],
        )->validate();

        $permissions = Permission::query()->whereIn('key', $keys)->where('is_active', true)->get()->keyBy('key');
        if ($permissions->count() !== count($keys)) {
            throw ValidationException::withMessages(['permissions' => 'One or more permissions are unknown or inactive.']);
        }

        $organization = $role->organization_id !== null
            ? Organization::query()->findOrFail($role->organization_id)
            : null;

        $previous = $role->permissions()->get()->keyBy('key');
        $sync = [];

        foreach ($assignments as $entry) {
            $permission = $permissions[$entry['permission_key']] ?? null;
            if ($permission === null) {
                throw ValidationException::withMessages(['permissions' => 'One or more permissions are unknown or inactive.']);
            }

            if (! $permission->is_delegable) {
                throw ValidationException::withMessages(['permissions' => 'One or more permissions cannot be delegated.']);
            }

            if ($permission->is_global_only && $role->organization_id !== null) {
                throw ValidationException::withMessages(['permissions' => 'Global-only permissions cannot be assigned to an organization role.']);
            }

            $effect = strtolower((string) $entry['effect']);
            if (! in_array($effect, ['allow', 'deny'], true)) {
                throw ValidationException::withMessages(['permissions' => 'Permission effects must be allow or deny.']);
            }

            if ($effect === 'allow' && ! $this->authorization->allows($actor, $permission->key, $organization)) {
                throw ValidationException::withMessages(['permissions' => 'You cannot delegate a permission you do not hold in this context.']);
            }

            $sync[$permission->id] = ['effect' => $effect];
        }

        DB::transaction(function () use ($role, $sync, $previous, $actor): void {
            $role->permissions()->sync($sync);

            $permissionKeysById = Permission::query()->whereIn('id', array_keys($sync))->pluck('key', 'id');
            $auditedKeys = [];

            foreach ($sync as $permissionId => $pivot) {
                $key = $permissionKeysById[$permissionId];
                $oldEffect = $previous->has($key) ? ($previous[$key]->pivot->effect ?? 'allow') : null;
                if ($oldEffect !== $pivot['effect']) {
                    $this->recordAudit($role, $key, $permissionId, $oldEffect, $pivot['effect'], $actor);
                }
                $auditedKeys[] = $key;
            }

            foreach ($previous as $key => $permission) {
                if (! in_array($key, $auditedKeys, true)) {
                    $this->recordAudit($role, $key, $permission->id, $permission->pivot->effect ?? 'allow', null, $actor);
                }
            }
        });

        return $role->fresh('permissions');
    }

    private function recordAudit(Role $role, string $permissionKey, string $permissionId, ?string $oldEffect, ?string $newEffect, User $actor): void
    {
        RolePermissionAudit::query()->create([
            'role_id' => $role->id,
            'organization_id' => $role->organization_id,
            'permission_key' => $permissionKey,
            'permission_id' => $permissionId,
            'old_effect' => $oldEffect,
            'new_effect' => $newEffect,
            'performed_by' => $actor->id,
        ]);
    }
}
