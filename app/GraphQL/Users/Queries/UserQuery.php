<?php

namespace App\GraphQL\Users\Queries;

use App\GraphQL\Users\UserAdministrationAuthorizer;
use App\Models\User;
use Nuwave\Lighthouse\Execution\ResolveInfo;
use Illuminate\Database\Eloquent\Builder;

class UserQuery
{
    /**
     * Resolve a single user by ID (UUID).
     * Supports sorting by name fields.
     *
     * @param  array{id: string, order?: string|null, sort?: string|null}  $args
     */
    public function __construct(private readonly UserAdministrationAuthorizer $authorizer) {}

    /**
     * Get the available orderable columns for users.
     */
    public function getOrderableColumns(): array
    {
        return [
            'id',
            'given_name',
            'family_name',
            'email',
            'created_at',
            'updated_at',
        ];
    }

    public function __invoke(mixed $root, array $args, mixed $context, ResolveInfo $resolveInfo): ?User
    {
        $this->authorizer->authorize();

        $query = User::query();

        // Apply sorting if provided
        $order = $args['order'] ?? 'asc';
        $sort = $args['sort'] ?? 'id';

        $allowedSorts = ['id', 'given_name', 'family_name', 'email', 'created_at', 'updated_at'];
        if (!in_array($sort, $allowedSorts, true)) {
            $sort = 'id';
        }

        $query->orderBy($sort, $order);

        return $query->find($args['id']);
    }
}
