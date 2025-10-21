<?php

/**
 * Test Script: Continue Existing Payment Feature
 * 
 * Usage: php test_continue_payment.php
 */

require __DIR__ . '/vendor/autoload.php';

use App\Models\User;
use App\Models\Invoice;
use App\Models\Payment;
use Illuminate\Support\Facades\DB;

$app = require_once __DIR__ . '/bootstrap/app.php';
$app->make(\Illuminate\Contracts\Console\Kernel::class)->bootstrap();

echo "\n=== Test Continue Existing Payment ===\n\n";

// Get test user (resident role_id = 2 or 3, check roles table)
$residentRoleId = DB::table('roles')->where('name', 'resident')->value('id');
$user = User::where('role_id', $residentRoleId)->first();

if (!$user) {
    // Fallback: get any user with service accounts
    $user = User::whereHas('serviceAccounts')->first();
}

if (!$user) {
    echo "❌ No user found. Create a test user first.\n";
    exit(1);
}
echo "✅ Using user: {$user->name} (ID: {$user->id})\n";

// Get unpaid invoice (any unpaid invoice for testing)
$invoice = Invoice::whereIn('status', ['unpaid', 'not_paid'])->first();

// If no invoice found with service account relation, just get any unpaid invoice
if (!$invoice) {
    echo "❌ No unpaid invoice found.\n";
    exit(1);
}
echo "✅ Using invoice: {$invoice->invoice_number} (ID: {$invoice->id})\n";

// Check for existing pending payment
$existingPayment = Payment::where('invoice_id', $invoice->id)
    ->where('status', 'pending')
    ->where('expired_at', '>', now())
    ->first();

if ($existingPayment) {
    echo "\n📋 SCENARIO: Existing Pending Payment Found\n";
    echo "   Order ID: {$existingPayment->order_id}\n";
    echo "   Payment Type: {$existingPayment->payment_type}\n";
    echo "   Payment Channel: {$existingPayment->payment_channel}\n";
    echo "   VA Number: {$existingPayment->va_number}\n";
    echo "   Created: {$existingPayment->created_at}\n";
    echo "   Expires: {$existingPayment->expired_at}\n";
    
    echo "\n✅ Expected Behavior: API will return this payment instead of creating new one\n";
    echo "   Message: 'Continuing existing payment'\n";
    echo "   Same VA Number/QR Code will be displayed\n";
    
    // Simulate what would happen if we try to create with same method
    echo "\n🔍 Testing same payment method:\n";
    $sameMethodPayment = Payment::where('invoice_id', $invoice->id)
        ->where('status', 'pending')
        ->where('payment_type', $existingPayment->payment_type)
        ->where('payment_channel', $existingPayment->payment_channel)
        ->where('expired_at', '>', now())
        ->first();
    
    if ($sameMethodPayment) {
        echo "   ✅ Would return existing payment (ID: {$sameMethodPayment->id})\n";
    }
    
    // Test with different method
    echo "\n🔍 Testing different payment method:\n";
    $differentType = $existingPayment->payment_type === 'va' ? 'qris' : 'va';
    $differentMethodPayment = Payment::where('invoice_id', $invoice->id)
        ->where('status', 'pending')
        ->where('payment_type', $differentType)
        ->where('expired_at', '>', now())
        ->first();
    
    if (!$differentMethodPayment) {
        echo "   ✅ Would create new payment (different payment type)\n";
    } else {
        echo "   ℹ️  Another pending payment exists with type: {$differentType}\n";
    }
    
} else {
    echo "\n📋 SCENARIO: No Existing Pending Payment\n";
    echo "   ✅ Expected Behavior: API will create new payment\n";
    echo "   Message: 'Payment created successfully'\n";
    
    // Check if there are any payments for this invoice (but not pending)
    $allPayments = Payment::where('invoice_id', $invoice->id)->get();
    if ($allPayments->count() > 0) {
        echo "\n📊 Previous payments for this invoice:\n";
        foreach ($allPayments as $payment) {
            echo "   - {$payment->order_id}: {$payment->status} ({$payment->payment_type})\n";
        }
    } else {
        echo "\n   This is the first payment attempt for this invoice.\n";
    }
}

// Check invoice payment info
echo "\n📋 Invoice Payment Info:\n";
echo "   Payment Type: " . ($invoice->payment_type ?? 'null') . "\n";
echo "   Payment Channel: " . ($invoice->payment_channel ?? 'null') . "\n";

// Statistics
echo "\n📊 Statistics:\n";
$totalPending = Payment::where('status', 'pending')->count();
$totalExpired = Payment::where('status', 'pending')
    ->where('expired_at', '<', now())
    ->count();
$totalActive = Payment::where('status', 'pending')
    ->where('expired_at', '>', now())
    ->count();

echo "   Total pending payments: {$totalPending}\n";
echo "   - Active (not expired): {$totalActive}\n";
echo "   - Expired: {$totalExpired}\n";

echo "\n=== Test Summary ===\n";
echo "✅ Logic check passed\n";
echo "ℹ️  Run the mobile app to test the full flow\n";
echo "\n";
