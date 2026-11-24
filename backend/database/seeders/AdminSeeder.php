<?php

namespace Database\Seeders;

use Illuminate\Database\Seeder;
use App\Models\User;

class AdminSeeder extends Seeder
{
    public function run(): void
    {
        User::updateOrCreate(
            ['phone' => '0911000000'],
            [
                'name' => 'Quiz Arena Admin',
                'password' => 'ChangeThisPassword123!',
                'role' => 'admin',
            ]
        );
    }
}
