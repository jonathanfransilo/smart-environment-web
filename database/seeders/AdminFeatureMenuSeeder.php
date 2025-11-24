<?php

namespace Database\Seeders;

use App\Models\Menu;
use Illuminate\Database\Seeder;
use Illuminate\Support\Facades\DB;
use Spatie\Permission\Models\Permission;
use Spatie\Permission\Models\Role;

class AdminFeatureMenuSeeder extends Seeder
{
    public function run(): void
    {
        $adminRole = Role::firstOrCreate([
            'name' => 'admin',
            'guard_name' => 'web'
        ]);

        // Ensure we use the main "Menu Manajemen" as the single sidebar root for admin items
        $root = Menu::firstOrCreate([
            'nama_menu' => 'Menu Manajemen',
            'url' => '#',
            'parent_id' => '0',
        ], [
            'icon' => '',
            'urutan' => 1,
            'tipe_menu' => 'be',
        ]);

        // Remove old separate "Sirkular Admin" tree if it exists to avoid duplication
        if ($oldRoot = Menu::where('nama_menu', 'Sirkular Admin')->where('parent_id', '0')->first()) {
            $ids = collect([$oldRoot->id]);
            $processed = [];
            do {
                $batch = Menu::whereIn('parent_id', $ids->diff($processed))->pluck('id');
                $processed = $processed ? $processed->merge($ids) : collect($ids);
                $ids = $ids->merge($batch)->unique();
            } while ($batch->isNotEmpty());
            DB::table('role_has_menus')->whereIn('menu_id', $ids)->delete();
            // If permissions table has menu_id reference, clean it
            try { Permission::whereIn('menu_id', $ids)->delete(); } catch (\Throwable $e) {}
            Menu::whereIn('id', $ids)->delete();
        }

    $jadwal = $this->child($root, 'Jadwal Pengangkutan', '#', 'fas fa-calendar', 12);
        $this->child($jadwal, 'Daftar Jadwal', 'admin/schedules', '', 1);
        $this->child($jadwal, 'Kalender Jadwal', 'admin/schedules/calendar', '', 2);

    $tugas = $this->child($root, 'Penugasan Collector', '#', 'fas fa-user-check', 13);
        $this->child($tugas, 'Penugasan', 'admin/collector-assignments', '', 1);
        $this->child($tugas, 'Workload Collector', 'admin/collectors/workload', '', 2);

    $komplain = $this->child($root, 'Komplain', '#', 'fas fa-exclamation-triangle', 14);
        $this->child($komplain, 'Komplain', 'admin/complaints', '', 1);

    $operasional = $this->child($root, 'Operasional', '#', 'fas fa-truck', 15);
        $this->child($operasional, 'Monitor Pengambilan', 'admin/pickups/monitor', '', 1);
        $this->child($operasional, 'Pengangkutan ke TPS/TPA', 'admin/waste-carries', '', 2);
        $this->child($operasional, 'Daftar TPS/TPA', 'admin/garbage-dumps', '', 3);
        $this->child($operasional, 'Permintaan Luar Jadwal', 'admin/off-schedule-pickups', '', 4);

    $analitik = $this->child($root, 'Analitik', '#', 'fas fa-chart-line', 16);
        $this->child($analitik, 'Analitik Area', 'admin/analytics/areas', '', 1);

    $billing = $this->child($root, 'Pembayaran', '#', 'fas fa-file-invoice', 17);
        $this->child($billing, 'Invoices', 'admin/invoices', '', 1);
        $this->child($billing, 'Payments', 'admin/payments', '', 2);

    $master = $this->child($root, 'Master Data', '#', 'fas fa-database', 18);
        $this->child($master, 'Area', 'admin/areas', '', 1);
        $this->child($master, 'Akun Layanan', 'admin/service-accounts', '', 2);
        // Consolidated single menu: Sampah
        $this->child($master, 'Sampah', 'admin/wastes', '', 3);
        $this->child($master, 'Pengaturan', 'admin/settings', 'fas fa-cog', 20);

    $konten = $this->child($root, 'Konten & Logs', '#', 'fas fa-newspaper', 19);
        $this->child($konten, 'Artikel', 'admin/articles', '', 1);
        $this->child($konten, 'Audit Logs', 'admin/audit-logs', '', 2);

        // Attach minimal permissions by domain for visibility
        // Use givePermissionTo instead of syncPermissions to avoid overwriting existing permissions
        foreach ([
            'schedule','collector_assignment','complaint','waste_delivery','waste_collection','waste_carry','garbage_dump','invoice','payment','area','service_account','waste','pocket_size','waste_pricing','article','audit_log'
        ] as $entity) {
            foreach (['create','read','update','delete'] as $action) {
                $perm = Permission::firstOrCreate([
                    'name' => $action . '_' . $entity,
                    'guard_name' => 'web'
                ]);
                
                // Give permission to admin role if not already assigned
                if (!$adminRole->hasPermissionTo($perm)) {
                    $adminRole->givePermissionTo($perm);
                }
            }
        }

        // Attach created/updated menus (new sections under Menu Manajemen) to admin role
        $sections = collect([$jadwal->id, $tugas->id, $komplain->id, $operasional->id, $analitik->id, $billing->id, $master->id, $konten->id]);
        $childIds = Menu::whereIn('parent_id', $sections)->pluck('id');
        $attachIds = $sections->merge($childIds)->unique();
        foreach ($attachIds as $mid) {
            DB::table('role_has_menus')->updateOrInsert([
                'menu_id' => $mid,
                'role_id' => $adminRole->id,
            ], []);
        }
    }

    private function child(Menu $parent, string $name, string $url, string $icon, int $order): Menu
    {
        return Menu::firstOrCreate([
            'nama_menu' => $name,
            'url' => $url,
            'parent_id' => (string) $parent->id,
        ], [
            'icon' => $icon,
            'urutan' => $order,
            'tipe_menu' => 'be',
        ]);
    }
}
