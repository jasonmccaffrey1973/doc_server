<?php

use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;

uses(RefreshDatabase::class);

beforeEach(function () {
    config(['admin.user_emails' => ['admin@example.test']]);
});

test('user administration queries reject unauthenticated requests', function () {
    $response = $this->postJson('/graphql', [
        'query' => 'query { users(first: 1) { edges { node { id } } } }',
    ]);

    $response->assertOk()->assertJsonStructure(['errors']);
});

test('user administration rejects authenticated users outside the email allow-list', function () {
    $user = new User;
    $user->forceFill(['email' => 'regular@example.test']);
    $this->actingAs($user, 'sanctum');

    $response = $this->postJson('/graphql', [
        'query' => 'query { users(first: 1) { edges { node { id } } } }',
    ]);

    $response->assertOk()->assertJsonStructure(['errors']);
});

test('admin create creates a user without issuing an authentication token', function () {
    $admin = new User;
    $admin->forceFill(['email' => 'admin@example.test']);
    $this->actingAs($admin, 'sanctum');

    $response = $this->postJson('/graphql', [
        'query' => 'mutation CreateAdminUser($input: AdminCreateUserInput!) { createAdminUser(input: $input) { id name username email } }',
        'variables' => ['input' => [
            'name' => 'Taylor Admin Created',
            'username' => 'taylor_created',
            'email' => 'taylor-created@example.test',
            'password' => 'A-strong-test-password-123!',
            'password_confirmation' => 'A-strong-test-password-123!',
        ]],
    ]);

    $response->assertOk()
        ->assertJsonPath('data.createAdminUser.name', 'Taylor Admin Created')
        ->assertJsonPath('data.createAdminUser.username', 'taylor_created');

    $created = User::query()->where('email', 'taylor-created@example.test')->firstOrFail();
    expect($created->tokens()->count())->toBe(0);
    $this->assertDatabaseHas('users', ['id' => $created->id, 'email' => 'taylor-created@example.test']);
});

test('admin update allows unchanged identity values and rejects values used by another user', function () {
    $admin = new User;
    $admin->forceFill(['email' => 'admin@example.test']);
    $this->actingAs($admin, 'sanctum');

    $target = User::factory()->create(['username' => 'update_target', 'email' => 'target@example.test']);
    User::factory()->create(['username' => 'other_user', 'email' => 'other@example.test']);

    $query = 'mutation UpdateAdminUser($id: ID!, $input: AdminUpdateUserInput!) { updateAdminUser(id: $id, input: $input) { id name username email } }';

    $response = $this->postJson('/graphql', [
        'query' => $query,
        'variables' => ['id' => $target->id, 'input' => [
            'name' => $target->name,
            'username' => 'update_target',
            'email' => 'target@example.test',
        ]],
    ]);
    $response->assertOk()->assertJsonPath('data.updateAdminUser.id', $target->id);

    $this->postJson('/graphql', [
        'query' => $query,
        'variables' => ['id' => $target->id, 'input' => [
            'name' => $target->name,
            'username' => 'other_user',
            'email' => 'other@example.test',
        ]],
    ])->assertOk()->assertJsonStructure(['errors']);
});

test('admin delete removes multiple users and rejects deleting the current user', function () {
    $admin = User::factory()->create(['email' => 'admin@example.test']);
    $this->actingAs($admin, 'sanctum');

    $first = User::factory()->create();
    $second = User::factory()->create();

    $query = 'mutation DeleteAdminUsers($ids: [ID!]!) { deleteAdminUsers(ids: $ids) { success deletedCount } }';

    $response = $this->postJson('/graphql', [
        'query' => $query,
        'variables' => ['ids' => [$first->id, $second->id]],
    ]);

    $response->assertOk()
        ->assertJsonPath('data.deleteAdminUsers.success', true)
        ->assertJsonPath('data.deleteAdminUsers.deletedCount', 2);

    $this->assertDatabaseMissing('users', ['id' => $first->id]);
    $this->assertDatabaseMissing('users', ['id' => $second->id]);

    $this->postJson('/graphql', [
        'query' => $query,
        'variables' => ['ids' => [$admin->id]],
    ])->assertOk()->assertJsonStructure(['errors']);

    $this->assertDatabaseHas('users', ['id' => $admin->id]);
});

test('admin merge transfers identity, metadata, and removes source users atomically', function () {
    $admin = User::factory()->create(['email' => 'admin@example.test']);
    $this->actingAs($admin, 'sanctum');

    $target = User::factory()->create(['name' => 'Target User', 'username' => 'target_one', 'email' => 'target1@example.test']);
    $source = User::factory()->create(['name' => 'Source User', 'username' => 'source_two', 'email' => 'source2@example.test']);

    $query = 'mutation MergeAdminUsers($targetUserId: ID!, $sourceUserIds: [ID!]!, $input: AdminMergeUsersInput!) {
        mergeAdminUsers(targetUserId: $targetUserId, sourceUserIds: $sourceUserIds, input: $input) {
            id
            name
            username
            email
        }
    }';

    $response = $this->postJson('/graphql', [
        'query' => $query,
        'variables' => [
            'targetUserId' => $target->id,
            'sourceUserIds' => [$source->id],
            'input' => [
                'name' => 'Merged Name',
                'username' => 'source_two',
                'email' => 'source2@example.test',
                'meta' => [
                    ['meta_key' => 'profile.phone', 'meta_value' => '555-0100', 'position' => 0],
                ],
            ],
        ],
    ]);

    $response->assertOk()
        ->assertJsonPath('data.mergeAdminUsers.id', $target->id)
        ->assertJsonPath('data.mergeAdminUsers.name', 'Merged Name')
        ->assertJsonPath('data.mergeAdminUsers.username', 'source_two')
        ->assertJsonPath('data.mergeAdminUsers.email', 'source2@example.test');

    $this->assertDatabaseMissing('users', ['id' => $source->id]);
    $this->assertDatabaseHas('user_meta', ['user_id' => $target->id, 'meta_key' => 'profile.phone']);
});
