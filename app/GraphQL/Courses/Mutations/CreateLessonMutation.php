<?php

namespace App\GraphQL\Courses\Mutations;

use App\Models\Lesson;
use Illuminate\Support\Facades\Validator;
use Illuminate\Support\Facades\Gate;

class CreateLessonMutation
{
    /**
     * @param  array{input: array{title: string, content?: array<string, mixed>}}  $args
     */
    public function __invoke(null $_, array $args): Lesson
    {
        Gate::authorize('create', Lesson::class);
        Validator::make($args['input'], [
            'title' => ['required', 'string', 'max:255'],
            'content' => ['nullable', 'array'],
        ])->validate();

        return Lesson::query()->create([
            'title' => (string) $args['input']['title'],
            'content' => $args['input']['content'] ?? ['type' => 'doc', 'content' => []],
            'content_version' => 1,
        ]);
    }
}
