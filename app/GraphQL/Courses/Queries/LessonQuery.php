<?php

namespace App\GraphQL\Courses\Queries;

use App\Models\Lesson;
use Illuminate\Support\Facades\Gate;

class LessonQuery
{
    /**
     * @param  array{id: string}  $args
     */
    public function __invoke(null $_, array $args): ?Lesson
    {
        $lesson = Lesson::query()->find((string) $args['id']);
        if ($lesson !== null) {
            Gate::authorize('view', $lesson);
        }
        return $lesson;
    }
}
