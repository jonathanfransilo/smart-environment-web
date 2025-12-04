<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::table('garbage_dump_collector', function (Blueprint $table) {
            // Add unique constraint on collector_id to ensure 1 collector can only be assigned to 1 TPS
            $table->unique('collector_id', 'garbage_dump_collector_collector_unique');
        });
    }

    public function down(): void
    {
        Schema::table('garbage_dump_collector', function (Blueprint $table) {
            $table->dropUnique('garbage_dump_collector_collector_unique');
        });
    }
};
