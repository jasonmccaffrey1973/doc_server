<?php

namespace App\GraphQL\Users\Mutations;

use App\GraphQL\Users\UserAdministrationAuthorizer;
use App\Models\Organization;
use App\Models\Role;
use Illuminate\Support\Facades\Validator;

class CreateCustomRoleMutation
{
    public function __construct(private readonly UserAdministrationAuthorizer $authorizer) {}

    public function __invoke(mixed $root, array $args): Role
    {
        $this->authorizer->authorize();
        Validator::make($args['input'], [
            'organization_id' => ['required', 'uuid', 'exists:organizations,id'],
            'key' => ['required', 'string', 'max:128', 'alpha_dash', 'unique:roles,key'],
            'label' => ['required', 'string', 'max:255'],
            'description' => ['nullable', 'string'],
        ])->validate();

        Organization::query()->findOrFail($args['input']['organization_id']);
        return Role::query()->create([
            ...$args['input'],
            'role_type' => 'custom',
            'is_active' => true,
        ]);
    }
}
