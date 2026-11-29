<?php

namespace App\Support;

use Spatie\Permission\Models\Permission;
use Spatie\Permission\PermissionRegistrar;

class PermissionCatalog
{
    /** @return array<string, array<string, string>> */
    public static function groups(): array
    {
        return [
            'Dashboard' => [
                'dashboard.access' => 'Akses dashboard',
            ],
            'Admin Management' => [
                'admin-management.view' => 'Lihat admin',
                'admin-management.create' => 'Tambah admin',
                'admin-management.update' => 'Ubah admin',
                'admin-management.delete' => 'Hapus admin',
                'admin-management.activate' => 'Aktifkan admin',
                'admin-management.deactivate' => 'Nonaktifkan admin',
                'admin-management.verify' => 'Verifikasi admin',
                'admin-management.reset-password' => 'Reset password admin',
            ],
            'Product Management' => [
                'products.view' => 'Lihat produk',
                'products.create' => 'Tambah produk',
                'products.update' => 'Ubah produk',
                'products.delete' => 'Hapus produk',
                'products.import' => 'Import produk',
                'products.export' => 'Export produk',
                'products.stock-adjust' => 'Penyesuaian stok',
            ],
            'Product Category Management' => [
                'product-categories.view' => 'Lihat kategori',
                'product-categories.create' => 'Tambah kategori',
                'product-categories.update' => 'Ubah kategori',
                'product-categories.delete' => 'Hapus kategori',
                'product-categories.restore' => 'Pulihkan kategori',
            ],
            'Cart Management' => [
                'carts.view' => 'Lihat cart',
                'carts.create' => 'Tambah cart',
                'carts.update' => 'Ubah cart',
                'carts.delete' => 'Hapus cart',
            ],
            'Customer Management' => [
                'customers.view' => 'Lihat customer',
                'customers.create' => 'Tambah customer',
                'customers.update' => 'Ubah customer',
                'customers.delete' => 'Hapus customer',
                'customers.restore' => 'Pulihkan customer',
            ],
            'Orders Management' => [
                'orders.view' => 'Lihat order',
                'orders.create' => 'Tambah order',
                'orders.update' => 'Ubah order',
                'orders.cancel' => 'Batalkan order',
            ],
        ];
    }

    /** @return array<int, string> */
    public static function names(): array
    {
        return collect(self::groups())->flatMap(fn (array $permissions) => array_keys($permissions))->all();
    }

    public static function ensureExists(): void
    {
        $registrar = app(PermissionRegistrar::class);
        $registrar->forgetCachedPermissions();

        foreach (self::names() as $name) {
            Permission::query()->firstOrCreate([
                'name' => $name,
                'guard_name' => 'web',
            ]);
        }

        $registrar->forgetCachedPermissions();
    }
}
