<?php

namespace Database\Seeders;

use App\Models\User;
use Illuminate\Database\Seeder;
use Illuminate\Support\Facades\Hash;

class AdminSeeder extends Seeder
{
    /**
     * Run the database seeds.
     */
    public function run(): void
    {
        // 1. Master Super Administrator (Full system oversight)
        User::updateOrCreate(
            ['email' => 'admin@ccalipacity.edu.ph'],
            [
                'name' => 'School Administrator',
                'first_name' => 'School',
                'last_name' => 'Administrator',
                'role' => 'admin',
                'admin_role' => User::ADMIN_ROLE_SUPER_ADMIN,
                'admin_permissions' => ['*'],
                'password' => Hash::make('password'),
                'is_active' => true,
            ]
        );

        // 2. School Secretary (Financial Management, Documents, Students, Announcements)
        User::updateOrCreate(
            ['email' => 'secretary@ccalipacity.edu.ph'],
            [
                'name' => 'Lovely Grace Katigbak',
                'first_name' => 'Lovely Grace',
                'last_name' => 'Katigbak',
                'role' => 'admin',
                'admin_role' => User::ADMIN_ROLE_SECRETARY,
                'admin_permissions' => User::ADMIN_ROLE_PRESETS[User::ADMIN_ROLE_SECRETARY],
                'password' => Hash::make('password'),
                'is_active' => true,
            ]
        );

        // 3. Finance Officer / Cashier (Financial Management & Financial Analytics)
        User::updateOrCreate(
            ['email' => 'cashier@ccalipacity.edu.ph'],
            [
                'name' => 'Jovi An Garcia',
                'first_name' => 'Jovi An',
                'last_name' => 'Garcia',
                'role' => 'admin',
                'admin_role' => User::ADMIN_ROLE_FINANCE,
                'admin_permissions' => User::ADMIN_ROLE_PRESETS[User::ADMIN_ROLE_FINANCE],
                'password' => Hash::make('password'),
                'is_active' => true,
            ]
        );

        // 4. Registrar (Academic Management, SIS, Documents, Schedules)
        User::updateOrCreate(
            ['email' => 'registrar@ccalipacity.edu.ph'],
            [
                'name' => 'Registrar Office',
                'first_name' => 'Academic',
                'last_name' => 'Registrar',
                'role' => 'admin',
                'admin_role' => User::ADMIN_ROLE_REGISTRAR,
                'admin_permissions' => User::ADMIN_ROLE_PRESETS[User::ADMIN_ROLE_REGISTRAR],
                'password' => Hash::make('password'),
                'is_active' => true,
            ]
        );
    }
}
