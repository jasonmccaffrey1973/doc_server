<?php

namespace App\GraphQL\Courses\Queries;

use App\Models\Course;
use Illuminate\Support\Facades\Gate;

class CourseQuery
{
    /**
     * @param  array{id: string}  $args
     */
    public function __invoke(null $_, array $args): ?Course
    {
        $course = Course::query()
            ->with(['chapters.courseLessons', 'courseLessons.lesson'])
            ->find((string) $args['id']);
        if ($course !== null) {
            Gate::authorize('view', $course);
        }
        return $course;
    }
}
