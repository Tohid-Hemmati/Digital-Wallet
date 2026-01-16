<?php

namespace Database\Seeders;

use App\Models\User;
use App\Enums\UserRoleEnum;
use Illuminate\Database\Seeder;
use Illuminate\Support\Facades\Hash;

class UserSeeder extends Seeder
{
    public function run(): void
    {
        User::create([
            'name' => 'Admin User',
            'email' => 'admin@wallet.test',
            'password' => Hash::make('password'),
            'role' => UserRoleEnum::ADMIN,
            'email_verified_at' => now(),
        ]);

        User::factory()->count(10)->create([
            'role' => UserRoleEnum::USER,
            'email_verified_at' => now(),
        ]);

        User::factory()->count(3)->create([
            'role' => UserRoleEnum::USER,
            'email_verified_at' => null,
        ]);
    }
}
