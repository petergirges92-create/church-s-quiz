<?php

namespace Database\Seeders;

use App\Models\User;
use Illuminate\Database\Seeder;
use Illuminate\Support\Facades\Hash;

class AdminUserSeeder extends Seeder
{
    public function run(): void
    {
        $username = env('ADMIN_SEED_USERNAME', 'admin');
        $password = env('ADMIN_SEED_PASSWORD', 'ChangeMe!123');

        if (User::query()->where('username', $username)->exists()) {
            $this->command->warn("Admin user [{$username}] already exists. Skipping.");
            return;
        }

        User::create([
            'name' => 'Church Admin',
            'username' => $username,
            'password' => Hash::make($password),
            'is_active' => true,
        ]);

        $this->command->info("Admin user created -> username: {$username} / password: {$password}");
        $this->command->warn('⚠️  CHANGE THIS PASSWORD IMMEDIATELY AFTER FIRST LOGIN.');
    }
}
