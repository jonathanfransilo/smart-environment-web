<?php

/**
 * Test script untuk validasi Auto Delivery Generation
 * 
 * Run: php test_auto_delivery_generation.php
 */

echo "=== AUTO DELIVERY GENERATION TEST ===\n\n";

// Check if observers exist
echo "✓ Checking Observers...\n";

$serviceAccountObserver = file_exists(__DIR__ . '/app/Observers/ServiceAccountObserver.php');
$invoiceObserver = file_exists(__DIR__ . '/app/Observers/InvoiceObserver.php');

if ($serviceAccountObserver) {
    echo "  ✓ ServiceAccountObserver exists\n";
} else {
    echo "  ✗ ServiceAccountObserver NOT FOUND\n";
}

if ($invoiceObserver) {
    echo "  ✓ InvoiceObserver exists\n";
} else {
    echo "  ✗ InvoiceObserver NOT FOUND\n";
}

// Check if AppServiceProvider registers observers
echo "\n✓ Checking AppServiceProvider...\n";

$appServiceProvider = file_get_contents(__DIR__ . '/app/Providers/AppServiceProvider.php');

if (strpos($appServiceProvider, 'ServiceAccountObserver') !== false) {
    echo "  ✓ ServiceAccountObserver registered\n";
} else {
    echo "  ✗ ServiceAccountObserver NOT registered\n";
}

if (strpos($appServiceProvider, 'InvoiceObserver') !== false) {
    echo "  ✓ InvoiceObserver registered\n";
} else {
    echo "  ✗ InvoiceObserver NOT registered\n";
}

// Check if WasteDeliveryGeneratorService exists
echo "\n✓ Checking Dependencies...\n";

$generatorService = file_exists(__DIR__ . '/app/Services/WasteDeliveryGeneratorService.php');

if ($generatorService) {
    echo "  ✓ WasteDeliveryGeneratorService exists\n";
} else {
    echo "  ✗ WasteDeliveryGeneratorService NOT FOUND\n";
}

echo "\n=== TEST SUMMARY ===\n";

$allPassed = $serviceAccountObserver && $invoiceObserver && $generatorService && 
             strpos($appServiceProvider, 'ServiceAccountObserver') !== false &&
             strpos($appServiceProvider, 'InvoiceObserver') !== false;

if ($allPassed) {
    echo "✅ All checks passed! Auto Delivery Generation is ready.\n\n";
    echo "Next steps:\n";
    echo "1. Clear cache: php artisan cache:clear\n";
    echo "2. Clear config: php artisan config:clear\n";
    echo "3. Test by creating a service account via API\n";
    echo "4. Test by paying an invoice via API\n";
    echo "5. Check logs: tail -f storage/logs/laravel.log\n";
} else {
    echo "❌ Some checks failed. Please review the implementation.\n";
}

echo "\n";
