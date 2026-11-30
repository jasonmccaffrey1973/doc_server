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
