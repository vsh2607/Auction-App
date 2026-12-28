<?php

namespace Database\Seeders;

use App\Models\User;
use Illuminate\Database\Seeder;
use Illuminate\Support\Facades\Hash;

class UserSeeder extends Seeder
{
    public function run(): void
    {
        foreach (['user', 'admin'] as $role) {
            $prefix = 'SEED_' . strtoupper($role) . '_';
            $email = env($prefix . 'EMAIL');
            $password = env($prefix . 'PASSWORD');

            if (!$email || !$password) {
                continue;
            }

            $user = User::firstOrNew(['email' => $email]);
            if ($user->exists) {
                continue;
            }

            $user->name = env($prefix . 'NAME', ucfirst($role));
            $user->no_telp = env($prefix . 'NO_TELP', '');
            $user->password = Hash::make($password);
            $user->type = $role;
            $user->save();
        }
    }
}
