<?php

namespace App\GraphQL\Courses\Mutations;

use App\Models\Chapter;
use Illuminate\Support\Facades\Validator;
use Illuminate\Support\Facades\Gate;

class DeleteChapterMutation
{
    /**
     * @param  array{id: string}  $args
     */
    public function __invoke(null $_, array $args): bool
    {
        Validator::make($args, [
            'id' => ['required', 'uuid'],
        ])->validate();

        $chapter = Chapter::query()->findOrFail((string) $args['id']);
        Gate::authorize('update', $chapter->course);
        return (bool) $chapter->delete();
    }
}
