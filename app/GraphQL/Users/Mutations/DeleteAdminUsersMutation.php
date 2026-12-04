<?php

namespace App\GraphQL\Users\Mutations;

use App\GraphQL\Users\UserAdministrationAuthorizer;
use App\Models\User;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Validator;
use Illuminate\Validation\ValidationException;

class DeleteAdminUsersMutation
{
    public function __construct(private readonly UserAdministrationAuthorizer $authorizer) {}

    /**
     * @param  array{ids: list<string>}  $args
     * @return array{success: bool, deletedCount: int}
     */
    public function __invoke(mixed $root, array $args): array
    {
        $this->authorizer->authorize();

        Validator::make($args, [
            'ids' => ['required', 'array', 'min:1'],
            'ids.*' => ['required', 'string', 'distinct', 'exists:users,id'],
        ])->validate();

        $currentUser = Auth::guard('sanctum')->user();
        $currentUserId = $currentUser?->getKey();
        if ($currentUserId !== null && in_array((string) $currentUserId, $args['ids'], true)) {
            throw ValidationException::withMessages([
                'ids' => ['You cannot delete your own account.'],
            ]);
        }

        $deletedCount = DB::transaction(function () use ($args): int {
            $users = User::query()->whereIn('id', $args['ids'])->get();
            $count = 0;

            foreach ($users as $user) {
                if ($user->delete()) {
                    $count++;
                }
            }

            return $count;
        });

        return [
            'success' => $deletedCount > 0,
            'deletedCount' => $deletedCount,
        ];
    }
}
