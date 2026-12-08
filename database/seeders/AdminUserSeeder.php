<?php

namespace Database\Seeders;

use App\Models\User;
use Illuminate\Database\Seeder;
use Illuminate\Support\Facades\Hash;

class AdminUserSeeder extends Seeder
{
    public function run(): void
    {
        $firstName = env('ADMIN_FIRST_NAME');
        $lastName = env('ADMIN_LAST_NAME');

        User::updateOrCreate(
            ['email' => env('ADMIN_EMAIL')],
            [
                // Legacy name column (still required by the database).
                'name' => trim("$firstName $lastName"),

                // New name fields.
                'given_name' => $firstName,
                'family_name' => $lastName,
                'suffix' => null,
                'title' => null,

                'username' => env('ADMIN_USERNAME'),
                'password' => Hash::make(env('ADMIN_PASSWORD')),
            ]
        );
    }
}
