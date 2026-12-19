<?php

namespace Database\Seeders;

use App\Models\User;
use Illuminate\Database\Seeder;

class DatabaseSeeder extends Seeder
{
    public function run(): void
    {
        // Create demo accounts only if they do not exist.
        User::firstOrCreate(
            ['email' => 'admin@example.com'],
            [
                'name' => 'Admin Tester',
                'role' => 'admin',
                'password' => bcrypt('password'),
            ]
        );

        User::firstOrCreate(
            ['email' => 'staff@example.com'],
            [
                'name' => 'Staff Tester',
                'role' => 'staff',
                'password' => bcrypt('password'),
            ]
        );

        // Safe sample categories and books.
        $this->call([
            CategorySeeder::class,
            BookSeeder::class,
        ]);
    }
}
