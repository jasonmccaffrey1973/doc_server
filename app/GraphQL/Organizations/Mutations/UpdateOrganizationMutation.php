<?php

namespace App\GraphQL\Organizations\Mutations;

use App\GraphQL\Users\UserAdministrationAuthorizer;
use App\Models\Organization;
use Illuminate\Support\Facades\Validator;
use Illuminate\Support\Facades\Gate;

class UpdateOrganizationMutation
{
    public function __construct(private readonly UserAdministrationAuthorizer $authorizer) {}

    /** @param array{id: string, input: array{name: string, slug?: string|null, description?: string|null}} $args */
    public function __invoke(mixed $root, array $args): Organization
    {
        $organization = Organization::query()->findOrFail($args['id']);
        Gate::authorize('update', $organization);
        $input = $args['input'];

        Validator::make($input, [
            'name' => ['required', 'string', 'max:255'],
            'slug' => ['nullable', 'string', 'max:255', 'alpha_dash', 'unique:organizations,slug,'.$organization->getKey()],
            'description' => ['nullable', 'string'],
        ])->validate();

        $organization->fill($input)->save();

        return $organization->refresh();
    }
}
