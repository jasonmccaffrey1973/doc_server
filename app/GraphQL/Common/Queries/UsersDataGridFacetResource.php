<?php

namespace App\GraphQL\Common\Queries;

use App\GraphQL\Users\Queries\UsersPaginatedQuery;
use App\Models\User;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Support\Facades\DB;

class UsersDataGridFacetResource implements DataGridFacetResource
{
    private const UNIQUE_FACET_FIELDS = ['email', 'username'];

    /**
     * @return array<string, string>
     */
    public function fields(): array
    {
        return UsersPaginatedQuery::FILTERABLE_FIELDS;
    }

    /**
     * @param  array<string, mixed>  $args
     * @return Builder<User>
     */
    public function query(array $args): Builder
    {
        return UsersPaginatedQuery::applySearchAndFilters(User::query(), $args);
    }

    /**
     * @return array{
     *     options: array<int, array{value: string, label: string, count: int}>,
     *     totalCount: int,
     *     hasMore: bool,
     * }
     */
    public function facet(Builder $query, string $field, string $facetSearch, int $limit, int $offset): array
    {
        $column = $this->fields()[$field];
        $query->whereNotNull($column)->where($column, '!=', '');

        if ($facetSearch !== '') {
            $query->whereLike($column, "%{$facetSearch}%", caseSensitive: false);
        }

        if (in_array($field, self::UNIQUE_FACET_FIELDS, true)) {
            // Unique columns have a count of one per value; paginate directly from their index.
            $totalCount = (clone $query)->count($column);
            $rows = (clone $query)
                ->select($column.' as value')
                ->selectRaw('1 as aggregate_count')
                ->orderBy($column)
                ->offset($offset)
                ->limit($limit)
                ->get();
        } else {
            $groupedValues = (clone $query)
                ->select($column.' as value')
                ->selectRaw('COUNT(*) as aggregate_count')
                ->groupBy($column);

            $rows = DB::query()
                ->fromSub($groupedValues, 'facet_values')
                ->select(['value', 'aggregate_count'])
                ->selectRaw('COUNT(*) OVER () as total_count')
                ->orderByDesc('aggregate_count')
                ->orderBy('value')
                ->offset($offset)
                ->limit($limit)
                ->get();

            $totalCount = $rows->isNotEmpty()
                ? (int) $rows->first()->total_count
                : (clone $query)->distinct()->count($column);
        }

        $options = $rows->map(static function (object $row): array {
            $value = (string) $row->value;

            return [
                'value' => $value,
                'label' => $value,
                'count' => (int) $row->aggregate_count,
            ];
        })->all();

        return [
            'options' => $options,
            'totalCount' => $totalCount,
            'hasMore' => ($offset + count($options)) < $totalCount,
        ];
    }
}
