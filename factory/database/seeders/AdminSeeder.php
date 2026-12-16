<?php

namespace Database\Seeders;

use Illuminate\Database\Seeder;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Hash;
use RuntimeException;

class AdminSeeder extends Seeder
{
    public function run(): void
    {
        $name = 'CEO';
        $email = 'ceo@venombrake.com';
        $role = 'Administrator / Owner';

        $existing = DB::table('users')->where('email', $email)->first();
        if ($existing) {
            if ($existing->name !== $name || $existing->role !== $role || !(bool) $existing->active) {
                throw new RuntimeException("An account already exists for {$email} but does not match the expected active owner account. No changes were made.");
            }

            return;
        }

        $password = config('app.ceo_admin_password');
        if (!is_string($password) || strlen($password) < 12) {
            throw new RuntimeException('Set CEO_ADMIN_PASSWORD to a password of at least 12 characters before running AdminSeeder.');
        }

        DB::table('users')->insert([
            'name' => $name,
            'email' => $email,
            'password' => Hash::make($password),
            'role' => $role,
            'active' => true,
            'created_at' => now(),
            'updated_at' => now(),
        ]);
    }
}
