<?php

use App\Authorization\AuthorizationService;
use App\Models\Organization;
use App\Models\Permission;
use App\Models\Role;
use App\Models\RolePermissionAudit;
use App\Models\User;
use App\Models\UserOrganization;
use App\Models\UserRoleAssignment;
use Database\Seeders\AuthorizationSeeder;
use Illuminate\Foundation\Testing\RefreshDatabase;

uses(RefreshDatabase::class);

beforeEach(function () {
    $this->seed(AuthorizationSeeder::class);
});

function actingAsSystemAdministrator(): User
{
    $user = User::factory()->create();
    $role = Role::query()->where('key', 'system_administrator')->firstOrFail();
    UserRoleAssignment::query()->create([
        'user_id' => $user->id,
        'role_id' => $role->id,
        'scope_type' => 'global',
        'scope_id' => null,
        'status' => 'active',
    ]);
    test()->actingAs($user, 'sanctum');

    return $user;
}

function createOrganizationRole(Organization $organization, string $key, array $allowKeys = [], array $denyKeys = []): Role
{
    $role = Role::query()->create([
        'key' => $key,
        'slug' => $key,
        'label' => ucfirst(str_replace('_', ' ', $key)),
        'role_type' => 'custom',
        'scope' => 'organization',
        'organization_id' => $organization->id,
        'is_active' => true,
    ]);

    foreach ($allowKeys as $permissionKey) {
        $role->permissions()->attach(
            Permission::query()->where('key', $permissionKey)->firstOrFail()->id,
            ['effect' => 'allow'],
        );
    }
    foreach ($denyKeys as $permissionKey) {
        $role->permissions()->attach(
            Permission::query()->where('key', $permissionKey)->firstOrFail()->id,
            ['effect' => 'deny'],
        );
    }

    return $role;
}

function actingAsOrganizationAdmin(Organization $organization): User
{
    $user = User::factory()->create();
    UserOrganization::query()->create(['user_id' => $user->id, 'organization_id' => $organization->id]);

    $role = createOrganizationRole($organization, 'org_admin', [
        'admin.roles.view',
        'admin.roles.create',
        'admin.roles.update',
        'admin.roles.delete',
        'admin.roles.manage_permissions',
        'courses.view',
        'courses.create',
    ]);
    UserRoleAssignment::query()->create([
        'user_id' => $user->id,
        'role_id' => $role->id,
        'scope_type' => 'organization',
        'scope_id' => $organization->id,
        'status' => 'active',
    ]);
    test()->actingAs($user, 'sanctum');

    return $user;
}

function createOrganization(string $name = 'ABC Training'): Organization
{
    return Organization::query()->create(['name' => $name, 'is_global' => false]);
}

test('permission catalog query requires authentication', function () {
    $this->postJson('/graphql', ['query' => 'query { permissions { key name } }'])
        ->assertOk()
        ->assertJsonStructure(['errors']);
});

test('permission catalog query is denied to members without role administration rights', function () {
    $user = User::factory()->create();
    $organization = createOrganization();
    UserOrganization::query()->create(['user_id' => $user->id, 'organization_id' => $organization->id]);
    $this->actingAs($user, 'sanctum');

    $this->postJson('/graphql', ['query' => 'query { permissions { key } }'])
        ->assertOk()
        ->assertJsonStructure(['errors']);
});

test('organization admin can read the permission catalog with metadata', function () {
    $organization = createOrganization();
    actingAsOrganizationAdmin($organization);

    $this->postJson('/graphql', ['query' => 'query { permissions { key name page_key category action sort_order } }'])
        ->assertOk()
        ->assertJsonFragment(['key' => 'admin.roles.view', 'page_key' => 'admin.roles', 'category' => 'Administration']);
});

test('grouped roles query returns global and organization roles for a system administrator', function () {
    $organization = createOrganization();
    createOrganizationRole($organization, 'course_manager', ['courses.view']);
    actingAsSystemAdministrator();

    $this->postJson('/graphql', ['query' => 'query { rolesGroupedByScope { globalRoles { key is_system } organizations { organization { name } roles { key } } } }'])
        ->assertOk()
        ->assertJsonPath('data.rolesGroupedByScope.globalRoles.0.key', 'system_administrator')
        ->assertJsonPath('data.rolesGroupedByScope.globalRoles.0.is_system', true)
        ->assertJsonPath('data.rolesGroupedByScope.organizations.0.organization.name', 'ABC Training')
        ->assertJsonPath('data.rolesGroupedByScope.organizations.0.roles.0.key', 'course_manager');
});

test('organization admin only sees their own organization and no global roles', function () {
    $ownOrganization = createOrganization('ABC Training');
    $otherOrganization = createOrganization('XYZ Learning');
    createOrganizationRole($ownOrganization, 'course_manager', ['courses.view']);
    createOrganizationRole($otherOrganization, 'instructor', ['courses.view']);
    actingAsOrganizationAdmin($ownOrganization);

    $data = $this->postJson('/graphql', ['query' => 'query { rolesGroupedByScope { globalRoles { key } organizations { organization { name } roles { key } } } }'])
        ->assertOk()
        ->json('data.rolesGroupedByScope');

    expect($data['globalRoles'])->toBe([]);
    expect(count($data['organizations']))->toBe(1);
    expect($data['organizations'][0]['organization']['name'])->toBe('ABC Training');
    expect($data['organizations'][0]['roles'][0]['key'])->toBe('course_manager');
});

test('organization admin can create a role within their organization', function () {
    $organization = createOrganization();
    actingAsOrganizationAdmin($organization);

    $this->postJson('/graphql', [
        'query' => 'mutation CreateRole($input: CreateRoleInput!) { createRole(input: $input) { key slug label scope role_type organization_id created_by } }',
        'variables' => ['input' => [
            'organization_id' => $organization->id,
            'key' => 'course_reviewer',
            'label' => 'Course Reviewer',
            'description' => 'Reviews course content.',
        ]],
    ])->assertOk()
        ->assertJsonPath('data.createRole.key', 'course_reviewer')
        ->assertJsonPath('data.createRole.slug', 'course_reviewer')
        ->assertJsonPath('data.createRole.scope', 'organization')
        ->assertJsonPath('data.createRole.role_type', 'custom');

    expect(Role::query()->where('key', 'course_reviewer')->firstOrFail()->created_by)->not->toBeNull();
});

test('organization admin cannot create a global role', function () {
    actingAsOrganizationAdmin(createOrganization());

    $this->postJson('/graphql', [
        'query' => 'mutation CreateRole($input: CreateRoleInput!) { createRole(input: $input) { id } }',
        'variables' => ['input' => ['key' => 'global_helper', 'label' => 'Global Helper']],
    ])->assertOk()->assertJsonStructure(['errors']);
});

test('updateRolePermissions stores allow and deny effects transactionally with an audit trail', function () {
    $organization = createOrganization();
    actingAsOrganizationAdmin($organization);
    $role = createOrganizationRole($organization, 'course_manager', ['courses.view']);
    $actor = auth('sanctum')->user();

    $this->postJson('/graphql', [
        'query' => 'mutation UpdateRolePermissions($role: ID!, $permissions: [PermissionAssignmentInput!]!) { updateRolePermissions(role_id: $role, permissions: $permissions) { key permissionAssignments { permission { key } effect } } }',
        'variables' => ['role' => $role->id, 'permissions' => [
            ['permission_key' => 'courses.view', 'effect' => 'ALLOW'],
            ['permission_key' => 'courses.create', 'effect' => 'ALLOW'],
            ['permission_key' => 'courses.update', 'effect' => 'DENY'],
        ]],
    ])->assertOk();

    $role = $role->fresh('permissions');
    expect($role->permissions->firstWhere('key', 'courses.view')->pivot->effect)->toBe('allow');
    expect($role->permissions->firstWhere('key', 'courses.create')->pivot->effect)->toBe('allow');
    expect($role->permissions->firstWhere('key', 'courses.update')->pivot->effect)->toBe('deny');
    expect($role->permissions->count())->toBe(3);

    $audits = RolePermissionAudit::query()->where('role_id', $role->id)->get();
    expect($audits->where('permission_key', 'courses.update')->first()->old_effect)->toBeNull();
    expect($audits->where('permission_key', 'courses.update')->first()->new_effect)->toBe('deny');
});

test('updateRolePermissions rejects granting a permission the actor does not hold but permits denying it', function () {
    $organization = createOrganization();
    actingAsOrganizationAdmin($organization);
    $role = createOrganizationRole($organization, 'course_manager');
    $mutation = 'mutation UpdateRolePermissions($role: ID!, $permissions: [PermissionAssignmentInput!]!) { updateRolePermissions(role_id: $role, permissions: $permissions) { key } }';

    $this->postJson('/graphql', [
        'query' => $mutation,
        'variables' => ['role' => $role->id, 'permissions' => [
            ['permission_key' => 'courses.delete', 'effect' => 'ALLOW'],
        ]],
    ])->assertOk()->assertJsonStructure(['errors']);

    $this->postJson('/graphql', [
        'query' => $mutation,
        'variables' => ['role' => $role->id, 'permissions' => [
            ['permission_key' => 'courses.delete', 'effect' => 'DENY'],
        ]],
    ])->assertOk()
        ->assertJsonPath('data.updateRolePermissions.key', 'course_manager');
    expect($role->fresh('permissions')->permissions->firstWhere('key', 'courses.delete')->pivot->effect)->toBe('deny');
});

test('system role permissions and system role deletion are protected', function () {
    $organization = createOrganization();
    actingAsOrganizationAdmin($organization);
    $systemRole = Role::query()->where('key', 'system_administrator')->firstOrFail();

    $this->postJson('/graphql', [
        'query' => 'mutation UpdateRolePermissions($role: ID!, $permissions: [PermissionAssignmentInput!]!) { updateRolePermissions(role_id: $role, permissions: $permissions) { id } }',
        'variables' => ['role' => $systemRole->id, 'permissions' => []],
    ])->assertOk()->assertJsonStructure(['errors']);

    $this->postJson('/graphql', [
        'query' => 'mutation DeleteRole($id: ID!) { deleteRole(id: $id) }',
        'variables' => ['id' => $systemRole->id],
    ])->assertOk()->assertJsonStructure(['errors']);
});

test('organization admin can delete a custom role and assignments cascade', function () {
    $organization = createOrganization();
    actingAsOrganizationAdmin($organization);
    $role = createOrganizationRole($organization, 'temporary_role', ['courses.view']);
    $member = User::factory()->create();
    UserRoleAssignment::query()->create([
        'user_id' => $member->id,
        'role_id' => $role->id,
        'scope_type' => 'organization',
        'scope_id' => $organization->id,
        'status' => 'active',
    ]);

    $this->postJson('/graphql', [
        'query' => 'mutation DeleteRole($id: ID!) { deleteRole(id: $id) }',
        'variables' => ['id' => $role->id],
    ])->assertOk()->assertJsonPath('data.deleteRole', true);

    expect(Role::query()->whereKey($role->id)->exists())->toBeFalse();
    expect(UserRoleAssignment::query()->where('role_id', $role->id)->exists())->toBeFalse();
});

test('updateRole renames a role but cannot deactivate a system role', function () {
    $organization = createOrganization();
    actingAsOrganizationAdmin($organization);
    $role = createOrganizationRole($organization, 'rename_me', ['courses.view']);
    $systemRole = Role::query()->where('key', 'system_administrator')->firstOrFail();
    $mutation = 'mutation UpdateRole($id: ID!, $input: UpdateRoleInput!) { updateRole(id: $id, input: $input) { label is_active } }';

    $this->postJson('/graphql', [
        'query' => $mutation,
        'variables' => ['id' => $role->id, 'input' => ['label' => 'Renamed Role', 'description' => 'Updated description']],
    ])->assertOk()
        ->assertJsonPath('data.updateRole.label', 'Renamed Role');

    $this->postJson('/graphql', [
        'query' => $mutation,
        'variables' => ['id' => $systemRole->id, 'input' => ['is_active' => false]],
    ])->assertOk()->assertJsonStructure(['errors']);
});

test('role query grants org admins access to their organization role but not global roles', function () {
    $organization = createOrganization();
    actingAsOrganizationAdmin($organization);
    $role = createOrganizationRole($organization, 'course_manager', ['courses.view']);
    $globalRole = Role::query()->where('key', 'system_administrator')->firstOrFail();

    $this->postJson('/graphql', ['query' => 'query Role($id: ID!) { role(id: $id) { key permissionAssignments { permission { key } effect } } }', 'variables' => ['id' => $role->id]])
        ->assertOk()
        ->assertJsonPath('data.role.key', 'course_manager')
        ->assertJsonPath('data.role.permissionAssignments.0.effect', 'ALLOW');

    $this->postJson('/graphql', ['query' => 'query Role($id: ID!) { role(id: $id) { key } }', 'variables' => ['id' => $globalRole->id]])
        ->assertOk()->assertJsonStructure(['errors']);
});

test('legacy setCustomRolePermissions still grants allow effects through the new updater', function () {
    $organization = createOrganization();
    actingAsSystemAdministrator();
    $role = createOrganizationRole($organization, 'legacy_role', ['courses.view']);

    $this->postJson('/graphql', [
        'query' => 'mutation SetCustomRolePermissions($role: ID!, $keys: [String!]!) { setCustomRolePermissions(role_id: $role, permission_keys: $keys) { key } }',
        'variables' => ['role' => $role->id, 'keys' => ['courses.view', 'courses.create']],
    ])->assertOk();

    $permissions = $role->fresh('permissions')->permissions;
    expect($permissions->count())->toBe(2);
    expect($permissions->firstWhere('key', 'courses.view')->pivot->effect)->toBe('allow');
});

test('explicit deny takes precedence over allow combined across roles', function () {
    $service = app(AuthorizationService::class);
    $organization = createOrganization();
    $user = User::factory()->create();
    UserOrganization::query()->create(['user_id' => $user->id, 'organization_id' => $organization->id]);

    $allowingRole = createOrganizationRole($organization, 'allowing_role', ['courses.view']);
    $denyingRole = createOrganizationRole($organization, 'denying_role', [], ['courses.view']);
    foreach ([$allowingRole, $denyingRole] as $role) {
        UserRoleAssignment::query()->create([
            'user_id' => $user->id,
            'role_id' => $role->id,
            'scope_type' => 'organization',
            'scope_id' => $organization->id,
            'status' => 'active',
        ]);
    }

    expect($service->allows($user, 'courses.view', $organization))->toBeFalse();
});

test('organization isolation keeps unrelated organization roles out of the evaluation', function () {
    $service = app(AuthorizationService::class);
    $ownOrganization = createOrganization('ABC Training');
    $otherOrganization = createOrganization('XYZ Learning');
    $user = User::factory()->create();
    UserOrganization::query()->create(['user_id' => $user->id, 'organization_id' => $ownOrganization->id]);

    $role = createOrganizationRole($otherOrganization, 'foreign_role', ['courses.view']);
    UserRoleAssignment::query()->create([
        'user_id' => $user->id,
        'role_id' => $role->id,
        'scope_type' => 'organization',
        'scope_id' => $otherOrganization->id,
        'status' => 'active',
    ]);

    expect($service->allows($user, 'courses.view', $otherOrganization))->toBeFalse();
    expect($service->allows($user, 'courses.view', $ownOrganization))->toBeFalse();
});

test('inherit (absent assignment) is denied by default', function () {
    $service = app(AuthorizationService::class);
    $organization = createOrganization();
    $user = User::factory()->create();
    UserOrganization::query()->create(['user_id' => $user->id, 'organization_id' => $organization->id]);

    createOrganizationRole($organization, 'viewer_role', ['courses.view']);
    $role = Role::query()->where('key', 'viewer_role')->firstOrFail();
    UserRoleAssignment::query()->create([
        'user_id' => $user->id,
        'role_id' => $role->id,
        'scope_type' => 'organization',
        'scope_id' => $organization->id,
        'status' => 'active',
    ]);

    expect($service->allows($user, 'courses.view', $organization))->toBeTrue();
    expect($service->allows($user, 'courses.delete', $organization))->toBeFalse();
});
