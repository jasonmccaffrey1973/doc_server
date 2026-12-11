<?php

return [
    // Permission catalog. The key is the permanent authorization identifier;
    // display metadata (name, page, category, ordering) exists for the UI only.
    // Maintained by PermissionCatalogSeeder via PermissionRegistry.
    'permissions' => [
        'dashboard.view' => [
            'resource' => 'dashboard', 'name' => 'View Dashboard', 'page_key' => 'dashboard',
            'category' => 'General', 'action' => 'view', 'sort_order' => 10,
        ],
        'organizations.view' => [
            'resource' => 'organizations', 'name' => 'View Organizations', 'page_key' => 'organizations',
            'category' => 'Organizations', 'action' => 'view', 'sort_order' => 10,
        ],
        'organizations.create' => [
            'resource' => 'organizations', 'name' => 'Create Organizations', 'page_key' => 'organizations',
            'category' => 'Organizations', 'action' => 'create', 'sort_order' => 20, 'global_only' => true,
        ],
        'organizations.manage' => [
            'resource' => 'organizations', 'name' => 'Manage Organizations', 'page_key' => 'organizations',
            'category' => 'Organizations', 'action' => 'update', 'sort_order' => 30,
        ],
        'organizations.manage_members' => [
            'resource' => 'organizations', 'name' => 'Manage Organization Members', 'page_key' => 'organizations',
            'category' => 'Organizations', 'action' => 'update', 'sort_order' => 40,
        ],
        'users.manage' => [
            'resource' => 'users', 'name' => 'Manage Users', 'page_key' => 'users',
            'category' => 'Administration', 'action' => 'update', 'sort_order' => 10, 'global_only' => true,
        ],
        'admin.roles.view' => [
            'resource' => 'roles', 'name' => 'View Roles', 'page_key' => 'admin.roles',
            'category' => 'Administration', 'action' => 'view', 'sort_order' => 20,
        ],
        'admin.roles.create' => [
            'resource' => 'roles', 'name' => 'Create Roles', 'page_key' => 'admin.roles',
            'category' => 'Administration', 'action' => 'create', 'sort_order' => 30,
        ],
        'admin.roles.update' => [
            'resource' => 'roles', 'name' => 'Update Roles', 'page_key' => 'admin.roles',
            'category' => 'Administration', 'action' => 'update', 'sort_order' => 40,
        ],
        'admin.roles.delete' => [
            'resource' => 'roles', 'name' => 'Delete Roles', 'page_key' => 'admin.roles',
            'category' => 'Administration', 'action' => 'delete', 'sort_order' => 50,
        ],
        'admin.roles.assign' => [
            'resource' => 'roles', 'name' => 'Assign Roles to Users', 'page_key' => 'admin.roles',
            'category' => 'Administration', 'action' => 'assign', 'sort_order' => 60,
        ],
        'admin.roles.manage_permissions' => [
            'resource' => 'roles', 'name' => 'Manage Role Permissions', 'page_key' => 'admin.roles',
            'category' => 'Administration', 'action' => 'update', 'sort_order' => 70,
        ],
        'courses.view' => [
            'resource' => 'courses', 'name' => 'View Courses', 'page_key' => 'courses',
            'category' => 'Courses', 'action' => 'view', 'sort_order' => 10,
        ],
        'courses.create' => [
            'resource' => 'courses', 'name' => 'Create Courses', 'page_key' => 'courses',
            'category' => 'Courses', 'action' => 'create', 'sort_order' => 20,
        ],
        'courses.update' => [
            'resource' => 'courses', 'name' => 'Update Courses', 'page_key' => 'courses',
            'category' => 'Courses', 'action' => 'update', 'sort_order' => 30,
        ],
        'courses.delete' => [
            'resource' => 'courses', 'name' => 'Delete Courses', 'page_key' => 'courses',
            'category' => 'Courses', 'action' => 'delete', 'sort_order' => 40,
        ],
        'courses.publish' => [
            'resource' => 'courses', 'name' => 'Publish Courses', 'page_key' => 'courses',
            'category' => 'Courses', 'action' => 'publish', 'sort_order' => 50,
        ],
        'lessons.view' => [
            'resource' => 'lessons', 'name' => 'View Lessons', 'page_key' => 'lessons',
            'category' => 'Courses', 'action' => 'view', 'sort_order' => 60,
        ],
        'lessons.create' => [
            'resource' => 'lessons', 'name' => 'Create Lessons', 'page_key' => 'lessons',
            'category' => 'Courses', 'action' => 'create', 'sort_order' => 70, 'global_only' => true,
        ],
        'lessons.update' => [
            'resource' => 'lessons', 'name' => 'Update Lessons', 'page_key' => 'lessons',
            'category' => 'Courses', 'action' => 'update', 'sort_order' => 80,
        ],
        'lessons.delete' => [
            'resource' => 'lessons', 'name' => 'Delete Lessons', 'page_key' => 'lessons',
            'category' => 'Courses', 'action' => 'delete', 'sort_order' => 90,
        ],
        'media.view' => [
            'resource' => 'media', 'name' => 'View Media', 'page_key' => 'media',
            'category' => 'Media', 'action' => 'view', 'sort_order' => 10, 'global_only' => true,
        ],
        'media.manage' => [
            'resource' => 'media', 'name' => 'Manage Media', 'page_key' => 'media',
            'category' => 'Media', 'action' => 'update', 'sort_order' => 20, 'global_only' => true,
        ],
    ],
];
