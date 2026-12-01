<?php

namespace App\GraphQL\Users\Mutations;

use App\GraphQL\Users\UserAdministrationAuthorizer;
use App\Models\UserMeta;
use Illuminate\Support\Facades\Validator;

class UpdateUserMetaMutation
{
    public function __construct(private readonly UserAdministrationAuthorizer $authorizer) {}

    /** @param array{id: string, input: array{meta_key?: string, meta_value?: mixed, position?: int}} $args */
    public function __invoke(mixed $root, array $args): UserMeta
    {
        $this->authorizer->authorize();
        $meta = UserMeta::query()->findOrFail($args['id']);
        $input = $args['input'];

        Validator::make($input, [
            'meta_key' => ['sometimes', 'required', 'string', 'max:255'],
            'meta_value' => ['sometimes'],
            'position' => ['sometimes', 'integer', 'min:0'],
        ])->validate();

        $meta->fill($input)->save();

        return $meta->refresh();
    }
}
