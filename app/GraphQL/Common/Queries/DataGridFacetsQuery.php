<?php

namespace App\GraphQL\Common\Queries;

use App\GraphQL\Users\UserAdministrationAuthorizer;
use Illuminate\Validation\ValidationException;
use Nuwave\Lighthouse\Execution\ResolveInfo;

class DataGridFacetsQuery
{
    private const MAX_LIMIT = 200;

    /**
     * Each resource explicitly supplies its filter allow-list and query behavior.
     * Add Courses or Media providers here when those resources adopt DataGrid facets.
     *
     * @var array<string, class-string<DataGridFacetResource>>
     */
    private const RESOURCE_PROVIDERS = [
        'users' => UsersDataGridFacetResource::class,
    ];

    public function __construct(private readonly UserAdministrationAuthorizer $authorizer) {}

    /**
     * Resolve distinct facet options and counts for each requested filterable field.
     *
     * @param  array<string, mixed>  $args
     * @return array<int, array{
     *     field: string,
     *     options: array<int, array{value: string, label: string, count: int}>,
     *     totalCount: int,
     *     hasMore: bool,
     * }>
     */
    public function __invoke(mixed $root, array $args, mixed $context, ResolveInfo $resolveInfo): array
    {
        $resource = (string) ($args['resource'] ?? 'users');
        $providerClass = self::RESOURCE_PROVIDERS[$resource] ?? null;
        if ($providerClass === null) {
            throw ValidationException::withMessages([
                'resource' => ["Unsupported datagrid resource: {$resource}."],
            ]);
        }

        $this->authorizer->authorize();

        $provider = app($providerClass);
        $fields = $args['fields'] ?? [];
        if (! is_array($fields)) {
            throw ValidationException::withMessages([
                'fields' => ['The fields argument must be an array.'],
            ]);
        }

        $allowedFields = $provider->fields();
        foreach ($fields as $field) {
            if (! is_string($field) || ! array_key_exists($field, $allowedFields)) {
                throw ValidationException::withMessages([
                    'fields' => ['Invalid facet field: '.(is_scalar($field) ? (string) $field : 'invalid').'.'],
                ]);
            }
        }

        $limit = max(1, min((int) ($args['limit'] ?? 50), self::MAX_LIMIT));
        $offset = max(0, (int) ($args['offset'] ?? 0));
        $facetSearch = is_string($args['facetSearch'] ?? null) ? trim($args['facetSearch']) : '';
        $filters = is_array($args['filters'] ?? null) ? $args['filters'] : [];
        $selections = is_array($args['selections'] ?? null) ? $args['selections'] : [];
        $search = is_string($args['search'] ?? null) ? $args['search'] : null;

        $facets = [];
        foreach ($fields as $field) {
            // Exclude this facet's own selection so its options stay selectable.
            $otherFilters = array_values(array_filter(
                $filters,
                fn (mixed $filter): bool => is_array($filter) && ($filter['field'] ?? null) !== $field
            ));
            $otherSelections = array_values(array_filter(
                $selections,
                fn (mixed $selection): bool => is_array($selection) && ($selection['field'] ?? null) !== $field
            ));

            $query = $provider->query([
                'search' => $search,
                'filters' => $otherFilters,
                'selections' => $otherSelections,
            ]);

            $facets[] = [
                'field' => $field,
                ...$provider->facet($query, $field, $facetSearch, $limit, $offset),
            ];
        }

        return $facets;
    }
}
