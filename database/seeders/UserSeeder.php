<?php

namespace Database\Seeders;

use Illuminate\Database\Seeder;
use App\Models\User;

class UserSeeder extends Seeder
{
    /**
     * Run the database seeds.
     */
    public function run(): void
    {
        User::create([
            'name' => 'Admin Lumina',
            'username' => 'admin',
            'email' => 'admin@lumina.com',
            'password' => bcrypt('admin123'),
            'role' => 'admin',
        ]);

        User::create([
            'name' => 'Bima',
            'username' => 'bima',
            'email' => 'bima@gamelab.id',
            'password' => bcrypt('bima123'),
            'role' => 'user',
        ]);
    }
}
