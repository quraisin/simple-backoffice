<?php

namespace Database\Seeders;

use App\Models\User;
use App\Support\PermissionCatalog;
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

        PermissionCatalog::ensureExists();

        $superAdmin = User::firstOrCreate(
            ['email' => 'superadmin@admin.com'],
            [
                'name' => 'Super Admin',
                'password' => 'behemoth140191',
            ],
        );

        $superAdmin->syncRoles([$superAdminRole]);

        $superAdmin->givePermissionTo(Permission::where('name', 'dashboard.access')->where('guard_name', 'web')->firstOrFail());

        $superAdmin->givePermissionTo(
            Permission::query()
                ->where('guard_name', 'web')
                ->whereIn('name', array_filter(PermissionCatalog::names(), fn (string $name) => str_starts_with($name, 'products.')))
                ->get(),
        );

        $superAdmin->givePermissionTo(
            Permission::query()
                ->where('guard_name', 'web')
                ->whereIn('name', array_filter(PermissionCatalog::names(), fn (string $name) => str_starts_with($name, 'product-categories.')))
                ->get(),
        );

        $superAdmin->givePermissionTo(
            Permission::query()
                ->where('guard_name', 'web')
                ->whereIn('name', array_filter(PermissionCatalog::names(), fn (string $name) => str_starts_with($name, 'carts.')))
                ->get(),
        );

        $superAdmin->givePermissionTo(
            Permission::query()
                ->where('guard_name', 'web')
                ->whereIn('name', array_filter(PermissionCatalog::names(), fn (string $name) => str_starts_with($name, 'customers.')))
                ->get(),
        );

        $superAdmin->givePermissionTo(
            Permission::query()
                ->where('guard_name', 'web')
                ->whereIn('name', array_filter(PermissionCatalog::names(), fn (string $name) => str_starts_with($name, 'orders.')))
                ->get(),
        );

        $this->call(CustomerSeeder::class);
    }
}
