<?php

namespace App\GraphQL\Roles\Mutations;

use App\GraphQL\Roles\RoleAdministrationAuthorizer;
use App\Models\Organization;
use App\Models\Role;
use Illuminate\Support\Facades\Validator;
use Illuminate\Validation\ValidationException;

class UpdateRoleMutation
{
    public function __construct(private readonly RoleAdministrationAuthorizer $authorizer) {}

    /**
     * @param  array<string, mixed>  $args
     */
    public function __invoke(mixed $root, array $args): Role
    {
        Validator::make($args, ['id' => ['required', 'uuid', 'exists:roles,id']])->validate();

        $role = Role::query()->findOrFail($args['id']);
        $organization = $role->organization_id !== null
            ? Organization::query()->findOrFail($role->organization_id)
            : null;
        $this->authorizer->authorize('update', $organization);

        $input = $args['input'];
        Validator::make($input, [
            'label' => ['sometimes', 'required', 'string', 'max:255'],
            'description' => ['sometimes', 'nullable', 'string'],
            'is_active' => ['sometimes', 'boolean'],
        ])->validate();

        $attributes = [];
        if (array_key_exists('label', $input)) {
            $attributes['label'] = $input['label'];
        }
        if (array_key_exists('description', $input)) {
            $attributes['description'] = $input['description'];
        }
        if (array_key_exists('is_active', $input)) {
            if ($role->is_system && $input['is_active'] === false) {
                throw ValidationException::withMessages(['input.is_active' => 'System roles cannot be deactivated.']);
            }
            $attributes['is_active'] = $input['is_active'];
        }

        if ($attributes !== []) {
            $role->fill($attributes)->save();
        }

        return $role;
    }
}
