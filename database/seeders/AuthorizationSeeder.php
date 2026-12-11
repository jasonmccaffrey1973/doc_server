<?php

namespace Database\Seeders;

use App\Authorization\PermissionRegistry;
use App\Models\Organization;
use App\Models\Permission;
use App\Models\Role;
use App\Models\User;
use Illuminate\Database\Seeder;

class AuthorizationSeeder extends Seeder
{
    public function run(): void
    {
        foreach (PermissionRegistry::permissions() as $key => $definition) {
            Permission::query()->updateOrCreate(['key' => $key], [
                'resource' => $definition['resource'],
                'name' => $definition['name'] ?? null,
                'page_key' => $definition['page_key'] ?? $definition['resource'],
                'category' => $definition['category'] ?? null,
                'action' => $definition['action'] ?? null,
                'sort_order' => $definition['sort_order'] ?? 0,
                'is_delegable' => ! ($definition['global_only'] ?? false),
                'is_global_only' => $definition['global_only'] ?? false,
                'is_active' => true,
            ]);
        }

        $role = Role::query()->firstOrCreate(['key' => 'system_administrator'], [
            'slug' => 'system_administrator',
            'label' => 'System administrator',
            'description' => 'Full application access.',
            'role_type' => 'system',
            'scope' => 'global',
            'is_system' => true,
            'is_active' => true,
        ]);
        $role->permissions()->sync(Permission::query()->pluck('id'));

        $globalOrganization = Organization::query()->firstOrCreate(
            ['slug' => 'global'],
            [
                'name' => 'Global',
                'description' => 'Global administration organization for system-wide administrators.',
                'is_global' => true,
            ]
        );
        if (! $globalOrganization->is_global) {
            $globalOrganization->is_global = true;
            $globalOrganization->save();
        }
        $globalOrganization->availableRoles()->syncWithoutDetaching([$role->id]);

        $emails = array_map('mb_strtolower', config('admin.user_emails', []));
        User::query()->whereIn('email', $emails)->each(function (User $user) use ($role): void {
            $user->roleAssignments()->firstOrCreate([
                'role_id' => $role->id,
                'scope_type' => 'global',
                'scope_id' => null,
            ], ['status' => 'active']);
        });
    }
}
