<?php

namespace Database\Seeders;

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
        // User::factory(10)->create();

        // Create an admin user
        User::updateOrCreate(
            ['email' => 'admin@example.com'],
            [
                'name'     => 'System Admin',
                'password' => 'password', // Automatically hashed bycasts in User model
                'role'     => 'admin',
            ]
        );

        // Create normal user 1
        User::updateOrCreate(
            ['email' => 'user1@example.com'],
            [
                'name'     => 'John Doe',
                'password' => 'password',
                'role'     => 'user',
            ]
        );

        // Create normal user 2
        User::updateOrCreate(
            ['email' => 'user2@example.com'],
            [
                'name'     => 'Jane Smith',
                'password' => 'password',
                'role'     => 'user',
            ]
        );
    }
}
