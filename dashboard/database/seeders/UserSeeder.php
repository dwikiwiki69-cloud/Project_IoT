<?php

namespace Database\Seeders;

use App\Enums\UserRole;
use App\Models\User;
use Illuminate\Database\Seeder;
use Illuminate\Support\Facades\Hash;

class UserSeeder extends Seeder
{
    public function run(): void
    {
        $users = [
            [
                'name' => 'Administrator',
                'email' => 'admin@iot.test',
                'role' => UserRole::Admin,
            ],
            [
                'name' => 'Operator Lapangan',
                'email' => 'operator@iot.test',
                'role' => UserRole::Operator,
            ],
            [
                'name' => 'Viewer',
                'email' => 'viewer@iot.test',
                'role' => UserRole::Viewer,
            ],
        ];

        foreach ($users as $user) {
            User::query()->updateOrCreate(
                ['email' => $user['email']],
                [
                    'name' => $user['name'],
                    'password' => Hash::make('password'),
                    'role' => $user['role'],
                    'is_active' => true,
                    'email_verified_at' => now('UTC'),
                ],
            );
        }
    }
}
