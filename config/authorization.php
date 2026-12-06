<?php

return [
    'permissions' => [
        'organizations.view' => ['resource' => 'organizations', 'global_only' => false],
        'organizations.manage' => ['resource' => 'organizations', 'global_only' => false],
        'organizations.create' => ['resource' => 'organizations', 'global_only' => true],
        'organizations.manage_members' => ['resource' => 'organizations', 'global_only' => false],
        'users.manage' => ['resource' => 'users', 'global_only' => true],
        'roles.assign' => ['resource' => 'roles', 'global_only' => false],
        'courses.view' => ['resource' => 'courses', 'global_only' => false],
        'courses.create' => ['resource' => 'courses', 'global_only' => false],
        'courses.update' => ['resource' => 'courses', 'global_only' => false],
        'courses.delete' => ['resource' => 'courses', 'global_only' => false],
        'lessons.view' => ['resource' => 'lessons', 'global_only' => false],
        'lessons.create' => ['resource' => 'lessons', 'global_only' => true],
        'lessons.update' => ['resource' => 'lessons', 'global_only' => false],
        'lessons.delete' => ['resource' => 'lessons', 'global_only' => false],
        'media.view' => ['resource' => 'media', 'global_only' => true],
        'media.manage' => ['resource' => 'media', 'global_only' => true],
    ],
];
