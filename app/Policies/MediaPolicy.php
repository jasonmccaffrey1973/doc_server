<?php

namespace App\Policies;

use App\Authorization\AuthorizationService;
use App\Models\Media;
use App\Models\User;

class MediaPolicy
{
    public function __construct(private readonly AuthorizationService $authorization) {}

    public function viewAny(User $user): bool { return $this->authorization->allows($user, 'media.view'); }
    public function view(User $user, Media $media): bool
    {
        return $this->authorization->allows($user, 'media.view')
            || $media->user_id === $user->getKey();
    }
    public function create(User $user): bool { return $this->authorization->allows($user, 'media.manage'); }
    public function delete(User $user, Media $media): bool { return $this->authorization->allows($user, 'media.manage'); }
}
