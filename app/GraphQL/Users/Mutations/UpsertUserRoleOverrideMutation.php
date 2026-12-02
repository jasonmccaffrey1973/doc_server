<?php

namespace App\GraphQL\Users\Mutations;

use App\GraphQL\Users\UserAdministrationAuthorizer;
use App\Models\UserRoleOverride;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Facades\Validator;

class UpsertUserRoleOverrideMutation
{
    public function __construct(private readonly UserAdministrationAuthorizer $authorizer) {}

    /** @param array{input: array{user_id: string, permission_key: string, is_allowed: bool, reason?: string|null}} $args */
    public function __invoke(mixed $root, array $args): UserRoleOverride
    {
        $this->authorizer->authorize();

        $input = $args['input'];

        Validator::make($input, [
            'user_id' => ['required', 'uuid', 'exists:users,id'],
            'permission_key' => ['required', 'string', 'max:255'],
            'is_allowed' => ['required', 'boolean'],
            'reason' => ['nullable', 'string'],
        ])->validate();

        $override = UserRoleOverride::query()->firstOrNew([
            'user_id' => $input['user_id'],
            'permission_key' => $input['permission_key'],
        ]);

        $override->is_allowed = (bool) $input['is_allowed'];
        $override->reason = $input['reason'] ?? null;
        $override->created_by_user_id = Auth::guard('sanctum')->id();
        $override->save();

        return $override->refresh();
    }
}

