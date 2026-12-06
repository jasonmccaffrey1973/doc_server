<?php

namespace App\GraphQL\Courses\Mutations;

use App\Models\ChapterLesson;
use Illuminate\Support\Facades\Validator;
use Illuminate\Support\Facades\Gate;
use App\Models\Chapter;
use App\Models\CourseLesson;

class RemoveCourseLessonFromChapterMutation
{
    /**
     * @param  array{chapter_id: string, course_lesson_id: string}  $args
     */
    public function __invoke(null $_, array $args): bool
    {
        Validator::make($args, [
            'chapter_id' => ['required', 'uuid', 'exists:chapters,id'],
            'course_lesson_id' => ['required', 'uuid', 'exists:course_lessons,id'],
        ])->validate();

        $chapter = Chapter::query()->findOrFail((string) $args['chapter_id']);
        $courseLesson = CourseLesson::query()->findOrFail((string) $args['course_lesson_id']);
        if ($chapter->course_id !== $courseLesson->course_id) {
            abort(422, 'The chapter and course lesson must belong to the same course.');
        }
        Gate::authorize('update', $courseLesson->course);
        return (bool) ChapterLesson::query()
            ->where('chapter_id', (string) $args['chapter_id'])
            ->where('course_lesson_id', (string) $args['course_lesson_id'])
            ->delete();
    }
}
