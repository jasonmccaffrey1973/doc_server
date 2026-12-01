<?php

use App\Models\Organization;
use App\Models\User;
use App\Models\UserOrganization;
use Illuminate\Foundation\Testing\RefreshDatabase;

uses(RefreshDatabase::class);

beforeEach(function () {
    config(['admin.user_emails' => ['admin@example.test']]);
});

function actAsOrganizationAdmin(): void
{
    $admin = new User;
    $admin->forceFill(['email' => 'admin@example.test']);
    test()->actingAs($admin, 'sanctum');
}

test('organization queries require an authorized administrator', function () {
    $this->postJson('/graphql', [
        'query' => 'query { organizations { id name } }',
    ])->assertOk()->assertJsonStructure(['errors']);
});

test('admin can create organizations and manage user memberships', function () {
    actAsOrganizationAdmin();
    $user = User::factory()->create();

    $created = $this->postJson('/graphql', [
        'query' => 'mutation CreateOrganization($input: OrganizationInput!) { createOrganization(input: $input) { id name slug description } }',
        'variables' => ['input' => [
            'name' => 'North District Education Agency',
            'slug' => 'north-district-education',
            'description' => 'Regional education organization',
        ]],
    ])->assertOk()->assertJsonPath('data.createOrganization.name', 'North District Education Agency');

    $organizationId = $created->json('data.createOrganization.id');
    $this->postJson('/graphql', [
        'query' => 'mutation UpdateOrganization($id: ID!, $input: OrganizationInput!) { updateOrganization(id: $id, input: $input) { id name slug } }',
        'variables' => ['id' => $organizationId, 'input' => [
            'name' => 'North District Agency',
            'slug' => 'north-district-education',
        ]],
    ])->assertOk()->assertJsonPath('data.updateOrganization.name', 'North District Agency');

    $this->postJson('/graphql', [
        'query' => 'query { organizations { id name } }',
    ])->assertOk()->assertJsonPath('data.organizations.0.name', 'North District Agency');

    $membershipQuery = 'mutation Assign($user: ID!, $organization: ID!) { assignUserToOrganization(user_id: $user, organization_id: $organization, role: "administrator", title: "Director") { id role title user { id } organization { id name } } }';

    $this->postJson('/graphql', [
        'query' => $membershipQuery,
        'variables' => ['user' => $user->id, 'organization' => $organizationId],
    ])->assertOk()
        ->assertJsonPath('data.assignUserToOrganization.role', 'administrator')
        ->assertJsonPath('data.assignUserToOrganization.title', 'Director')
        ->assertJsonPath('data.assignUserToOrganization.organization.name', 'North District Agency');

    $this->postJson('/graphql', [
        'query' => $membershipQuery,
        'variables' => ['user' => $user->id, 'organization' => $organizationId],
    ])->assertOk();

    expect(UserOrganization::query()->count())->toBe(1);

    $this->postJson('/graphql', [
        'query' => 'query Organization($id: ID!) { organization(id: $id) { id memberships { role title user { id } } } }',
        'variables' => ['id' => $organizationId],
    ])->assertOk()->assertJsonPath('data.organization.memberships.0.user.id', $user->id);

    $this->postJson('/graphql', [
        'query' => 'mutation RemoveMembership($user: ID!, $organization: ID!) { removeUserFromOrganization(user_id: $user, organization_id: $organization) }',
        'variables' => ['user' => $user->id, 'organization' => $organizationId],
    ])->assertOk()->assertJsonPath('data.removeUserFromOrganization', true);

    expect(UserOrganization::query()->count())->toBe(0);
});

test('deleting an organization cascades its memberships', function () {
    actAsOrganizationAdmin();
    $user = User::factory()->create();
    $organization = Organization::query()->create(['name' => 'Cascade Test Organization']);
    UserOrganization::query()->create([
        'user_id' => $user->id,
        'organization_id' => $organization->id,
    ]);

    $this->postJson('/graphql', [
        'query' => 'mutation DeleteOrganization($id: ID!) { deleteOrganization(id: $id) }',
        'variables' => ['id' => $organization->id],
    ])->assertOk()->assertJsonPath('data.deleteOrganization', true);

    expect(UserOrganization::query()->count())->toBe(0);
});
