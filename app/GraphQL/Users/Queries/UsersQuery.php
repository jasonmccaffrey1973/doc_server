<?php

namespace App\GraphQL\Users\Queries;

use App\Models\User;
use Nuwave\Lighthouse\Execution\ResolveInfo;
use Illuminate\Database\Eloquent\Builder;

class UsersQuery
{
    /**
     * Resolve the `users` query.
     * Supports pagination and sorting by name fields.
     *
     * @param  array{first?: int|null, after?: string|null, order?: string|null, sort?: string|null}  $args
     */
    public function __invoke($root, array $args, $context, ResolveInfo $resolveInfo)
    {
        $query = User::query();

        // Apply sorting if provided
        $order = $args['order'] ?? 'asc';
        $sort = $args['sort'] ?? 'family_name';

        // Default sort by family name for consistency
        if (!in_array($sort, $this->getOrderableColumns())) {
            $sort = 'family_name';
        }

        $query->orderBy($sort, $order);

        // Apply pagination if provided
        $first = $args['first'] ?? 10;
        $after = $args['after'] ?? null;

        if ($after) {
            try {
                $cursor = json_decode($after, true);
                if (isset($cursor['filter'], $cursor['operator'], $cursor['value'])) {
                    $query->where($cursor['filter'], $cursor['operator'], $cursor['value']);
                }
            } catch (\Exception $e) {
                // If cursor parsing fails, use default pagination
            }
        }

        $users = $query->limit($first)->get();

        return [
            'users' => $users,
            'edges' => $this->toEdges($users),
            'totalCount' => User::count(),
        ];
    }

    /**
     * Get the available orderable columns for users.
     */
    private function getOrderableColumns(): array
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

    /**
     * Convert users to edges for Cursor-based pagination.
     */
    private function toEdges(array $users): array
    {
        $edges = [];
        foreach ($users as $user) {
            $node = [
                'id' => $user->id,
                'givenName' => $user->given_name,
                'familyName' => $user->family_name,
                'email' => $user->email,
                'suffix' => $user->suffix,
                'title' => $user->title,
                'createdAt' => $user->created_at,
                'updatedAt' => $user->updated_at,
            ];

            $edges[] = [
                'cursor' => base64_encode($user->id),
                'node' => $node,
            ];
        }

        return $edges;
    }
}
