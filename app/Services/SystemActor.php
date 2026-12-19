<?php

namespace App\Services;

use App\Enums\Role;
use App\Models\User;
use Illuminate\Support\Str;

class SystemActor
{
    /**
     * Resolve a staff user to attribute automated system actions to.
     *
     * Falls back to creating a dedicated system administrator account when no
     * staff account exists yet (for example on a fresh installation).
     */
    public function resolve(): User
    {
        $actor = User::query()
            ->where('role', Role::Admin->value)
            ->orderBy('id')
            ->first();

        if ($actor !== null) {
            return $actor;
        }

        $actor = User::query()
            ->where('role', Role::Petugas->value)
            ->orderBy('id')
            ->first();

        if ($actor !== null) {
            return $actor;
        }

        return User::query()->firstOrCreate(
            ['email' => 'sistem@alpenliby.local'],
            [
                'name' => 'Sistem Perpustakaan',
                'password' => Str::random(40),
                'role' => Role::Admin,
                'is_active' => true,
            ],
        );
    }
}
