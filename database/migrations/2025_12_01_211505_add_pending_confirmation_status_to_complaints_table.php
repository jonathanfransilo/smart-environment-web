<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;
use Illuminate\Support\Facades\DB;

return new class extends Migration
{
    /**
     * Run the migrations.
     * Add 'pending_confirmation' status to complaints table
     * This status is used when collector has submitted proof but waiting for resident confirmation
     */
    public function up(): void
    {
        // Modify the status enum to include pending_confirmation
        DB::statement("ALTER TABLE complaints MODIFY COLUMN status ENUM('open', 'in_progress', 'pending_confirmation', 'resolved', 'rejected') DEFAULT 'open'");
    }

    /**
     * Reverse the migrations.
     */
    public function down(): void
    {
        // First update any pending_confirmation to in_progress before removing the enum value
        DB::statement("UPDATE complaints SET status = 'in_progress' WHERE status = 'pending_confirmation'");
        DB::statement("ALTER TABLE complaints MODIFY COLUMN status ENUM('open', 'in_progress', 'resolved', 'rejected') DEFAULT 'open'");
    }
};
