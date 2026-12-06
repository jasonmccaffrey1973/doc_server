<?php

namespace App\Policies;

use App\Authorization\AuthorizationService;
use App\Models\Lesson;
use App\Models\User;

class LessonPolicy
{
    public function __construct(private readonly AuthorizationService $authorization) {}

    public function viewAny(User $user): bool { return $this->authorization->allows($user, 'lessons.view'); }
    public function view(User $user, Lesson $lesson): bool { return $this->authorization->allows($user, 'lessons.view', $lesson); }
    public function create(User $user): bool { return $this->authorization->allows($user, 'lessons.create'); }
    public function update(User $user, Lesson $lesson): bool { return $this->authorization->allows($user, 'lessons.update', $lesson); }
    public function delete(User $user, Lesson $lesson): bool { return $this->authorization->allows($user, 'lessons.delete', $lesson); }
}
