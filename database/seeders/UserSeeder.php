<?php

namespace Database\Seeders;

use App\Models\User;
use Illuminate\Database\Seeder;
use Illuminate\Support\Facades\Hash;

class UserSeeder extends Seeder
{
    public function run(): void
    {
        User::updateOrCreate(
            ['login' => 'admin'],
            [
                'name' => 'Администратор',
                'email' => 'admin@example.com',
                'role' => User::ROLE_ADMIN,
                'password' => Hash::make('toor'),
            ]
        );

        User::updateOrCreate(
            ['login' => 'analyst'],
            [
                'name' => 'Аналитик',
                'email' => 'analyst@example.com',
                'role' => User::ROLE_ANALYST,
                'password' => Hash::make('an@lyst-2026'),
            ]
        );
    }
}
