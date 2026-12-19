<?php

namespace Database\Seeders;

use App\Enums\Role;
use App\Models\User;
use Illuminate\Database\Seeder;
use Illuminate\Support\Facades\Hash;

class UserSeeder extends Seeder
{
    /**
     * Seed initial administrator and staff accounts.
     */
    public function run(): void
    {
        User::query()->firstOrCreate(
            ['email' => 'admin@alpenliby.test'],
            [
                'name' => 'Administrator',
                'password' => Hash::make('password'),
                'role' => Role::Admin,
                'is_active' => true,
                'email_verified_at' => now(),
            ],
        );

        User::query()->firstOrCreate(
            ['email' => 'petugas@alpenliby.test'],
            [
                'name' => 'Petugas Perpustakaan',
                'password' => Hash::make('password'),
                'role' => Role::Petugas,
                'is_active' => true,
                'email_verified_at' => now(),
            ],
        );
    }
}
