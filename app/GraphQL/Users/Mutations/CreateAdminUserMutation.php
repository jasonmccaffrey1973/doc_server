<?php

namespace App\GraphQL\Users\Mutations;

use App\Concerns\PasswordValidationRules;
use App\Concerns\ProfileValidationRules;
use App\GraphQL\Users\UserAdministrationAuthorizer;
use App\Models\User;
use Illuminate\Support\Facades\Validator;

class CreateAdminUserMutation
{
    use PasswordValidationRules;
    use ProfileValidationRules;

    public function __construct(private readonly UserAdministrationAuthorizer $authorizer) {}

    /**
     * @param  array{input: array{name: string, username: string, email: string, password: string, password_confirmation: string}}  $args
     */
    public function __invoke(mixed $root, array $args): User
    {
        $this->authorizer->authorize();
        $input = $args['input'];

        Validator::make($input, [
            ...$this->profileRules(),
            'password' => $this->passwordRules(),
            'password_confirmation' => ['required', 'same:password'],
        ])->validate();

        return User::create([
            'name' => $input['name'],
            'username' => $input['username'],
            'email' => $input['email'],
            'password' => $input['password'],
        ]);
    }
}
