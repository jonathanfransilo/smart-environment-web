# Virtual Account (VA) Auto-Generation System

## 📋 Overview

Sistem generate Virtual Account otomatis untuk demo/testing sebelum integrasi dengan payment gateway yang sebenarnya (Midtrans/Xendit).

## 🏦 Supported Banks

- **BCA** (Bank Code: 014)
- **Mandiri** (Bank Code: 008)
- **BNI** (Bank Code: 009)
- **BRI** (Bank Code: 002)
- **Permata** (Bank Code: 013)

## 🔢 VA Number Format

Format: `[BANK_CODE][COMPANY_CODE][YYMMDD][RANDOM_7_DIGITS]`

**Example:**
- `014888251006123456` (BCA)
- `008888251006234567` (Mandiri)
- `009888251006345678` (BNI)

**Formatted Display:**
- `014 888 251006 1234567`

## 📡 API Endpoints

### 1. Create Invoice (Auto-Generate VA)

**POST** `/api/v1/invoices`

**Headers:**
```
Authorization: Bearer {token}
Content-Type: application/json
```

**Request Body:**
```json
{
  "waste_delivery_id": 1,
  "service_account_id": 1,
  "invoice_number": "INV-2025-001",
  "total_amount": 50000,
  "bank": "bca",
  "va_expiry_days": 7
}
```

**Parameters:**
- `waste_delivery_id` (required): ID waste delivery
- `service_account_id` (required): ID service account
- `invoice_number` (required): Unique invoice number
- `total_amount` (required): Total amount to pay
- `bank` (optional): Bank name (bca, mandiri, bni, bri, permata). Default: `bca`
- `va_expiry_days` (optional): Days until VA expires. Default: `7`
- `status` (optional): Invoice status. Default: `not_paid`
- `issued_at` (optional): Issue date. Default: current datetime

**Response (201 Created):**
```json
{
  "success": true,
  "message": "Invoice created successfully with VA number",
  "data": {
    "id": 1,
    "invoice_number": "INV-2025-001",
    "va_number": "014888251006123456",
    "va_expiry_at": "2025-10-13T23:59:59.000000Z",
    "total_amount": 50000,
    "status": "not_paid",
    "issued_at": "2025-10-06T10:30:00.000000Z",
    "paid_at": null,
    "service_account": {
      "id": 1,
      "name": "John Doe"
    },
    "waste_delivery": {
      "id": 1,
      "status": "completed"
    }
  }
}
```

---

### 2. Confirm Payment (Simulate Webhook)

**POST** `/api/v1/invoices/{id}/confirm-payment`

Endpoint untuk admin konfirmasi pembayaran secara manual (simulasi webhook dari payment gateway).

**Headers:**
```
Authorization: Bearer {admin_token}
Content-Type: application/json
```

**Request Body:**
```json
{
  "amount": 50000,
  "payment_method": "va_bca",
  "provider_transaction_id": "TRX-BCA-20251006-001",
  "paid_at": "2025-10-06T10:45:00"
}
```

**Parameters:**
- `amount` (required): Payment amount
- `payment_method` (required): Payment method (va_bca, va_mandiri, va_bni, va_bri, va_permata, cash, transfer)
- `provider_transaction_id` (optional): Transaction ID from payment provider
- `paid_at` (optional): Payment datetime. Default: current datetime

**Response (200 OK):**
```json
{
  "success": true,
  "message": "Payment confirmed successfully",
  "data": {
    "invoice": {
      "id": 1,
      "invoice_number": "INV-2025-001",
      "va_number": "014888251006123456",
      "total_amount": 50000,
      "status": "paid",
      "paid_at": "2025-10-06T10:45:00.000000Z"
    },
    "payment": {
      "id": 1,
      "invoice_id": 1,
      "amount": 50000,
      "payment_method": "va_bca",
      "provider_transaction_id": "TRX-BCA-20251006-001",
      "paid_at": "2025-10-06T10:45:00.000000Z"
    },
    "total_paid": 50000,
    "remaining": 0
  }
}
```

**Error Cases:**
- **404**: Invoice not found
- **400**: Invoice already paid
- **400**: Invoice is cancelled
- **400**: Virtual Account has expired

---

### 3. Check VA Status

**GET** `/api/v1/invoices/{id}/va-status`

Check status VA dan informasi pembayaran.

**Headers:**
```
Authorization: Bearer {token}
```

**Response (200 OK):**
```json
{
  "success": true,
  "data": {
    "invoice": {
      "id": 1,
      "invoice_number": "INV-2025-001",
      "va_number": "014888251006123456",
      "total_amount": 50000,
      "status": "not_paid",
      "issued_at": "2025-10-06T10:30:00.000000Z",
      "paid_at": null
    },
    "va_info": {
      "va_number": "014888251006123456",
      "va_number_formatted": "014 888 251006 1234567",
      "bank": "BCA",
      "expiry_at": "2025-10-13T23:59:59.000000Z",
      "is_expired": false,
      "status": "not_paid"
    },
    "payment_info": {
      "total_amount": 50000,
      "total_paid": 0,
      "remaining": 50000
    }
  }
}
```

---

### 4. Mobile: Get Invoice Detail (Resident)

**GET** `/api/v1/mobile/resident/invoices/{id}`

Resident bisa melihat detail invoice termasuk VA number untuk pembayaran.

**Headers:**
```
Authorization: Bearer {resident_token}
```

**Response (200 OK):**
```json
{
  "success": true,
  "data": {
    "invoice": {
      "id": 1,
      "invoice_number": "INV-2025-001",
      "va_number": "014888251006123456",
      "va_number_formatted": "014 888 251006 1234567",
      "va_bank": "BCA",
      "total_amount": 50000,
      "status": "not_paid",
      "issued_at": "2025-10-06T10:30:00.000000Z",
      "paid_at": null,
      "va_expiry_at": "2025-10-13T23:59:59.000000Z",
      "is_expired": false,
      "service_account": {
        "id": 1,
        "name": "John Doe",
        "address": "Jl. Example No. 123",
        "contact_phone": "081234567890"
      },
      "waste_delivery": {
        "id": 1,
        "status": "completed",
        "items": [...]
      },
      "payments": []
    }
  }
}
```

---

## 🧪 Testing Flow

### 1. Create Invoice with Auto VA Generation

```bash
curl -X POST http://localhost:8000/api/v1/invoices \
  -H "Authorization: Bearer YOUR_TOKEN" \
  -H "Content-Type: application/json" \
  -d '{
    "waste_delivery_id": 1,
    "service_account_id": 1,
    "invoice_number": "INV-2025-001",
    "total_amount": 50000,
    "bank": "bca",
    "va_expiry_days": 7
  }'
```

**Expected Result:**
- VA number generated automatically (format: `014888251006XXXXXXX`)
- VA expiry set to 7 days from now
- Status: `not_paid`

### 2. Check VA Status

```bash
curl -X GET http://localhost:8000/api/v1/invoices/1/va-status \
  -H "Authorization: Bearer YOUR_TOKEN"
```

**Expected Result:**
- Shows VA info with formatted number
- Shows bank name (BCA)
- Shows expiry status
- Shows payment summary

### 3. Confirm Payment (Admin)

```bash
curl -X POST http://localhost:8000/api/v1/invoices/1/confirm-payment \
  -H "Authorization: Bearer ADMIN_TOKEN" \
  -H "Content-Type: application/json" \
  -d '{
    "amount": 50000,
    "payment_method": "va_bca",
    "provider_transaction_id": "TRX-TEST-001"
  }'
```

**Expected Result:**
- Payment record created
- Invoice status changed to `paid`
- `paid_at` timestamp set
- Total paid equals total amount

### 4. View from Mobile (Resident)

```bash
curl -X GET http://localhost:8000/api/v1/mobile/resident/invoices/1 \
  -H "Authorization: Bearer RESIDENT_TOKEN"
```

**Expected Result:**
- VA number displayed with formatted version
- Bank name shown (BCA)
- Expiry date and status shown
- Payment history (if any)

---

## 💡 VirtualAccountService Methods

### `generateVANumber(string $bank = 'bca', ?string $companyCode = null): string`

Generate dummy VA number.

**Example:**
```php
$vaService = app(VirtualAccountService::class);
$vaNumber = $vaService->generateVANumber('bca'); // "014888251006123456"
```

### `generateExpiryDate(int $days = 7): Carbon`

Generate VA expiry date.

**Example:**
```php
$expiry = $vaService->generateExpiryDate(7); // 7 days from now at 23:59:59
```

### `isExpired($expiryDate): bool`

Check if VA is expired.

**Example:**
```php
$isExpired = $vaService->isExpired($invoice->va_expiry_at); // true/false
```

### `getBankFromVA(string $vaNumber): ?string`

Get bank name from VA number.

**Example:**
```php
$bank = $vaService->getBankFromVA('014888251006123456'); // "bca"
```

### `formatVADisplay(string $vaNumber): string`

Format VA for display.

**Example:**
```php
$formatted = $vaService->formatVADisplay('014888251006123456'); 
// "014 888 251006 1234567"
```

### `getSupportedBanks(): array`

Get list of supported banks.

**Example:**
```php
$banks = $vaService->getSupportedBanks(); 
// ['bca', 'mandiri', 'bni', 'bri', 'permata']
```

---

## ⚠️ Important Notes

1. **Demo Only**: This is a dummy VA generation system for testing. Not connected to real payment gateways.

2. **Manual Confirmation**: Admin must manually call `/confirm-payment` endpoint after payment is made.

3. **VA Expiry**: System checks VA expiry but doesn't auto-cancel invoices. Add cron job for production.

4. **Unique VA**: Each invoice gets unique VA number. Use database constraint to prevent duplicates.

5. **Partial Payment**: System supports partial payments. Invoice status becomes `paid` only when `total_paid >= total_amount`.

6. **Next Steps**: For production, integrate with real payment gateway:
   - Midtrans: https://docs.midtrans.com
   - Xendit: https://developers.xendit.co

---

## 🔄 Migration to Real Payment Gateway

When ready to integrate with real payment gateway:

1. Replace `VirtualAccountService::generateVANumber()` with actual API call
2. Add webhook endpoint to receive payment notifications
3. Verify webhook signature for security
4. Update invoice status automatically from webhook
5. Add notification system (push notification/email)

**Example with Midtrans:**
```php
// Create VA Request
$params = [
    'transaction_details' => [
        'order_id' => $invoice->invoice_number,
        'gross_amount' => $invoice->total_amount,
    ],
    'customer_details' => [...],
];

$snapToken = \Midtrans\Snap::getSnapToken($params);
```

---

## 📞 Support

For questions or issues, contact the development team.
