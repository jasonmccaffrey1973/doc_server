<?php

namespace App\GraphQL\Users\Mutations;

use App\GraphQL\Users\UserAdministrationAuthorizer;
use App\Models\UserMeta;
use Illuminate\Support\Facades\Validator;

class CreateUserMetaMutation
{
    public function __construct(private readonly UserAdministrationAuthorizer $authorizer) {}

    /** @param array{input: array{user_id: string, meta_key: string, meta_value: mixed, position?: int}} $args */
    public function __invoke(mixed $root, array $args): UserMeta
    {
        $this->authorizer->authorize();
        $input = $args['input'];

        Validator::make($input, [
            'user_id' => ['required', 'uuid', 'exists:users,id'],
            'meta_key' => ['required', 'string', 'max:255'],
            'meta_value' => ['present'],
            'position' => ['sometimes', 'integer', 'min:0'],
        ])->validate();

        return UserMeta::query()->create([
            'user_id' => $input['user_id'],
            'meta_key' => $input['meta_key'],
            'meta_value' => $input['meta_value'],
            'position' => $input['position'] ?? 0,
        ]);
    }
}
