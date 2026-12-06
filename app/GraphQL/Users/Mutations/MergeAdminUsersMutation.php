<?php

namespace App\GraphQL\Users\Mutations;

use App\GraphQL\Users\UserAdministrationAuthorizer;
use App\Models\User;
use App\Models\UserActivity;
use App\Models\UserMeta;
use App\Models\UserOrganization;
use App\Models\Role;
use App\Models\UserRoleAssignment;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Validator;
use Illuminate\Validation\Rule;
use Illuminate\Validation\ValidationException;

class MergeAdminUsersMutation
{
    public function __construct(private readonly UserAdministrationAuthorizer $authorizer) {}

    /**
     * @param  array{
     *   targetUserId: string,
     *   sourceUserIds: list<string>,
     *   input: array{
     *     name: string,
     *     username: string,
     *     email: string,
     *     meta?: list<array{meta_key: string, meta_value: mixed, position?: int|null}>,
     *     role_ids?: list<string>
     *   }
     * }  $args
     */
    public function __invoke(mixed $root, array $args): User
    {
        $this->authorizer->authorize();

        Validator::make($args, [
            'targetUserId' => ['required', 'string', 'exists:users,id'],
            'sourceUserIds' => ['required', 'array', 'min:1'],
            'sourceUserIds.*' => ['required', 'string', 'distinct', 'different:targetUserId', 'exists:users,id'],
        ])->validate();

        $targetUserId = $args['targetUserId'];
        $sourceUserIds = $args['sourceUserIds'];
        $allInvolvedIds = [$targetUserId, ...$sourceUserIds];

        $currentUser = Auth::guard('sanctum')->user();
        $currentUserId = $currentUser?->getKey();
        if ($currentUserId !== null && in_array((string) $currentUserId, $sourceUserIds, true)) {
            throw ValidationException::withMessages([
                'sourceUserIds' => ['You cannot merge and delete your own currently signed-in account.'],
            ]);
        }

        $input = $args['input'];
        Validator::make($input, [
            'name' => ['required', 'string', 'max:255'],
            'username' => [
                'required',
                'string',
                'min:3',
                'max:50',
                'regex:/^[A-Za-z0-9_.]+$/',
                Rule::unique('users', 'username')->whereNotIn('id', $allInvolvedIds),
            ],
            'email' => [
                'required',
                'string',
                'email',
                'max:255',
                Rule::unique('users', 'email')->whereNotIn('id', $allInvolvedIds),
            ],
            'role_ids' => ['sometimes', 'array'],
            'role_ids.*' => ['required', 'string', Rule::exists('roles', 'id')->where('role_type', 'system')],
        ])->validate();

        /** @var User $mergedUser */
        $mergedUser = DB::transaction(function () use ($targetUserId, $sourceUserIds, $input, $currentUserId): User {
            $targetUser = User::query()->findOrFail($targetUserId);

            UserActivity::query()
                ->whereIn('user_id', $sourceUserIds)
                ->update(['user_id' => $targetUser->id]);

            $existingOrgIds = UserOrganization::query()
                ->where('user_id', $targetUser->id)
                ->pluck('organization_id')
                ->all();

            $sourceMemberships = UserOrganization::query()
                ->whereIn('user_id', $sourceUserIds)
                ->get();

            foreach ($sourceMemberships as $membership) {
                if (! in_array($membership->organization_id, $existingOrgIds, true)) {
                    $membership->user_id = $targetUser->id;
                    $membership->save();
                    $existingOrgIds[] = $membership->organization_id;
                }
            }

            $sourceUsers = User::query()->whereIn('id', $sourceUserIds)->get();
            $sourceAssignments = UserRoleAssignment::query()->whereIn('user_id', $sourceUserIds)->get();
            foreach ($sourceAssignments as $assignment) {
                UserRoleAssignment::query()->firstOrCreate([
                    'user_id' => $targetUser->id,
                    'role_id' => $assignment->role_id,
                    'scope_type' => $assignment->scope_type,
                    'scope_id' => $assignment->scope_id,
                ], [
                    'status' => $assignment->status,
                    'starts_at' => $assignment->starts_at,
                    'expires_at' => $assignment->expires_at,
                    'assigned_by' => $assignment->assigned_by,
                    'revoked_by' => $assignment->revoked_by,
                    'revoked_at' => $assignment->revoked_at,
                ]);
            }

            foreach ($sourceUsers as $sourceUser) {
                $sourceUser->delete();
            }

            $targetUser->fill([
                'name' => $input['name'],
                'username' => $input['username'],
                'email' => $input['email'],
            ]);
            $targetUser->save();

            if (array_key_exists('meta', $input) && is_array($input['meta'])) {
                foreach ($input['meta'] as $metaEntry) {
                    UserMeta::query()->updateOrCreate(
                        [
                            'user_id' => $targetUser->id,
                            'meta_key' => $metaEntry['meta_key'],
                        ],
                        [
                            'meta_value' => $metaEntry['meta_value'],
                            'position' => $metaEntry['position'] ?? 0,
                        ]
                    );
                }
            }

            if (array_key_exists('role_ids', $input) && is_array($input['role_ids'])) {
                $targetUser->roles()->sync($input['role_ids']);
                $systemRoleIds = Role::query()->whereIn('id', $input['role_ids'])
                    ->where('role_type', 'system')->pluck('id')->all();
                $targetUser->roleAssignments()->where('scope_type', 'global')->delete();
                foreach ($systemRoleIds as $roleId) {
                    $targetUser->roleAssignments()->create([
                        'role_id' => $roleId,
                        'scope_type' => 'global',
                        'status' => 'active',
                        'assigned_by' => $currentUserId,
                    ]);
                }
            }

            return $targetUser->refresh();
        });

        return $mergedUser;
    }
}
