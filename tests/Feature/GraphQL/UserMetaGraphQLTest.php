<?php

use App\Models\User;
use App\Models\UserMeta;
use Illuminate\Foundation\Testing\RefreshDatabase;

uses(RefreshDatabase::class);

beforeEach(function () {
    config(['admin.user_emails' => ['admin@example.test']]);
    $admin = new User;
    $admin->forceFill(['email' => 'admin@example.test']);
    $this->actingAs($admin, 'sanctum');
});

test('admin can create, query, update, and delete repeatable user metadata', function () {
    $user = User::factory()->create();

    $createQuery = 'mutation CreateMeta($input: CreateUserMetaInput!) { createUserMeta(input: $input) { id user_id meta_key meta_value position } }';
    $first = $this->postJson('/graphql', [
        'query' => $createQuery,
        'variables' => ['input' => [
            'user_id' => $user->id,
            'meta_key' => 'phone',
            'meta_value' => ['number' => '+1-555-0100', 'type' => 'mobile', 'primary' => true],
        ]],
    ]);
    $first->assertOk()
        ->assertJsonPath('data.createUserMeta.meta_key', 'phone')
        ->assertJsonPath('data.createUserMeta.meta_value.number', '+1-555-0100')
        ->assertJsonPath('data.createUserMeta.position', 0);

    $firstId = $first->json('data.createUserMeta.id');
    $second = $this->postJson('/graphql', [
        'query' => $createQuery,
        'variables' => ['input' => [
            'user_id' => $user->id,
            'meta_key' => 'phone',
            'meta_value' => ['number' => '+1-555-0101', 'type' => 'office'],
            'position' => 1,
        ]],
    ])->assertOk();

    expect(UserMeta::query()->where('user_id', $user->id)->where('meta_key', 'phone')->count())->toBe(2);

    $this->postJson('/graphql', [
        'query' => 'query UserMetadata($userId: ID!) { userMetadata(user_id: $userId) { id meta_key meta_value position } }',
        'variables' => ['userId' => $user->id],
    ])->assertOk()
        ->assertJsonPath('data.userMetadata.0.id', $firstId)
        ->assertJsonPath('data.userMetadata.1.position', 1);

    $this->postJson('/graphql', [
        'query' => 'mutation UpdateMeta($id: ID!, $input: UpdateUserMetaInput!) { updateUserMeta(id: $id, input: $input) { id meta_value position } }',
        'variables' => ['id' => $firstId, 'input' => [
            'meta_value' => ['number' => '+1-555-0199', 'type' => 'mobile', 'primary' => true],
        ]],
    ])->assertOk()->assertJsonPath('data.updateUserMeta.meta_value.number', '+1-555-0199');

    $this->postJson('/graphql', [
        'query' => 'mutation DeleteMeta($id: ID!) { deleteUserMeta(id: $id) }',
        'variables' => ['id' => $second->json('data.createUserMeta.id')],
    ])->assertOk()->assertJsonPath('data.deleteUserMeta', true);

    expect(UserMeta::query()->where('user_id', $user->id)->count())->toBe(1);
});
