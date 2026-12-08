<?php

use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;

uses(RefreshDatabase::class);

beforeEach(function () {
    config(['admin.user_emails' => ['admin@example.test']]);

    $admin = new User;
    $admin->forceFill(['email' => 'admin@example.test']);
    $this->actingAs($admin, 'sanctum');
});

test('users and usersMeta search is case-insensitive', function () {
    User::factory()->create([
        'name' => 'Pat Smith',
        'username' => 'pat_smith',
        'email' => 'pat@example.com',
    ]);

    User::factory()->create([
        'name' => 'Alice Jones',
        'username' => 'alice_j',
        'email' => 'alice@example.com',
    ]);

    $query = '
        query Users($search: String) {
            users(first: 10, search: $search) {
                edges {
                    node {
                        id
                        name
                        email
                    }
                }
            }
            usersMeta(search: $search) {
                totalCount
                filteredCount
            }
        }
    ';

    $response = $this->postJson('/graphql', [
        'query' => $query,
        'variables' => ['search' => 'PAT'],
    ]);

    $response->assertOk()
        ->assertJsonCount(1, 'data.users.edges')
        ->assertJsonPath('data.users.edges.0.node.name', 'Pat Smith')
        ->assertJsonPath('data.usersMeta.totalCount', 2)
        ->assertJsonPath('data.usersMeta.filteredCount', 1);
});

test('users and usersMeta combine values within a field with OR and across fields with AND', function () {
    User::factory()->create(['name' => 'Abbie Nader', 'username' => 'abbie', 'email' => 'vpredovic@example.com']);
    User::factory()->create(['name' => 'Adriana Parisian', 'username' => 'adriana', 'email' => 'maxwell.kertzmann@example.net']);
    User::factory()->create(['name' => 'Aimee Kuhlman Sr.', 'username' => 'aimee', 'email' => 'lang.cathrine@example.com']);

    $query = '
        query Users($filters: [UsersFilter!]) {
            users(first: 10, filters: $filters) {
                edges {
                    node {
                        name
                        email
                    }
                }
            }
            usersMeta(filters: $filters) {
                totalCount
                filteredCount
            }
        }
    ';

    $response = $this->postJson('/graphql', [
        'query' => $query,
        'variables' => [
            'filters' => [
                ['field' => 'name', 'value' => 'Abbie Nader'],
                ['field' => 'name', 'value' => 'Adriana Parisian'],
                ['field' => 'name', 'value' => 'Aimee Kuhlman Sr.'],
                ['field' => 'email', 'value' => 'abbott.ephraim@example.com'],
                ['field' => 'email', 'value' => 'lang.cathrine@example.com'],
            ],
        ],
    ]);

    $response->assertOk()
        ->assertJsonCount(1, 'data.users.edges')
        ->assertJsonPath('data.users.edges.0.node.name', 'Aimee Kuhlman Sr.')
        ->assertJsonPath('data.users.edges.0.node.email', 'lang.cathrine@example.com')
        ->assertJsonPath('data.usersMeta.totalCount', 3)
        ->assertJsonPath('data.usersMeta.filteredCount', 1);
});

test('user query returns a single user and metadata by ID', function () {
    $user = User::factory()->create([
        'name' => 'Jane Doe',
        'username' => 'janedoe',
        'email' => 'jane@example.com',
    ]);

    $query = '
        query GetUser($id: ID!) {
            user(id: $id) {
                id
                name
                username
                email
                email_verified_at
                two_factor_confirmed_at
                created_at
                updated_at
                activities {
                    id
                    activity_type
                }
            }
        }
    ';

    $response = $this->postJson('/graphql', [
        'query' => $query,
        'variables' => ['id' => $user->id],
    ]);

    $response->assertOk()
        ->assertJsonPath('data.user.id', $user->id)
        ->assertJsonPath('data.user.name', 'Jane Doe')
        ->assertJsonPath('data.user.username', 'janedoe')
        ->assertJsonPath('data.user.email', 'jane@example.com')
        ->assertJsonPath('data.user.activities', []);
});

test('users query supports sorting by LAST_NAME', function () {
    User::factory()->create(['name' => 'Zoe Adams', 'username' => 'zoe_adams', 'email' => 'zoe@example.com']);
    User::factory()->create(['name' => 'Aaron Zebra', 'username' => 'aaron_zebra', 'email' => 'aaron@example.com']);

    $query = '
        query UsersSorted($sort: UsersSortInput) {
            users(first: 10, sort: $sort) {
                edges {
                    node {
                        name
                    }
                }
            }
        }
    ';

    $ascResponse = $this->postJson('/graphql', [
        'query' => $query,
        'variables' => ['sort' => ['field' => 'LAST_NAME', 'direction' => 'ASC']],
    ]);

    $ascResponse->assertOk()
        ->assertJsonPath('data.users.edges.0.node.name', 'Zoe Adams')
        ->assertJsonPath('data.users.edges.1.node.name', 'Aaron Zebra');

    $descResponse = $this->postJson('/graphql', [
        'query' => $query,
        'variables' => ['sort' => ['field' => 'LAST_NAME', 'direction' => 'DESC']],
    ]);

    $descResponse->assertOk()
        ->assertJsonPath('data.users.edges.0.node.name', 'Aaron Zebra')
        ->assertJsonPath('data.users.edges.1.node.name', 'Zoe Adams');
});
