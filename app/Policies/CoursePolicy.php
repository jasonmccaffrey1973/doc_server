<?php

namespace App\Policies;

use App\Authorization\AuthorizationService;
use App\Models\Course;
use App\Models\User;
use App\Models\Organization;

class CoursePolicy
{
    public function __construct(private readonly AuthorizationService $authorization) {}

    public function viewAny(User $user): bool
    {
        return $this->authorization->allowsAnyCourse($user, 'courses.view');
    }

    public function view(User $user, Course $course): bool
    {
        return $this->authorization->allows($user, 'courses.view', $course);
    }

    public function create(User $user, Organization $organization): bool
    {
        return $this->authorization->allows($user, 'courses.create', $organization);
    }

    public function update(User $user, Course $course): bool
    {
        return $this->authorization->allows($user, 'courses.update', $course);
    }

    public function delete(User $user, Course $course): bool
    {
        return $this->authorization->allows($user, 'courses.delete', $course);
    }
}
