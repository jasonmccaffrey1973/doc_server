<?php

namespace App\GraphQL\Courses\Queries;

use App\Models\Course;
use Illuminate\Database\Eloquent\Collection;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Facades\Gate;
use Illuminate\Auth\AuthenticationException;
use App\Authorization\AuthorizationService;

class CoursesQuery
{
    public function __construct(private readonly AuthorizationService $authorization) {}
    /**
     * @param  array{status?: string, limit?: int, offset?: int}  $args
     * @return Collection<int, Course>
     */
    public function __invoke(null $_, array $args): Collection
    {
        Gate::authorize('viewAny', Course::class);
        $limit = max(1, min(100, (int) ($args['limit'] ?? 25)));
        $offset = max(0, (int) ($args['offset'] ?? 0));

        $query = Course::query()->orderByDesc('created_at');
        $user = Auth::guard('sanctum')->user();
        if (! $user) {
            throw new AuthenticationException('Authentication is required.');
        }
        $visibleIds = $this->authorization->visibleCourseIds($user, 'courses.view');
        if ($visibleIds !== null) {
            $query->whereIn('id', $visibleIds);
        }

        if (isset($args['status']) && $args['status'] !== '') {
            $query->where('status', (string) $args['status']);
        }

        return $query
            ->with(['chapters', 'courseLessons'])
            ->offset($offset)
            ->limit($limit)
            ->get();
    }
}
