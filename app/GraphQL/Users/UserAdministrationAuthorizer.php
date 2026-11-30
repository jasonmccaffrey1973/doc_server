<?php

namespace App\GraphQL\Users;

use Illuminate\Auth\Access\AuthorizationException;
use Illuminate\Auth\AuthenticationException;
use Illuminate\Support\Facades\Auth;

class UserAdministrationAuthorizer
{
    public function authorize(): void
    {
        $user = Auth::guard('sanctum')->user();
        if ($user === null) {
            throw new AuthenticationException('Unauthenticated.');
        }

        $allowedEmails = array_map(
            static fn (string $email): string => mb_strtolower(trim($email)),
            config('admin.user_emails', [])
        );

        if (! in_array(mb_strtolower($user->email), $allowedEmails, true)) {
            throw new AuthorizationException('You are not authorized to manage users.');
        }
    }
}
