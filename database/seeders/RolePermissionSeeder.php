<?php

namespace Database\Seeders;

use Illuminate\Database\Console\Seeds\WithoutModelEvents;
use Illuminate\Database\Seeder;
use Spatie\Permission\Models\Role;
use Spatie\Permission\Models\Permission;

class RolePermissionSeeder extends Seeder
{
    /**
     * Run the database seeds.
     */
    public function run(): void
    {
        // reset cached roles and permissions
    app(\Spatie\Permission\PermissionRegistrar::class)->forgetCachedPermissions();

        // Base permissions for core entities + areas
        $basePermissions = [
            'read_user', 'create_user', 'update_user', 'delete_user',
            'read_role', 'create_role', 'update_role', 'delete_role',
            'read_menu', 'create_menu', 'update_menu', 'delete_menu',
            'read_area', 'create_area', 'update_area', 'delete_area',
            'read_schedule', 'create_schedule', 'update_schedule', 'delete_schedule',
            // service accounts
            'read_service_account', 'create_service_account', 'update_service_account', 'delete_service_account',
            // wastes
            'read_waste', 'create_waste', 'update_waste', 'delete_waste',
            // pocket sizes
            'read_pocket_size', 'create_pocket_size', 'update_pocket_size', 'delete_pocket_size',
            // waste pricings
            'read_waste_pricing', 'create_waste_pricing', 'update_waste_pricing', 'delete_waste_pricing',
            // articles
            'read_article', 'create_article', 'update_article', 'delete_article',
            // invoices
            'read_invoice', 'create_invoice', 'update_invoice', 'delete_invoice',
            // payments
            'read_payment', 'create_payment', 'update_payment', 'delete_payment',
        ];

        // Create roles/permissions for both guards used by the app
        foreach (['api', 'web'] as $guard) {
            foreach ($basePermissions as $perm) {
                Permission::firstOrCreate(['name' => $perm, 'guard_name' => $guard]);
            }

            $adminRole = Role::firstOrCreate(['name' => 'admin', 'guard_name' => $guard]);
            $collectorRole = Role::firstOrCreate(['name' => 'collector', 'guard_name' => $guard]);
            $userRole = Role::firstOrCreate(['name' => 'warga', 'guard_name' => $guard]);

            // Admin has all permissions in each guard
            $adminRole->syncPermissions(Permission::where('guard_name', $guard)->pluck('name')->toArray());
        }
    }
}
