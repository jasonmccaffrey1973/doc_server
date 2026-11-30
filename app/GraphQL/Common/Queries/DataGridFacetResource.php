<?php

namespace App\GraphQL\Common\Queries;

use Illuminate\Database\Eloquent\Builder;
use Illuminate\Database\Eloquent\Model;

interface DataGridFacetResource
{
    /**
     * Return stable filter keys mapped to their supported backend fields.
     * Resource implementations may expose scalar columns or relationship-backed keys.
     *
     * @return array<string, string>
     */
    public function fields(): array;

    /**
     * Build the resource query with global search and all active filters applied.
     *
     * @param  array<string, mixed>  $args
     * @return Builder<Model>
     */
    public function query(array $args): Builder;

    /**
     * Return one paginated facet's options. Implementations define how the field is queried.
     *
     * @return array{
     *     options: array<int, array{value: string, label: string, count: int}>,
     *     totalCount: int,
     *     hasMore: bool,
     * }
     */
    public function facet(Builder $query, string $field, string $facetSearch, int $limit, int $offset): array;
}
