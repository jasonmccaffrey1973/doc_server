<?php

namespace App\GraphQL\Users;

use Illuminate\Auth\Access\AuthorizationException;
use Illuminate\Auth\AuthenticationException;
use Illuminate\Support\Facades\Auth;
use App\Authorization\AuthorizationService;

class UserAdministrationAuthorizer
{
    public function __construct(private readonly AuthorizationService $authorization) {}

    public function authorize(): void
    {
        $user = Auth::guard('sanctum')->user();
        if ($user === null) {
            throw new AuthenticationException('Unauthenticated.');
        }

        if (! $this->authorization->allows($user, 'users.manage')) {
            throw new AuthorizationException('You are not authorized to manage users.');
        }
    }
}
