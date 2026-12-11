<?php

use App\Models\Organization;
use App\Models\Permission;
use App\Models\Role;
use App\Models\User;
use App\Models\UserOrganization;
use App\Models\UserRoleAssignment;
use Database\Seeders\AuthorizationSeeder;

beforeEach(function () {
    $this->seed(AuthorizationSeeder::class);
});

/**
 * Create a persisted user with an organization membership and an
 * organization-scoped custom role granting the given permission keys.
 */
function userWithOrgRole(string $key, array $allowKeys = [], array $denyKeys = []): User
{
    $user = User::factory()->create();
    $organization = Organization::query()->create(['name' => "Org for {$key}"]);
    UserOrganization::query()->create(['user_id' => $user->id, 'organization_id' => $organization->id]);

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

    UserRoleAssignment::query()->create([
        'user_id' => $user->id,
        'role_id' => $role->id,
        'scope_type' => 'organization',
        'scope_id' => $organization->id,
        'status' => 'active',
    ]);

    return $user;
}

function navigationItemNames(User $user): array
{
    return collect($user->navigationLinks())->pluck('name')->all();
}

test('system administrator sees all navigation items', function () {
    $admin = actingAsSystemAdmin();

    $names = navigationItemNames($admin);

    expect($names)->toContain('Users')
        ->and($names)->toContain('Courses')
        ->and($names)->toContain('Organizations');
});

test('user with only courses.view sees Courses but not Users, Organizations or Roles', function () {
    $user = userWithOrgRole('course_viewer', ['courses.view']);

    $names = navigationItemNames($user);

    expect($names)->toContain('Courses')
        ->and($names)->not->toContain('Users')
        ->and($names)->not->toContain('Organizations');

    $organizations = collect($user->navigationLinks())->firstWhere('name', 'Organizations');
    expect($organizations)->toBeNull();

    $courses = collect($user->navigationLinks())->firstWhere('name', 'Courses');
    $childNames = collect($courses['itemList'] ?? [])->pluck('name')->all();
    expect($childNames)->toContain('Courses')
        ->and($childNames)->not->toContain('Lessons');
});

test('user with no roles sees only ungated navigation items', function () {
    $user = User::factory()->create();

    $names = navigationItemNames($user);

    expect($names)->toContain('Home')
        ->and($names)->toContain('About')
        ->and($names)->toContain('Contact')
        ->and($names)->toContain('Dashboard')
        ->and($names)->not->toContain('Users')
        ->and($names)->not->toContain('Organizations');
});

test('deny effect hides a navigation item', function () {
    $user = userWithOrgRole('denied_viewer', [], ['courses.view']);

    $names = navigationItemNames($user);

    $courses = collect($user->navigationLinks())->firstWhere('name', 'Courses');
    $childNames = collect($courses['itemList'] ?? [])->pluck('name')->all();

    expect($names)->not->toContain('Users')
        ->and($childNames)->not->toContain('Courses')
        ->and($childNames)->toContain('Chapters');
});

test('user with lessons.view sees Editor but not Media Management', function () {
    $user = userWithOrgRole('lesson_editor', ['lessons.view']);

    $names = navigationItemNames($user);

    $documents = collect($user->navigationLinks())->firstWhere('name', 'Documents');
    $childNames = collect($documents['itemList'] ?? [])->pluck('name')->all();

    expect($childNames)->toContain('Editor')
        ->and($childNames)->not->toContain('Media Management');
});

test('navigation graphql query reflects the permission filtering', function () {
    $user = userWithOrgRole('course_viewer', ['courses.view']);
    $token = $user->createToken('navigation-test')->plainTextToken;

    $response = $this->postJson('/graphql', [
        'query' => 'query Navigation($token: String!) { navigation(token: $token) { name path } }',
        'variables' => ['token' => $token],
    ]);

    $response->assertSuccessful();

    $names = collect($response->json('data.navigation'))->pluck('name')->all();

    expect($names)->toContain('Courses')
        ->and($names)->not->toContain('Users');
});
