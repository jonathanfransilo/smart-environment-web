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
        Schema::table('invoices', function (Blueprint $table) {
            // Snap token for Snap payment (alternative to direct API)
            $table->string('snap_token')->nullable()->after('va_expiry_at');
            
            // Selected payment type by user
            $table->string('payment_type')->nullable()->after('snap_token');
            
            // Selected payment channel
            $table->string('payment_channel')->nullable()->after('payment_type');
        });
    }

    /**
     * Reverse the migrations.
     */
    public function down(): void
    {
        Schema::table('invoices', function (Blueprint $table) {
            $table->dropColumn(['snap_token', 'payment_type', 'payment_channel']);
        });
    }
};
