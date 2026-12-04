<?php

namespace Database\Seeders;

use App\Models\User;
use Illuminate\Database\Seeder;

class UserSeeder extends Seeder
{
    /**
     * Run the database seeds.
     */
    public function run(): void
    {
        User::factory()->create([
            'name' => 'Admin Blog',
            'email' => 'admin@miniblog.test',
            'password' => 'password',
            'role' => 'admin',
        ]);

        User::factory()->create([
            'name' => 'Ridha Rezeki',
            'email' => 'ridha@miniblog.test',
            'password' => 'password',
            'role' => 'author',
        ]);

        User::factory()->create([
            'name' => 'Aisyah Putri',
            'email' => 'aisyah@miniblog.test',
            'password' => 'password',
            'role' => 'author',
        ]);
    }
}
