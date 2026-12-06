<?php

namespace App\GraphQL\Organizations\Queries;

use App\Models\Organization;
use Illuminate\Support\Facades\Gate;

class OrganizationQuery
{
    /** @param array{id: string} $args */
    public function __invoke(mixed $root, array $args): ?Organization
    {
        $organization = Organization::query()->find($args['id']);
        if ($organization !== null) {
            Gate::authorize('view', $organization);
        }
        return $organization;
    }
}
