<?php

namespace App\GraphQL\Courses\Mutations;

use App\Models\Course;
use App\Models\Organization;
use Illuminate\Support\Facades\Validator;
use Illuminate\Support\Facades\Gate;

class CreateCourseMutation
{
    /**
     * @param  array{input: array{title: string, description?: string, status?: string}}  $args
     */
    public function __invoke(null $_, array $args): Course
    {
        Gate::authorize('create', Course::class);
        Validator::make($args['input'], [
            'organization_id' => ['required', 'uuid', 'exists:organizations,id'],
            'title' => ['required', 'string', 'max:255'],
            'description' => ['nullable', 'string'],
            'status' => ['nullable', 'string', 'in:draft,published,archived'],
        ])->validate();

        $organization = Organization::query()->findOrFail((string) $args['input']['organization_id']);
        Gate::authorize('create', [Course::class, $organization]);

        return Course::query()->create([
            'organization_id' => $organization->id,
            'title' => (string) $args['input']['title'],
            'description' => $args['input']['description'] ?? null,
            'status' => (string) ($args['input']['status'] ?? 'draft'),
        ]);
    }
}
