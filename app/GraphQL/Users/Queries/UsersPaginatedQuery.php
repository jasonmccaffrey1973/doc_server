<?php

namespace App\GraphQL\Users\Queries;

use App\GraphQL\Users\UserAdministrationAuthorizer;
use App\Models\User;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Validation\ValidationException;
use Nuwave\Lighthouse\Execution\ResolveInfo;

class UsersPaginatedQuery
{
    /**
     * Allowed filterable and facetable fields mapped to database columns.
     *
     * @var array<string, string>
     */
    public const FILTERABLE_FIELDS = [
        'name' => 'name',
        'username' => 'username',
        'email' => 'email',
        // New name fields
        'given_name' => 'given_name',
        'family_name' => 'family_name',
        'suffix' => 'suffix',
        'title' => 'title',
    ];

    /**
     * Resolve the paginated users query. Supports search, filters, and sorting.
     *
     * @param  array<string, mixed>  $args
     */
    public function __construct(private readonly UserAdministrationAuthorizer $authorizer) {}

    public function __invoke(mixed $root, array $args, mixed $context, ResolveInfo $resolveInfo): Builder
    {
        $this->authorizer->authorize();

        $query = self::applySearchAndFilters(User::query(), $args);
        $hasStableOrder = false;

        // Apply sorting if provided
        if (! empty($args['sort']) && is_array($args['sort']) && ! empty($args['sort']['field'])) {
            $direction = strtoupper((string) ($args['sort']['direction'] ?? 'ASC')) === 'DESC' ? 'DESC' : 'ASC';

            if ($args['sort']['field'] === 'LAST_NAME') {
                $query->orderByRaw("LOWER(REGEXP_REPLACE(TRIM(name), '^.*\\s+', '')) {$direction}");
                $query->orderBy('name', $direction);
                $query->orderBy('id', $direction);
                $hasStableOrder = true;
            } else {
                $fieldMap = [
                    'NAME' => 'name',
                    'EMAIL' => 'email',
                    'USERNAME' => 'username',
                    'CREATED_AT' => 'created_at',
                    // New name fields
                    'GIVEN_NAME' => 'given_name',
                    'FAMILY_NAME' => 'family_name',
                    'TITLE' => 'title',
                ];
                $column = $fieldMap[$args['sort']['field']] ?? null;
                if ($column) {
                    $query->orderBy($column, $direction);
                    $query->orderBy('id', $direction);
                    $hasStableOrder = true;
                }
            }
        }

        if (! $hasStableOrder) {
            $query->orderBy('id');
        }

        return $query;
    }

    /**
     * Apply search and validated filter criteria to a User query builder.
     *
     * @param  Builder<User>  $query
     * @param  array<string, mixed>  $args
     * @return Builder<User>
     */
    public static function applySearchAndFilters(Builder $query, array $args): Builder
    {
        if (! empty($args['search']) && is_string($args['search'])) {
            $search = "%{$args['search']}%";
            $query->where(function (Builder $q) use ($search) {
                $q->whereLike('name', $search, caseSensitive: false)
                    ->orWhereLike('email', $search, caseSensitive: false)
                    ->orWhereLike('username', $search, caseSensitive: false);
            });
        }

        if (! empty($args['filters']) && is_array($args['filters'])) {
            $groupedFilters = [];

            foreach ($args['filters'] as $filter) {
                if (! is_array($filter) || empty($filter['field']) || ! array_key_exists('value', $filter)) {
                    continue;
                }

                $field = (string) $filter['field'];
                $column = self::FILTERABLE_FIELDS[$field] ?? null;

                if ($column === null) {
                    throw ValidationException::withMessages([
                        'filters' => ["Invalid filter field: {$field}."],
                    ]);
                }

                $groupedFilters[$column][] = $filter['value'];
            }

            foreach ($groupedFilters as $column => $values) {
                $query->whereIn($column, $values);
            }
        }

        if (! empty($args['selections']) && is_array($args['selections'])) {
            foreach ($args['selections'] as $selection) {
                if (! is_array($selection) || empty($selection['field'])) {
                    continue;
                }

                $field = (string) $selection['field'];
                $column = self::FILTERABLE_FIELDS[$field] ?? null;
                if ($column === null) {
                    throw ValidationException::withMessages([
                        'selections' => ["Invalid selection field: {$field}."],
                    ]);
                }

                if (! empty($selection['none'])) {
                    $query->whereRaw('1 = 0');

                    continue;
                }

                $includeAll = (bool) ($selection['includeAll'] ?? false);
                $includeValues = array_values(array_unique($selection['includeValues'] ?? []));
                $includeSearches = array_values(array_unique(array_filter(
                    $selection['includeSearches'] ?? [],
                    static fn (mixed $value): bool => is_string($value) && trim($value) !== ''
                )));
                $excludeValues = array_values(array_unique($selection['excludeValues'] ?? []));

                if (! $includeAll) {
                    $query->where(function (Builder $selectionQuery) use ($column, $includeValues, $includeSearches): void {
                        $hasInclude = false;
                        if ($includeValues !== []) {
                            $selectionQuery->whereIn($column, $includeValues);
                            $hasInclude = true;
                        }

                        foreach ($includeSearches as $search) {
                            $pattern = "%{$search}%";
                            if ($hasInclude) {
                                $selectionQuery->orWhereLike($column, $pattern, caseSensitive: false);
                            } else {
                                $selectionQuery->whereLike($column, $pattern, caseSensitive: false);
                                $hasInclude = true;
                            }
                        }

                        if (! $hasInclude) {
                            $selectionQuery->whereRaw('1 = 0');
                        }
                    });
                }

                if ($excludeValues !== []) {
                    $query->whereNotIn($column, $excludeValues);
                }
            }
        }

        return $query;
    }
}
