<?php

namespace App\GraphQL\Courses\Mutations;

use App\Models\Lesson;
use Illuminate\Support\Facades\Validator;
use Illuminate\Support\Facades\Gate;

class DeleteLessonMutation
{
    /**
     * @param  array{id: string}  $args
     */
    public function __invoke(null $_, array $args): bool
    {
        Validator::make($args, [
            'id' => ['required', 'uuid'],
        ])->validate();

        $lesson = Lesson::query()->findOrFail((string) $args['id']);
        Gate::authorize('delete', $lesson);
        return (bool) $lesson->delete();
    }
}
