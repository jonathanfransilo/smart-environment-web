<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::table('garbage_dumps', function (Blueprint $table) {
            // Wilayah
            $table->unsignedBigInteger('kecamatan_id')->nullable()->after('name');
            $table->unsignedBigInteger('kelurahan_id')->nullable()->after('kecamatan_id');
            $table->unsignedBigInteger('rw_id')->nullable()->after('kelurahan_id');
            
            // Koordinat
            $table->decimal('latitude', 10, 8)->nullable()->after('address');
            $table->decimal('longitude', 11, 8)->nullable()->after('latitude');
            
            // Kapasitas - rename existing to capacity_volume, add capacity_weight
            $table->decimal('capacity_weight', 12, 3)->nullable()->after('capacity')->comment('Kapasitas berat dalam kg');
            
            // Status
            $table->enum('status', ['active', 'inactive'])->default('active')->after('capacity_weight');
            
            // Foreign keys
            $table->foreign('kecamatan_id')->references('id')->on('areas')->nullOnDelete();
            $table->foreign('kelurahan_id')->references('id')->on('areas')->nullOnDelete();
            $table->foreign('rw_id')->references('id')->on('rws')->nullOnDelete();
        });

        // Rename capacity to capacity_volume
        Schema::table('garbage_dumps', function (Blueprint $table) {
            $table->renameColumn('capacity', 'capacity_volume');
        });

        // Update comment for capacity_volume
        Schema::table('garbage_dumps', function (Blueprint $table) {
            $table->decimal('capacity_volume', 12, 3)->nullable()->comment('Kapasitas volume dalam m³')->change();
        });
    }

    public function down(): void
    {
        Schema::table('garbage_dumps', function (Blueprint $table) {
            $table->renameColumn('capacity_volume', 'capacity');
        });

        Schema::table('garbage_dumps', function (Blueprint $table) {
            $table->dropForeign(['kecamatan_id']);
            $table->dropForeign(['kelurahan_id']);
            $table->dropForeign(['rw_id']);
            
            $table->dropColumn([
                'kecamatan_id',
                'kelurahan_id',
                'rw_id',
                'latitude',
                'longitude',
                'capacity_weight',
                'status',
            ]);
        });
    }
};
