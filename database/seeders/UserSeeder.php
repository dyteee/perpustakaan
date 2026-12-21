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
            'name' => 'Bima',
            'email' => 'bima@gamelab.id',
            'password' => bcrypt('bima123'),
        ]);
    }
}
