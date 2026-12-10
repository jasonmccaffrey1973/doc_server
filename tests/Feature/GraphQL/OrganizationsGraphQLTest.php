<?php

use App\Models\Organization;
use App\Models\Role;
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

test('organization supports primary contact user, addresses with contacts, available roles, and global delete protection', function () {
    actAsOrganizationAdmin();
    $contact = User::factory()->create(['name' => 'Org Contact', 'email' => 'contact@example.test']);
    $orgRole = Role::query()->create(['key' => 'org_admin', 'label' => 'Org Admin', 'role_type' => 'organization', 'is_active' => true]);
    $sysRole = Role::query()->create(['key' => 'system_admin', 'label' => 'System Admin', 'role_type' => 'system', 'is_active' => true]);

    $created = $this->postJson('/graphql', [
        'query' => 'mutation CreateOrganization($input: OrganizationInput!) {
            createOrganization(input: $input) {
                id
                is_global
                primaryContact { id givenName familyName email }
                addresses { id street city contact_name contact_email contact_phone is_primary }
                availableRoles { id key label }
            }
        }',
        'variables' => ['input' => [
            'name' => 'District One',
            'slug' => 'district-one',
            'primary_contact_user_id' => $contact->id,
            'addresses' => [[
                'type' => 'primary',
                'street' => '100 Main St',
                'city' => 'Nashville',
                'state' => 'TN',
                'postal_code' => '37201',
                'country' => 'US',
                'is_primary' => true,
                'contact_name' => 'Site Lead',
                'contact_email' => 'site@example.test',
                'contact_phone' => '555-0101',
            ]],
            'available_role_ids' => [$orgRole->id],
        ]],
    ]);

    $created->assertOk()
        ->assertJsonPath('data.createOrganization.is_global', false)
        ->assertJsonPath('data.createOrganization.primaryContact.id', $contact->id)
        ->assertJsonPath('data.createOrganization.addresses.0.contact_name', 'Site Lead')
        ->assertJsonPath('data.createOrganization.availableRoles.0.key', 'org_admin');

    $orgId = $created->json('data.createOrganization.id');

    $this->postJson('/graphql', [
        'query' => 'mutation SetRoles($organization_id: ID!, $role_ids: [ID!]!) { setOrganizationAvailableRoles(organization_id: $organization_id, role_ids: $role_ids) { id } }',
        'variables' => ['organization_id' => $orgId, 'role_ids' => [$sysRole->id]],
    ])->assertOk()->assertJsonStructure(['errors']);

    $globalOrg = Organization::query()->create([
        'name' => 'Global',
        'slug' => 'global',
        'is_global' => true,
    ]);

    $this->postJson('/graphql', [
        'query' => 'mutation DeleteOrganization($id: ID!) { deleteOrganization(id: $id) }',
        'variables' => ['id' => $globalOrg->id],
    ])->assertOk()->assertJsonStructure(['errors']);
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

test('organization supports primary contact user, addresses with contacts, available roles, and global delete protection', function () {
    actAsOrganizationAdmin();
    $contact = User::factory()->create(['name' => 'Org Contact', 'email' => 'contact@example.test']);
    $orgRole = Role::query()->create(['key' => 'org_admin', 'label' => 'Org Admin', 'role_type' => 'organization', 'is_active' => true]);
    $sysRole = Role::query()->create(['key' => 'system_admin', 'label' => 'System Admin', 'role_type' => 'system', 'is_active' => true]);

    $created = $this->postJson('/graphql', [
        'query' => 'mutation CreateOrganization($input: OrganizationInput!) {
            createOrganization(input: $input) {
                id
                is_global
                primaryContact { id givenName familyName email }
                addresses { id street city contact_name contact_email contact_phone is_primary }
                availableRoles { id key label }
            }
        }',
        'variables' => ['input' => [
            'name' => 'District One',
            'slug' => 'district-one',
            'primary_contact_user_id' => $contact->id,
            'addresses' => [[
                'type' => 'primary',
                'street' => '100 Main St',
                'city' => 'Nashville',
                'state' => 'TN',
                'postal_code' => '37201',
                'country' => 'US',
                'is_primary' => true,
                'contact_name' => 'Site Lead',
                'contact_email' => 'site@example.test',
                'contact_phone' => '555-0101',
            ]],
            'available_role_ids' => [$orgRole->id],
        ]],
    ]);

    $created->assertOk()
        ->assertJsonPath('data.createOrganization.is_global', false)
        ->assertJsonPath('data.createOrganization.primaryContact.id', $contact->id)
        ->assertJsonPath('data.createOrganization.addresses.0.contact_name', 'Site Lead')
        ->assertJsonPath('data.createOrganization.availableRoles.0.key', 'org_admin');

    $orgId = $created->json('data.createOrganization.id');

    $this->postJson('/graphql', [
        'query' => 'mutation SetRoles($organization_id: ID!, $role_ids: [ID!]!) { setOrganizationAvailableRoles(organization_id: $organization_id, role_ids: $role_ids) { id } }',
        'variables' => ['organization_id' => $orgId, 'role_ids' => [$sysRole->id]],
    ])->assertOk()->assertJsonStructure(['errors']);

    $globalOrg = Organization::query()->create([
        'name' => 'Global',
        'slug' => 'global',
        'is_global' => true,
    ]);

    $this->postJson('/graphql', [
        'query' => 'mutation DeleteOrganization($id: ID!) { deleteOrganization(id: $id) }',
        'variables' => ['id' => $globalOrg->id],
    ])->assertOk()->assertJsonStructure(['errors']);
});
