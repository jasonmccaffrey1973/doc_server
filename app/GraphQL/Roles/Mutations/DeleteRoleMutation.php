<?php

namespace App\GraphQL\Roles\Mutations;

use App\GraphQL\Roles\RoleAdministrationAuthorizer;
use App\Models\Role;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Validator;
use Illuminate\Validation\ValidationException;

class DeleteRoleMutation
{
    public function __construct(private readonly RoleAdministrationAuthorizer $authorizer) {}

    /**
     * @param  array<string, mixed>  $args
     */
    public function __invoke(mixed $root, array $args): bool
    {
        Validator::make($args, ['id' => ['required', 'uuid', 'exists:roles,id']])->validate();

        $role = Role::query()->findOrFail($args['id']);
        if ($role->is_system) {
            throw ValidationException::withMessages(['id' => 'System roles cannot be deleted.']);
        }

        $organization = $role->organization_id !== null ? $role->organization : null;
        $this->authorizer->authorize('delete', $organization);

        DB::transaction(fn (): bool => (bool) $role->delete());

        return true;
    }
}
