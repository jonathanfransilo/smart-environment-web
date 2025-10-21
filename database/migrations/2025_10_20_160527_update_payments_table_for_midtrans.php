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
        Schema::table('payments', function (Blueprint $table) {
            // Payment type (va, qris, ewallet, credit_card)
            $table->string('payment_type')->nullable()->after('payment_method');
            
            // Payment channel (bca_va, bni_va, gopay, shopeepay, qris, etc)
            $table->string('payment_channel')->nullable()->after('payment_type');
            
            // Midtrans order ID
            $table->string('order_id')->unique()->nullable()->after('payment_channel');
            
            // Payment status (pending, success, failed, expired)
            $table->enum('status', ['pending', 'success', 'failed', 'expired'])
                  ->default('pending')
                  ->after('order_id');
            
            // Snap token for Snap payment
            $table->string('snap_token')->nullable()->after('status');
            
            // Payment URL/deeplink for ewallet
            $table->text('payment_url')->nullable()->after('snap_token');
            
            // QR string for QRIS
            $table->text('qr_string')->nullable()->after('payment_url');
            
            // VA number for bank transfer
            $table->string('va_number')->nullable()->after('qr_string');
            
            // Payment expiry time
            $table->timestamp('expired_at')->nullable()->after('va_number');
            
            // Midtrans transaction details (JSON)
            $table->json('midtrans_response')->nullable()->after('expired_at');
        });
    }

    /**
     * Reverse the migrations.
     */
    public function down(): void
    {
        Schema::table('payments', function (Blueprint $table) {
            $table->dropColumn([
                'payment_type',
                'payment_channel',
                'order_id',
                'status',
                'snap_token',
                'payment_url',
                'qr_string',
                'va_number',
                'expired_at',
                'midtrans_response'
            ]);
        });
    }
};
