<?php

namespace App\GraphQL\Organizations\Mutations;

use App\Models\Organization;
use App\Models\Role;
use Illuminate\Database\Eloquent\Collection;
use Illuminate\Support\Facades\Gate;
use Illuminate\Support\Facades\Validator;

class SetOrganizationAvailableRolesMutation
{
    public function __construct(private readonly OrganizationSyncHelper $syncHelper) {}

    /**
     * @param  array{organization_id: string, role_ids: list<string>}  $args
     * @return Collection<int, Role>
     */
    public function __invoke(mixed $root, array $args): Collection
    {
        Validator::make($args, [
            'organization_id' => ['required', 'string', 'exists:organizations,id'],
            'role_ids' => ['present', 'array'],
            'role_ids.*' => ['required', 'string', 'exists:roles,id'],
        ])->validate();

        $organization = Organization::query()->findOrFail($args['organization_id']);
        Gate::authorize('update', $organization);

        $this->syncHelper->syncAvailableRoles($organization, $args['role_ids']);

        return $organization->availableRoles()->orderBy('label')->orderBy('key')->get();
    }
}
