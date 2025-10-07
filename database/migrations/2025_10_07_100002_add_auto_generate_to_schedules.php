<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    /**
     * Run the migrations.
     */
    public function up(): void
    {
        Schema::table('schedules', function (Blueprint $table) {
            // Flag to enable/disable schedule
            $table->boolean('is_active')
                  ->default(true)
                  ->after('pickup_time')
                  ->comment('Apakah jadwal aktif');

            // Flag to auto-generate deliveries
            $table->boolean('auto_generate_delivery')
                  ->default(true)
                  ->after('is_active')
                  ->comment('Auto-generate waste deliveries');

            // Number of days to generate ahead
            $table->integer('generate_days_ahead')
                  ->default(7)
                  ->after('auto_generate_delivery')
                  ->comment('Generate berapa hari ke depan');
        });
    }

    /**
     * Reverse the migrations.
     */
    public function down(): void
    {
        Schema::table('schedules', function (Blueprint $table) {
            $table->dropColumn([
                'is_active',
                'auto_generate_delivery',
                'generate_days_ahead'
            ]);
        });
    }
};
