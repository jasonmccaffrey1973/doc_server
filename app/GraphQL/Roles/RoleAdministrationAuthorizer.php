<?php

namespace App\GraphQL\Roles;

use App\Authorization\AuthorizationService;
use App\Models\Organization;
use App\Models\Role;
use App\Models\User;
use Illuminate\Auth\Access\AuthorizationException;
use Illuminate\Auth\AuthenticationException;
use Illuminate\Support\Facades\Auth;

class RoleAdministrationAuthorizer
{
    public function __construct(private readonly AuthorizationService $authorization) {}

    /** Authorize a role-administration action, scoped to the given organization for org roles. */
    public function authorize(string $action, ?Organization $organization = null): void
    {
        $user = $this->authenticate();

        if (! $this->authorization->allows($user, 'admin.roles.'.$action, $organization)) {
            throw new AuthorizationException('You are not authorized to '.str_replace('_', ' ', $action).' roles.');
        }
    }

    /** Authorize viewing a single role: org roles inside their organization, global roles globally. */
    public function authorizeView(Role $role): void
    {
        $user = $this->authenticate();

        if ($role->organization_id !== null) {
            $organization = Organization::query()->findOrFail($role->organization_id);
            if ($this->authorization->allows($user, 'admin.roles.view', $organization)) {
                return;
            }
        } elseif ($this->authorization->allows($user, 'admin.roles.view')
            || $this->authorization->allows($user, 'users.manage')) {
            return;
        }

        throw new AuthorizationException('You are not authorized to view this role.');
    }

    /** Authorize the permission catalog query: view rights globally or in any organization the user belongs to. */
    public function authorizeCatalog(): void
    {
        $user = $this->authenticate();

        if ($this->authorization->allows($user, 'admin.roles.view')) {
            return;
        }

        $membershipIds = $user->organizationMemberships()->pluck('organization_id')->all();
        $organizations = Organization::query()->whereIn('id', $membershipIds)->get();
        foreach ($organizations as $organization) {
            if ($this->authorization->allows($user, 'admin.roles.view', $organization)) {
                return;
            }
        }

        throw new AuthorizationException('You are not authorized to view roles.');
    }

    private function authenticate(): User
    {
        $user = Auth::guard('sanctum')->user();
        if ($user === null) {
            throw new AuthenticationException('Unauthenticated.');
        }

        return $user;
    }
}
