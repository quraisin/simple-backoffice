<?php

namespace Database\Seeders;

use App\Models\User;
use Illuminate\Database\Console\Seeds\WithoutModelEvents;
use Illuminate\Database\Seeder;
use Spatie\Permission\Models\Permission;
use Spatie\Permission\Models\Role;

class DatabaseSeeder extends Seeder
{
    use WithoutModelEvents;

    /**
     * Seed the application's database.
     */
    public function run(): void
    {
        $superAdminRole = Role::firstOrCreate([
            'name' => 'super-admin',
            'guard_name' => 'web',
        ]);

        Role::firstOrCreate([
            'name' => 'admin',
            'guard_name' => 'web',
        ]);

        $dashboardPermission = Permission::firstOrCreate([
            'name' => 'dashboard.access',
            'guard_name' => 'web',
        ]);

        $superAdmin = User::firstOrCreate(
            ['email' => 'superadmin@admin.com'],
            [
                'name' => 'Super Admin',
                'password' => 'behemoth140191',
            ],
        );

        $superAdmin->syncRoles([$superAdminRole]);

        if (! $superAdmin->hasDirectPermission($dashboardPermission)) {
            $superAdmin->givePermissionTo($dashboardPermission);
        }
    }
}
