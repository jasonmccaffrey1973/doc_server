<?php

namespace App\GraphQL\Users\Queries;

use App\GraphQL\Users\UserAdministrationAuthorizer;
use App\Models\User;
use App\Models\UserMeta;
use Illuminate\Database\Eloquent\Collection;

class UserMetadataQuery
{
    public function __construct(private readonly UserAdministrationAuthorizer $authorizer) {}

    /** @param array{user_id?: string} $args
     * @return Collection<int, UserMeta>
     */
    public function __invoke(mixed $root, array $args): Collection
    {
        $this->authorizer->authorize();
        $userId = $root instanceof User ? (string) $root->getKey() : ($args['user_id'] ?? '');

        return UserMeta::query()
            ->where('user_id', $userId)
            ->orderBy('meta_key')
            ->orderBy('position')
            ->orderBy('id')
            ->get();
    }
}
