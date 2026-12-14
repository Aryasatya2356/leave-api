<?php

namespace Database\Seeders;

use App\Enums\UserRole;
use App\Models\User;
use Illuminate\Database\Seeder;

class DatabaseSeeder extends Seeder
{
    public function run(): void
    {
        foreach (UserRole::cases() as $role) {
            $user = User::firstOrNew(['email' => "{$role->value}@demo.test"]);
            $user->name = 'Demo ' . ucfirst($role->value);
            $user->password = 'password123';
            $user->role = $role;
            $user->save();
        }
    }
}