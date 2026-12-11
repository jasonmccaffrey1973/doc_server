<?php

namespace App\Authorization;

use App\Models\Organization;
use App\Models\Role;
use App\Models\User;

class RoleQuery
{
    public function __construct(private readonly AuthorizationService $authorization) {}

    /**
     * Roles the user may administer, grouped by scope. Global roles are only
     * visible to users holding admin.roles.view globally; organizations are
     * filtered by per-organization view rights, never by membership alone.
     *
     * @return array<string, mixed>
     */
    public function groupedFor(User $user): array
    {
        $globalRoles = $this->authorization->allows($user, 'admin.roles.view')
            ? Role::query()->whereNull('organization_id')->where('is_active', true)
                ->orderBy('label')->orderBy('key')->get()
            : Role::query()->whereRaw('1 = 0')->get();

        if ($this->authorization->allows($user, 'admin.roles.view')) {
            $organizations = Organization::query()->orderBy('name')->get();
        } else {
            $organizations = Organization::query()
                ->whereHas('memberships', fn ($query) => $query->where('user_id', $user->id))
                ->orderBy('name')
                ->get()
                ->filter(fn (Organization $organization) => $this->authorization->allows($user, 'admin.roles.view', $organization))
                ->values();
        }

        $organizations = $organizations
            ->map(fn (Organization $organization) => [
                'organization' => $organization,
                'roles' => Role::query()->where('organization_id', $organization->id)
                    ->where('is_active', true)->orderBy('label')->orderBy('key')->get(),
            ])
            ->values();

        return ['global_roles' => $globalRoles, 'organizations' => $organizations];
    }
}
