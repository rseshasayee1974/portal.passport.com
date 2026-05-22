<?php

namespace Database\Seeders;

use App\Models\User;
use App\Models\Application;
use App\Models\Role;
use App\Models\Permission;
use App\Models\UserApplication;
use Illuminate\Database\Seeder;
use Illuminate\Support\Facades\Hash;

class DatabaseSeeder extends Seeder
{
    /**
     * Seed the application's database.
     */
    public function run(): void
    {
        // 1. Seed Applications
        $apps = [
            [
                'app_name' => 'Modo Mines',
                'app_code' => 'modomines',
                'domain' => app()->environment('testing') ? 'https://sat.modomines.com' : 'http://localhost/portal.mmines.com',
                'description' => app()->environment('testing') ? 'test_external_token_123' : env('MODOMINES_API_TOKEN', 'eyJ0eXAiOiJKV1QiLCJhbGciOiJIUzI1NiJ9.WyJDdXJkUmljZSJd.WkjqqNrB0eZoSbd8OSTo1YsG_Z6Kn8ytTbl9uJdjHmQ')
            ],
            [
                'app_name' => 'Modo Fleets',
                'app_code' => 'modofleets',
                'domain' => 'https://modofleets.com',
                'description' => 'Logistics, fleet tracking, and transport scheduling.'
            ],
            [
                'app_name' => 'Modo Infra',
                'app_code' => 'modoinfra',
                'domain' => 'https://modoinfra.com',
                'description' => 'Infrastructure planning, assets and materials tracker.'
            ],
            [
                'app_name' => 'Modo RMC',
                'app_code' => 'modormc',
                'domain' => 'https://modormc.com',
                'description' => 'Ready Mix Concrete production and dispatch system.'
            ]
        ];

        foreach ($apps as $appData) {
            Application::updateOrCreate(
                ['app_code' => $appData['app_code']],
                $appData
            );
        }

        // 2. Seed Roles
        $roles = [
            ['role_name' => 'superadmin', 'description' => 'Full control over the SSO and all applications'],
            ['role_name' => 'admin', 'description' => 'Control over specific applications and operations'],
            ['role_name' => 'manager', 'description' => 'Management access in application scopes'],
            ['role_name' => 'user', 'description' => 'Standard user access to application dashboards'],
        ];

        foreach ($roles as $roleData) {
            Role::updateOrCreate(
                ['role_name' => $roleData['role_name']],
                $roleData
            );
        }

        // 3. Seed Permissions
        $permissions = [
            ['permission_name' => 'manage_users', 'description' => 'Ability to add, edit, or delete users'],
            ['permission_name' => 'manage_applications', 'description' => 'Ability to register or configure applications'],
            ['permission_name' => 'manage_roles', 'description' => 'Ability to edit roles and assign permissions'],
            ['permission_name' => 'view_audit_logs', 'description' => 'Ability to search and review system audit trails'],
        ];

        foreach ($permissions as $permissionData) {
            Permission::updateOrCreate(
                ['permission_name' => $permissionData['permission_name']],
                $permissionData
            );
        }

        // 4. Map Permissions to superadmin role
        $superadmin = Role::where('role_name', 'superadmin')->first();
        if ($superadmin) {
            $allPermissions = Permission::all();
            $superadmin->permissions()->sync($allPermissions->pluck('id'));
        }

        // 5. Seed Superadmin User
        $adminUser = User::updateOrCreate(
            ['email' => 'admin@onemodo.com'],
            [
                'name' => 'System Admin',
                'password' => Hash::make('Password123'),
                'phone' => '+919999999999',
                'status' => 'active'
            ]
        );

        // 6. Give Superadmin user access to all applications with role 'superadmin'
        $allApps = Application::all();
        foreach ($allApps as $app) {
            UserApplication::updateOrCreate(
                [
                    'email_address' => $adminUser->email,
                    'application_id' => $app->id
                ],
                [
                    'phone' => $adminUser->phone,
                    'role' => 'superadmin',
                    'status' => 'active'
                ]
            );
        }

        // 7. Seed standard Demo User
        $demoUser = User::updateOrCreate(
            ['email' => 'user@onemodo.com'],
            [
                'name' => 'Demo User',
                'password' => Hash::make('Password123'),
                'phone' => '+918888888888',
                'status' => 'active'
            ]
        );

        // Map Demo User to modomines as manager, and modofleets as user
        $minesApp = Application::where('app_code', 'modomines')->first();
        if ($minesApp) {
            UserApplication::updateOrCreate(
                [
                    'email_address' => $demoUser->email,
                    'application_id' => $minesApp->id
                ],
                [
                    'phone' => $demoUser->phone,
                    'role' => 'manager',
                    'status' => 'active'
                ]
            );
        }

        $fleetsApp = Application::where('app_code', 'modofleets')->first();
        if ($fleetsApp) {
            UserApplication::updateOrCreate(
                [
                    'email_address' => $demoUser->email,
                    'application_id' => $fleetsApp->id
                ],
                [
                    'phone' => $demoUser->phone,
                    'role' => 'user',
                    'status' => 'active'
                ]
            );
        }
    }
}
