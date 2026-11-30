<?php

namespace App\GraphQL\Users\Mutations;

use App\Concerns\ProfileValidationRules;
use App\GraphQL\Users\UserAdministrationAuthorizer;
use App\Models\User;
use Illuminate\Support\Facades\Validator;

class UpdateAdminUserMutation
{
    use ProfileValidationRules;

    public function __construct(private readonly UserAdministrationAuthorizer $authorizer) {}

    /**
     * @param  array{id: string, input: array{name: string, username: string, email: string}}  $args
     */
    public function __invoke(mixed $root, array $args): User
    {
        $this->authorizer->authorize();
        $user = User::query()->findOrFail($args['id']);
        $input = $args['input'];

        Validator::make($input, $this->profileRules((string) $user->getKey()))->validate();
        $user->fill([
            'name' => $input['name'],
            'username' => $input['username'],
            'email' => $input['email'],
        ]);
        $user->save();

        return $user->refresh();
    }
}
