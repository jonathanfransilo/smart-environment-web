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
        Schema::table('waste_pricings', function (Blueprint $table) {
            // Add unique constraint for waste_id and pocket_size_id combination
            $table->unique(['waste_id', 'pocket_size_id'], 'waste_pricings_waste_size_unique');
        });
    }

    /**
     * Reverse the migrations.
     */
    public function down(): void
    {
        Schema::table('waste_pricings', function (Blueprint $table) {
            // Drop the unique constraint
            $table->dropUnique('waste_pricings_waste_size_unique');
        });
    }
};
