<?php

namespace App\GraphQL\Organizations\Mutations;

use App\GraphQL\Users\UserAdministrationAuthorizer;
use App\Models\Organization;
use Illuminate\Support\Facades\Validator;
use Illuminate\Support\Facades\Gate;

class CreateOrganizationMutation
{
    public function __construct(private readonly UserAdministrationAuthorizer $authorizer) {}

    /** @param array{input: array{name: string, slug?: string|null, description?: string|null}} $args */
    public function __invoke(mixed $root, array $args): Organization
    {
        Gate::authorize('create', Organization::class);
        $input = $args['input'];

        Validator::make($input, [
            'name' => ['required', 'string', 'max:255'],
            'slug' => ['nullable', 'string', 'max:255', 'alpha_dash', 'unique:organizations,slug'],
            'description' => ['nullable', 'string'],
        ])->validate();

        return Organization::query()->create($input);
    }
}
