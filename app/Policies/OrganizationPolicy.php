<?php

namespace App\Policies;

use App\Authorization\AuthorizationService;
use App\Models\Organization;
use App\Models\User;

class OrganizationPolicy
{
    public function __construct(private readonly AuthorizationService $authorization) {}

    public function viewAny(User $user): bool { return $this->authorization->allowsAnyOrganization($user, 'organizations.view'); }
    public function view(User $user, Organization $organization): bool { return $this->authorization->allows($user, 'organizations.view', $organization); }
    public function create(User $user): bool { return $this->authorization->allows($user, 'organizations.create'); }
    public function update(User $user, Organization $organization): bool { return $this->authorization->allows($user, 'organizations.manage', $organization); }
    public function delete(User $user, Organization $organization): bool { return $this->authorization->allows($user, 'organizations.manage', $organization); }
    public function manageMembers(User $user, Organization $organization): bool { return $this->authorization->allows($user, 'organizations.manage_members', $organization); }
}
