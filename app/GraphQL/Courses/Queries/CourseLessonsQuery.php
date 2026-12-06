<?php

namespace App\GraphQL\Courses\Queries;

use App\Models\CourseLesson;
use Illuminate\Database\Eloquent\Collection;
use Illuminate\Support\Facades\Validator;
use Illuminate\Support\Facades\Gate;
use App\Models\Course;

class CourseLessonsQuery
{
    /**
     * @param  array{course_id: string}  $args
     * @return Collection<int, CourseLesson>
     */
    public function __invoke(null $_, array $args): Collection
    {
        Validator::make($args, [
            'course_id' => ['required', 'uuid', 'exists:courses,id'],
        ])->validate();

        $course = Course::query()->findOrFail((string) $args['course_id']);
        Gate::authorize('view', $course);
        return CourseLesson::query()
            ->with('lesson')
            ->where('course_id', (string) $args['course_id'])
            ->orderBy('created_at')
            ->get();
    }
}
