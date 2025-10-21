# Midtrans Production Setup Guide

Panduan lengkap untuk mengkonfigurasi Midtrans dari Sandbox (Testing) ke Production (Live).

## 📋 Table of Contents
- [Prerequisites](#prerequisites)
- [Midtrans Dashboard Setup](#midtrans-dashboard-setup)
- [Backend Configuration](#backend-configuration)
- [Webhook Configuration](#webhook-configuration)
- [Mobile App Configuration](#mobile-app-configuration)
- [Testing Production](#testing-production)
- [Troubleshooting](#troubleshooting)
- [Security Checklist](#security-checklist)

---

## Prerequisites

### 1. Midtrans Account Upgrade
- ✅ Verified Midtrans account
- ✅ Completed merchant verification (KYB - Know Your Business)
- ✅ Business documents submitted and approved
- ✅ Production environment activated

### 2. Server Requirements
- ✅ Production server with HTTPS (SSL Certificate)
- ✅ Valid domain name (e.g., api.yourdomain.com)
- ✅ Public IP address for webhook
- ✅ PHP 8.1+ with required extensions

---

## Midtrans Dashboard Setup

### Step 1: Access Production Environment

1. Login to [Midtrans Dashboard](https://dashboard.midtrans.com)
2. Switch to **Production** mode (top-right toggle)
3. Navigate to **Settings** → **Access Keys**

### Step 2: Get Production Credentials

Copy the following credentials:

```
Production Server Key: SB-Mid-server-XXXXXXXXXXXXXXXX
Production Client Key: SB-Mid-client-XXXXXXXXXXXXXXXX
Production Merchant ID: GXXXXXXXXX
```

⚠️ **IMPORTANT**: Keep these keys secure and never commit to Git!

### Step 3: Configure Payment Methods

1. Go to **Settings** → **Payment Settings**
2. Enable payment methods:
   - ✅ **Bank Transfer (Virtual Account)**
     - BCA Virtual Account
     - BNI Virtual Account
     - BRI Virtual Account
     - Permata Virtual Account
   - ✅ **QRIS**
   - ✅ **E-Wallet**
     - GoPay
     - ShopeePay
     - OVO
     - Dana

3. Set payment expiry time:
   - Recommended: **24 hours** for Virtual Account
   - Recommended: **15 minutes** for E-Wallet/QRIS

### Step 4: Setup Webhook URL

1. Go to **Settings** → **Configuration**
2. Set **Payment Notification URL**:
   ```
   https://your-production-domain.com/api/v1/payments/webhook
   ```

3. Set **Finish Redirect URL** (optional):
   ```
   https://your-mobile-app.com/payment-success
   ```

4. Set **Unfinish Redirect URL** (optional):
   ```
   https://your-mobile-app.com/payment-pending
   ```

5. Set **Error Redirect URL** (optional):
   ```
   https://your-mobile-app.com/payment-failed
   ```

### Step 5: Enable Webhook Notifications

1. Go to **Settings** → **Notification**
2. Enable these notification events:
   - ✅ **Payment Success (settlement)**
   - ✅ **Payment Pending**
   - ✅ **Payment Deny**
   - ✅ **Payment Expire**
   - ✅ **Payment Cancel**

3. Set HTTP Method: **POST**
4. Content-Type: **application/json**

---

## Backend Configuration

### Step 1: Update Environment Variables

Edit `.env` file on production server:

```env
# Midtrans Configuration - PRODUCTION
MIDTRANS_SERVER_KEY=SB-Mid-server-YOUR_PRODUCTION_KEY_HERE
MIDTRANS_CLIENT_KEY=SB-Mid-client-YOUR_PRODUCTION_KEY_HERE
MIDTRANS_MERCHANT_ID=GYOUR_MERCHANT_ID
MIDTRANS_IS_PRODUCTION=true
MIDTRANS_IS_SANITIZED=true
MIDTRANS_IS_3DS=true

# App Configuration
APP_ENV=production
APP_DEBUG=false
APP_URL=https://your-production-domain.com
```

### Step 2: Update `config/services.php`

Ensure configuration uses environment variables:

```php
'midtrans' => [
    'server_key' => env('MIDTRANS_SERVER_KEY'),
    'client_key' => env('MIDTRANS_CLIENT_KEY'),
    'merchant_id' => env('MIDTRANS_MERCHANT_ID'),
    'is_production' => env('MIDTRANS_IS_PRODUCTION', false),
    'is_sanitized' => env('MIDTRANS_IS_SANITIZED', true),
    'is_3ds' => env('MIDTRANS_IS_3DS', true),
],
```

### Step 3: Clear Configuration Cache

```bash
php artisan config:clear
php artisan cache:clear
php artisan config:cache
```

### Step 4: Re-enable Signature Validation

**CRITICAL**: Remove the temporary signature bypass in `PaymentController.php`:

Find this code in `webhook()` method:

```php
// TEMPORARILY DISABLED FOR TESTING - RE-ENABLE IN PRODUCTION!
// if ($receivedSignature !== $expectedSignature) {
//     Log::warning('Midtrans Webhook: Invalid signature', [
//         'order_id' => $orderId,
//         'expected' => $expectedSignature,
//         'received' => $receivedSignature
//     ]);
//     return response()->json(['message' => 'Invalid signature'], 403);
// }
```

**UNCOMMENT** to re-enable:

```php
// Verify signature
if ($receivedSignature !== $expectedSignature) {
    Log::warning('Midtrans Webhook: Invalid signature', [
        'order_id' => $orderId,
        'expected' => $expectedSignature,
        'received' => $receivedSignature
    ]);
    return response()->json(['message' => 'Invalid signature'], 403);
}
```

### Step 5: Verify Webhook Route

Ensure webhook route is **not protected** by auth middleware:

In `routes/api.php`:

```php
// Public webhook endpoint (no auth)
Route::post('/payments/webhook', [ResidentPaymentController::class, 'webhook']);
```

---

## Webhook Configuration

### Step 1: Setup Nginx/Apache

**Nginx Configuration** (recommended):

```nginx
server {
    listen 443 ssl http2;
    server_name your-production-domain.com;

    ssl_certificate /path/to/ssl/certificate.crt;
    ssl_certificate_key /path/to/ssl/private.key;

    root /var/www/html/public;
    index index.php;

    location / {
        try_files $uri $uri/ /index.php?$query_string;
    }

    location ~ \.php$ {
        fastcgi_pass unix:/var/run/php/php8.1-fpm.sock;
        fastcgi_index index.php;
        fastcgi_param SCRIPT_FILENAME $document_root$fastcgi_script_name;
        include fastcgi_params;
    }

    # Allow Midtrans IP addresses
    location /api/v1/payments/webhook {
        allow 103.127.16.0/23;  # Midtrans IP range
        allow 103.31.104.0/21;  # Midtrans IP range
        deny all;
        
        try_files $uri $uri/ /index.php?$query_string;
    }
}
```

**Apache Configuration**:

```apache
<VirtualHost *:443>
    ServerName your-production-domain.com
    DocumentRoot /var/www/html/public

    SSLEngine on
    SSLCertificateFile /path/to/ssl/certificate.crt
    SSLCertificateKeyFile /path/to/ssl/private.key

    <Directory /var/www/html/public>
        Options Indexes FollowSymLinks
        AllowOverride All
        Require all granted
    </Directory>

    # Allow Midtrans IP addresses for webhook
    <Location "/api/v1/payments/webhook">
        Require ip 103.127.16.0/23
        Require ip 103.31.104.0/21
    </Location>
</VirtualHost>
```

### Step 2: Test Webhook Accessibility

Test webhook endpoint is publicly accessible:

```bash
curl -X POST https://your-production-domain.com/api/v1/payments/webhook \
  -H "Content-Type: application/json" \
  -d '{"test": "webhook"}'
```

Should return HTTP 200 (even if signature validation fails).

### Step 3: Setup Firewall Rules

Allow incoming webhook requests from Midtrans IPs:

```bash
# UFW (Ubuntu)
sudo ufw allow from 103.127.16.0/23 to any port 443
sudo ufw allow from 103.31.104.0/21 to any port 443

# iptables
sudo iptables -A INPUT -s 103.127.16.0/23 -p tcp --dport 443 -j ACCEPT
sudo iptables -A INPUT -s 103.31.104.0/21 -p tcp --dport 443 -j ACCEPT
```

---

## Mobile App Configuration

### Step 1: Update API Base URL

Update `lib/services/api_config.dart` or equivalent:

```dart
class ApiConfig {
  // Production URL
  static const String baseUrl = 'https://your-production-domain.com/api/v1';
  
  // Midtrans Client Key (Production)
  static const String midtransClientKey = 'SB-Mid-client-YOUR_PRODUCTION_KEY';
}
```

### Step 2: Remove Debug/Test Code

Remove any test/debug code:

```dart
// Remove sandbox testing flags
// static const bool isSandbox = true;  // DELETE THIS
// static const bool enableLogging = true;  // DELETE THIS
```

### Step 3: Update Payment URLs

Ensure mobile app uses production URLs:

```dart
class MidtransConfig {
  static const String snapUrl = 'https://app.midtrans.com/snap/v1/transactions';
  // NOT: https://app.sandbox.midtrans.com
}
```

### Step 4: Build Production APK/IPA

**Android (APK/AAB):**

```bash
cd smart-environment-mobile

# Build release APK
flutter build apk --release

# Build App Bundle (for Play Store)
flutter build appbundle --release
```

**iOS (IPA):**

```bash
# Build iOS release
flutter build ios --release

# Or through Xcode:
# 1. Open ios/Runner.xcworkspace in Xcode
# 2. Select Product > Archive
# 3. Upload to App Store Connect
```

---

## Testing Production

### Test Payment Flow

1. **Create Test Payment** with small amount (Rp 10,000)
2. **Use Real Bank Account** for Virtual Account transfer
3. **Complete Payment** through mobile banking/ATM
4. **Verify Webhook** received and processed correctly
5. **Check Invoice Status** updated to "paid"
6. **Verify Mobile App** reflects payment success

### Test Payment Methods

Test each payment method:

- [ ] BCA Virtual Account
- [ ] BNI Virtual Account
- [ ] BRI Virtual Account
- [ ] Permata Virtual Account
- [ ] QRIS
- [ ] GoPay
- [ ] ShopeePay
- [ ] OVO (if enabled)
- [ ] Dana (if enabled)

### Test Edge Cases

- [ ] Payment expiry (wait for timeout)
- [ ] Payment cancellation
- [ ] Duplicate payment attempts
- [ ] Network interruptions
- [ ] Webhook retry logic

---

## Troubleshooting

### Issue: Webhook Not Received

**Check:**
1. ✅ Webhook URL is publicly accessible (not localhost)
2. ✅ SSL certificate is valid (not self-signed)
3. ✅ Firewall allows Midtrans IPs
4. ✅ Webhook URL matches Midtrans dashboard setting
5. ✅ Server logs show incoming requests

**Debug:**
```bash
# Check Laravel logs
tail -f storage/logs/laravel.log | grep -i "webhook"

# Check Nginx/Apache access logs
tail -f /var/log/nginx/access.log | grep "webhook"
```

### Issue: Signature Validation Fails

**Check:**
1. ✅ Using correct Production Server Key (not Sandbox)
2. ✅ Server key matches Midtrans dashboard
3. ✅ Signature calculation uses correct order_id + status_code + gross_amount + server_key

**Debug:**
```php
// In webhook method, add logging:
Log::info('Signature Debug', [
    'order_id' => $orderId,
    'status_code' => $statusCode,
    'gross_amount' => $grossAmount,
    'server_key' => config('services.midtrans.server_key'),
    'string_to_sign' => $orderId . $statusCode . $grossAmount . config('services.midtrans.server_key'),
    'expected' => $expectedSignature,
    'received' => $receivedSignature
]);
```

### Issue: Payment Status Not Updating

**Check:**
1. ✅ Webhook processing successfully (check logs)
2. ✅ `markInvoicesAsPaid()` method executing
3. ✅ Database transaction commits
4. ✅ No validation errors on Invoice model

**Debug:**
```php
// Add detailed logging in markInvoicesAsPaid():
Log::info('Marking invoice as paid', [
    'payment_id' => $payment->id,
    'invoice_id' => $payment->invoice_id,
    'order_id' => $payment->order_id
]);
```

### Issue: Mobile App Shows Wrong Status

**Check:**
1. ✅ Mobile using correct API endpoint
2. ✅ Passing `orderId` (not `paymentId`) to status check
3. ✅ Backend returning full Payment object
4. ✅ Mobile parsing response correctly

**Debug:**
```dart
// Add logging in payment_service.dart:
print('Checking status for order: $orderId');
print('Response: ${response.data}');
```

---

## Security Checklist

### Production Security Requirements

- [ ] ✅ **Environment Variables**: All sensitive keys in `.env`, not in code
- [ ] ✅ **Signature Validation**: Re-enabled in webhook handler
- [ ] ✅ **HTTPS Only**: All API endpoints use SSL/TLS
- [ ] ✅ **Firewall Rules**: Limit webhook access to Midtrans IPs
- [ ] ✅ **Rate Limiting**: Apply rate limits to payment endpoints
- [ ] ✅ **Error Messages**: Don't expose sensitive info in errors
- [ ] ✅ **Logging**: Log webhook attempts but sanitize sensitive data
- [ ] ✅ **Database**: Use encrypted connections
- [ ] ✅ **Git**: Never commit `.env` or credentials
- [ ] ✅ **Access Control**: Webhook endpoint public, but validated

### Rate Limiting Setup

Add rate limiting to prevent abuse:

```php
// In routes/api.php
Route::middleware(['throttle:60,1'])->group(function () {
    Route::post('/mobile/resident/payments/create', [ResidentPaymentController::class, 'createPayment']);
});

// Webhook can have higher limit
Route::middleware(['throttle:1000,1'])->group(function () {
    Route::post('/payments/webhook', [ResidentPaymentController::class, 'webhook']);
});
```

### Logging Best Practices

```php
// Good: Log without sensitive data
Log::info('Payment created', [
    'order_id' => $payment->order_id,
    'amount' => $payment->amount,
    'user_id' => $user->id
]);

// Bad: Don't log sensitive data
// Log::info('Payment', ['server_key' => config('services.midtrans.server_key')]);
// Log::info('User', ['password' => $user->password]);
```

---

## Monitoring & Maintenance

### Setup Monitoring

1. **Application Monitoring**:
   - Use services like New Relic, Sentry, or Bugsnag
   - Monitor webhook success/failure rates
   - Track payment conversion rates

2. **Server Monitoring**:
   - Monitor CPU, memory, disk usage
   - Set up alerts for high error rates
   - Monitor SSL certificate expiry

3. **Database Monitoring**:
   - Monitor query performance
   - Track payment table growth
   - Set up automated backups

### Regular Maintenance Tasks

**Daily:**
- [ ] Check webhook logs for failures
- [ ] Monitor payment success rates
- [ ] Review error logs

**Weekly:**
- [ ] Verify all payment methods working
- [ ] Check for stuck/pending payments
- [ ] Review system performance metrics

**Monthly:**
- [ ] Update dependencies (composer, npm)
- [ ] Review security patches
- [ ] Audit payment reconciliation
- [ ] Test disaster recovery procedures

---

## Rollback Plan

If issues occur in production:

### Step 1: Revert to Sandbox

Quickly revert to sandbox environment:

```bash
# Edit .env
MIDTRANS_IS_PRODUCTION=false
MIDTRANS_SERVER_KEY=SB-Mid-server-SANDBOX_KEY
MIDTRANS_CLIENT_KEY=SB-Mid-client-SANDBOX_KEY

# Clear cache
php artisan config:clear
php artisan config:cache
```

### Step 2: Notify Users

Prepare user notification template:

```
Dear Customer,

We are currently experiencing technical difficulties with our payment system. 
Please try again later or contact support for assistance.

We apologize for the inconvenience.
```

### Step 3: Investigate & Fix

1. Check logs: `storage/logs/laravel.log`
2. Check Midtrans dashboard: Transaction History
3. Identify root cause
4. Apply fix
5. Test in sandbox
6. Re-deploy to production

---

## Support & Resources

### Midtrans Support
- **Email**: support@midtrans.com
- **Phone**: +62 21 5021 1234
- **Documentation**: https://docs.midtrans.com
- **Dashboard**: https://dashboard.midtrans.com

### Internal Contacts
- **Backend Developer**: [Your Backend Team]
- **Mobile Developer**: [Your Mobile Team]
- **DevOps**: [Your DevOps Team]
- **Product Owner**: [Your Product Team]

---

## Changelog

| Date | Version | Changes | Author |
|------|---------|---------|--------|
| 2025-10-21 | 1.0.0 | Initial production setup guide | System |

---

## Appendix

### A. Midtrans IP Whitelist

Current Midtrans webhook IP addresses (as of 2025):

```
103.127.16.0/23
103.31.104.0/21
```

⚠️ Check [Midtrans Documentation](https://docs.midtrans.com/en/after-payment/http-notification?id=notification-ip-address) for updates.

### B. Sample Webhook Payload

Example production webhook payload:

```json
{
  "transaction_time": "2025-10-21 18:00:00",
  "transaction_status": "settlement",
  "transaction_id": "4ff2ef42-ad08-4504-8f63-6ca12f263452",
  "status_message": "midtrans payment notification",
  "status_code": "200",
  "signature_key": "a7f2ef42ad0845048f636ca12f2634524ff2ef42ad0845048f636ca12f263452",
  "settlement_time": "2025-10-21 18:00:10",
  "payment_type": "bank_transfer",
  "order_id": "INV-1761044381-3",
  "merchant_id": "G988054287",
  "gross_amount": "11500.00",
  "fraud_status": "accept",
  "currency": "IDR"
}
```

### C. Testing Checklist

Print this checklist for production deployment:

```
Pre-Deployment:
□ Update .env with production keys
□ Re-enable signature validation
□ Update mobile app base URL
□ Test webhook accessibility
□ Setup firewall rules
□ Configure Midtrans dashboard
□ Clear all caches

Post-Deployment:
□ Test each payment method
□ Verify webhook receives notifications
□ Check invoice updates correctly
□ Monitor logs for errors
□ Test mobile app payment flow
□ Verify reconciliation reports
□ Document any issues

Production Monitoring:
□ Setup monitoring alerts
□ Configure backup procedures
□ Train support team
□ Prepare rollback plan
```

---

**Document Version**: 1.0.0  
**Last Updated**: October 21, 2025  
**Status**: Ready for Production Deployment
