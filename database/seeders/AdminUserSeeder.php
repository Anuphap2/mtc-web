<?php

namespace Database\Seeders;

use App\Models\User;
use Illuminate\Support\Facades\Hash;
use Illuminate\Database\Seeder;

class AdminUserSeeder extends Seeder
{

    public function run(): void
    {
        if (User::where('username', 'admin')->exists()) {
            return;
        }

        $password = $this->command?->secret('New admin password (minimum 15 characters)', false);
        if (!is_string($password) || mb_strlen($password) < 15) {
            throw new \RuntimeException('Admin password must contain at least 15 characters.');
        }

        User::create([
            'name' => 'Admin',
            'username' => 'admin', // <-- ตั้ง username
            'email' => null, // หรือใส่อีเมลก็ได้
            'password' => Hash::make($password),
        ]);
    }
}
