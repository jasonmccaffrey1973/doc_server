<?php

namespace App\GraphQL\Courses\Mutations;

use App\Models\Course;
use Illuminate\Support\Facades\Validator;
use Illuminate\Support\Facades\Gate;

class DeleteCourseMutation
{
    /**
     * @param  array{id: string}  $args
     */
    public function __invoke(null $_, array $args): bool
    {
        Validator::make($args, [
            'id' => ['required', 'uuid'],
        ])->validate();

        $course = Course::query()->findOrFail((string) $args['id']);
        Gate::authorize('delete', $course);
        return (bool) $course->delete();
    }
}
