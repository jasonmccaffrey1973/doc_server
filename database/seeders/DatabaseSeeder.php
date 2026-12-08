<?php

namespace Database\Seeders;

use App\Models\StorageLocation;
use App\Models\User;
use Illuminate\Database\Console\Seeds\WithoutModelEvents;
use Illuminate\Database\Seeder;

class DatabaseSeeder extends Seeder
{
    use WithoutModelEvents;

    /**
     * Seed the application's database.
     */
public function run(): void
{
    $this->call([
        AdminUserSeeder::class,
        AiProviderSeeder::class,
        AuthorizationSeeder::class,
    ]);

    // Generate QA users.
    User::factory(200)->create();

    StorageLocation::firstOrCreate(
        ['name' => 'Default Local Storage'],
        [
            'type' => 'local',
            'is_default' => true,
            'configuration' => null,
        ]
    );
}
}
