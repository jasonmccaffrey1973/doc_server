<?php

namespace App\GraphQL\Courses\Queries;

use App\Models\ChapterLesson;
use Illuminate\Database\Eloquent\Collection;
use Illuminate\Support\Facades\Validator;
use Illuminate\Support\Facades\Gate;
use App\Models\Chapter;

class ChapterLessonsQuery
{
    /**
     * @param  array{chapter_id: string}  $args
     * @return Collection<int, ChapterLesson>
     */
    public function __invoke(null $_, array $args): Collection
    {
        Validator::make($args, [
            'chapter_id' => ['required', 'uuid', 'exists:chapters,id'],
        ])->validate();

        $chapter = Chapter::query()->findOrFail((string) $args['chapter_id']);
        Gate::authorize('view', $chapter->course);
        return ChapterLesson::query()
            ->with(['courseLesson.lesson'])
            ->where('chapter_id', (string) $args['chapter_id'])
            ->orderBy('position')
            ->get();
    }
}
