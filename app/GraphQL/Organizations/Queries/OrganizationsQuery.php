<?php

namespace App\GraphQL\Organizations\Queries;

use App\Authorization\AuthorizationService;
use App\Models\Organization;
use Illuminate\Database\Eloquent\Collection;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Facades\Gate;
use Illuminate\Auth\AuthenticationException;

class OrganizationsQuery
{
    public function __construct(private readonly AuthorizationService $authorization) {}

    /** @return Collection<int, Organization> */
    public function __invoke(): Collection
    {
        Gate::authorize('viewAny', Organization::class);
        $user = Auth::guard('sanctum')->user();
        if (! $user) {
            throw new AuthenticationException('Authentication is required.');
        }
        $ids = $this->authorization->visibleOrganizationIds($user, 'organizations.view');
        $query = Organization::query()->orderBy('name');
        if ($ids !== null) {
            $query->whereIn('id', $ids);
        }
        return $query->get();
    }
}
