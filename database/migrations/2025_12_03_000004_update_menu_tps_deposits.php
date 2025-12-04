<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;
use Illuminate\Support\Facades\DB;

return new class extends Migration
{
    /**
     * Run the migrations.
     */
    public function up(): void
    {
        DB::table('menus')
            ->where('id', 19)
            ->update([
                'nama_menu' => 'Riwayat Setor Kolektor',
                'url' => 'admin/tps-deposits',
            ]);
    }

    /**
     * Reverse the migrations.
     */
    public function down(): void
    {
        DB::table('menus')
            ->where('id', 19)
            ->update([
                'nama_menu' => 'Pengangkutan ke TPS/TPA',
                'url' => 'admin/waste-carries',
            ]);
    }
};
