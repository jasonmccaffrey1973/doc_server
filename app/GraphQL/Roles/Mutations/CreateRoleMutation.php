<?php

namespace App\GraphQL\Roles\Mutations;

use App\GraphQL\Roles\RoleAdministrationAuthorizer;
use App\Models\Organization;
use App\Models\Role;
use App\Models\User;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Facades\Validator;

class CreateRoleMutation
{
    public function __construct(private readonly RoleAdministrationAuthorizer $authorizer) {}

    /**
     * @param  array<string, mixed>  $args
     */
    public function __invoke(mixed $root, array $args): Role
    {
        $input = $args['input'];
        $organization = null;

        if (($input['organization_id'] ?? null) !== null) {
            $organization = Organization::query()->findOrFail($input['organization_id']);
        }
        $this->authorizer->authorize('create', $organization);

        Validator::make($input, [
            'organization_id' => ['nullable', 'uuid', 'exists:organizations,id'],
            'key' => ['required', 'string', 'max:128', 'alpha_dash', 'unique:roles,key'],
            'label' => ['required', 'string', 'max:255'],
            'description' => ['nullable', 'string'],
        ])->validate();

        /** @var User $actor */
        $actor = Auth::guard('sanctum')->user();

        return Role::query()->create([
            'key' => $input['key'],
            'slug' => $input['key'],
            'label' => $input['label'],
            'description' => $input['description'] ?? null,
            'role_type' => 'custom',
            'scope' => $organization === null ? 'global' : 'organization',
            'organization_id' => $organization?->getKey(),
            'is_system' => false,
            'is_active' => true,
            'created_by' => $actor->id,
        ]);
    }
}
