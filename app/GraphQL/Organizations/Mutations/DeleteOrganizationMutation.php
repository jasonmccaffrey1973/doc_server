<?php

namespace App\GraphQL\Organizations\Mutations;

use App\GraphQL\Users\UserAdministrationAuthorizer;
use App\Models\Organization;
use Illuminate\Support\Facades\Gate;
use Illuminate\Validation\ValidationException;

class DeleteOrganizationMutation
{
    public function __construct(private readonly UserAdministrationAuthorizer $authorizer) {}

    /** @param array{id: string} $args */
    public function __invoke(mixed $root, array $args): bool
    {
        $organization = Organization::query()->findOrFail($args['id']);
        Gate::authorize('delete', $organization);

        if ($organization->is_global) {
            throw ValidationException::withMessages([
                'id' => ['The global organization cannot be deleted.'],
            ]);
        }

        return (bool) $organization->delete();
    }
}
