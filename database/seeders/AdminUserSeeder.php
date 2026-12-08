<?php

namespace Database\Seeders;

use App\Models\User;
use Illuminate\Database\Seeder;
use Illuminate\Support\Facades\Hash;

class AdminUserSeeder extends Seeder
{
    public function run(): void
    {
        User::firstOrCreate(
            ['username' => 'admin_laporan'],
            [
                'name' => 'Admin Pengelola Laporan',
                'email' => 'admin@sikasir.test',
                'password' => Hash::make('Admin@2026'),
                'role' => 'admin',
                'access_scope' => 'both',
                'distributor_id' => null,
                'is_active' => true,
            ]
        );
    }
}
