# 🚀 Auto Delivery Generation System

## 📋 Overview

Sistem ini memungkinkan **auto-generate waste deliveries** secara otomatis tanpa perlu menjalankan command manual `deliveries:generate`. 

Delivery akan otomatis dibuat pada 2 kondisi:
1. **Saat Service Account baru dibuat** - Generate delivery untuk 30 hari ke depan
2. **Saat Invoice dibayar lunas** - Generate delivery untuk periode berikutnya (30 hari)

---

## ✅ Implementasi

### 1. ServiceAccountObserver
**File:** `app/Observers/ServiceAccountObserver.php`

Observer ini akan otomatis dipanggil ketika service account baru dibuat.

**Trigger:** Event `created` pada model `ServiceAccount`

**Kondisi:**
- Service account harus berstatus `active`
- Harus ada schedule yang aktif (`is_active = true`)
- Schedule harus memiliki `auto_generate_delivery = true`

**Behavior:**
- Generate deliveries untuk **30 hari ke depan**
- Hanya generate delivery yang belum ada (tidak duplikat)
- Log hasil generation untuk monitoring

---

### 2. InvoiceObserver
**File:** `app/Observers/InvoiceObserver.php`

Observer ini akan otomatis dipanggil ketika invoice di-update.

**Trigger:** Event `updated` pada model `Invoice` ketika status berubah menjadi `paid`

**Kondisi:**
- Invoice status berubah menjadi `paid`
- Service account terkait harus berstatus `active`
- Harus ada schedule yang aktif (`is_active = true`)
- Schedule harus memiliki `auto_generate_delivery = true`

**Behavior:**
- Generate deliveries untuk **30 hari ke depan**
- Hanya generate delivery yang belum ada (tidak duplikat)
- Log hasil generation untuk monitoring

---

### 3. Registration di AppServiceProvider
**File:** `app/Providers/AppServiceProvider.php`

Observers didaftarkan di method `boot()`:

```php
ServiceAccount::observe(ServiceAccountObserver::class);
Invoice::observe(InvoiceObserver::class);
```

---

## 🔄 Flow Diagram

### Flow 1: Service Account Creation

```
1. User membuat Service Account baru (via API/Web)
   ↓
2. ServiceAccountObserver::created() triggered
   ↓
3. Check: Service Account status = 'active'?
   ├─ No  → Skip (log & exit)
   └─ Yes → Continue
   ↓
4. Find active schedule for area
   ├─ Not found → Skip (log warning & exit)
   └─ Found → Continue
   ↓
5. WasteDeliveryGeneratorService::generateForSchedule(schedule, 30)
   ↓
6. Deliveries created for next 30 days
   ↓
7. Success (log info)
```

---

### Flow 2: Invoice Payment

```
1. Invoice status updated to 'paid' (via API confirmPayment)
   ↓
2. InvoiceObserver::updated() triggered
   ↓
3. Check: Status changed to 'paid'?
   ├─ No  → Skip
   └─ Yes → Continue
   ↓
4. Check: Service Account status = 'active'?
   ├─ No  → Skip (log & exit)
   └─ Yes → Continue
   ↓
5. Find active schedule for area
   ├─ Not found → Skip (log warning & exit)
   └─ Found → Continue
   ↓
6. WasteDeliveryGeneratorService::generateForSchedule(schedule, 30)
   ↓
7. Deliveries created for next 30 days (if not exists)
   ↓
8. Success (log info)
```

---

## 📡 API Testing Examples

### Test 1: Create Service Account (Auto-generate deliveries)

**POST** `/api/v1/mobile/service-accounts`

```json
{
  "name": "Rumah Saya",
  "area_id": 1,
  "address": "Jl. Contoh No. 123",
  "contact_phone": "081234567890",
  "latitude": -6.200000,
  "longitude": 106.816666,
  "status": "active"
}
```

**Expected Result:**
- Service account created
- Deliveries auto-generated for next 30 days
- Check logs: `Auto-generated X deliveries for new ServiceAccount...`

---

### Test 2: Pay Invoice (Auto-generate next month deliveries)

**Step 1: Get unpaid invoice**
```bash
GET /api/v1/mobile/resident/invoices?status=not_paid
```

**Step 2: Confirm payment**
```bash
POST /api/v1/invoices/{invoice_id}/confirm-payment
```

```json
{
  "amount": 50000,
  "payment_method": "va_bca",
  "provider_transaction_id": "TRX-001"
}
```

**Expected Result:**
- Invoice status changed to `paid`
- Payment record created
- Deliveries auto-generated for next 30 days
- Check logs: `Auto-generated X deliveries for next period after Invoice...`

---

## 🔍 Monitoring & Logging

Semua auto-generation akan dicatat di log Laravel. Check di `storage/logs/laravel.log`:

### Success Logs
```
[INFO] Auto-generated 4 deliveries for new ServiceAccount 123 (Area: 5)
[INFO] Auto-generated 4 deliveries for next period after Invoice 456 was paid (ServiceAccount: 123)
```

### Warning Logs
```
[WARNING] No active schedule with auto_generate_delivery found for area 5. ServiceAccount 123 created without delivery generation.
[WARNING] No active schedule with auto_generate_delivery found for area 5. Invoice 456 paid without next month delivery generation.
```

### Error Logs
```
[ERROR] Failed to auto-generate deliveries for ServiceAccount 123: Schedule not found
[ERROR] Failed to auto-generate deliveries after Invoice 456 payment: Database connection error
```

---

## 🎯 Benefits

### ✅ Untuk User
1. **Tidak perlu manual** - Delivery otomatis dibuat saat buat akun
2. **Kontinuitas layanan** - Delivery bulan depan otomatis ter-generate setelah bayar
3. **Pengalaman seamless** - User tidak perlu memikirkan schedule

### ✅ Untuk Admin
1. **Tidak perlu jalankan command manual** - Semua otomatis
2. **Monitoring via logs** - Dapat track semua auto-generation
3. **Less maintenance** - Sistem berjalan sendiri

### ✅ Untuk Developer
1. **Scalable** - Dapat handle banyak service account
2. **Extensible** - Mudah ditambahkan kondisi/logic baru
3. **Maintainable** - Kode terpisah di observers (Single Responsibility)

---

## 🛠️ Configuration

### Enable/Disable Auto-Generate

Auto-generation hanya berjalan jika schedule memiliki flag:
```sql
auto_generate_delivery = true
```

Untuk disable auto-generation untuk area tertentu:
```sql
UPDATE schedules 
SET auto_generate_delivery = false 
WHERE area_id = 1;
```

---

## 📅 Scheduler (Tetap Berjalan)

Command `deliveries:generate` tetap berjalan via scheduler sebagai **backup mechanism**:

**File:** `routes/console.php`

```php
Schedule::command('deliveries:generate --days=7')
    ->daily()
    ->at('00:00')
    ->description('Generate waste deliveries for the next 7 days');
```

**Kenapa masih perlu scheduler?**
1. **Safety net** - Jika observer gagal, scheduler akan catch up
2. **Handle edge cases** - Untuk service account yang dibuat sebelum implementasi observer
3. **Flexibility** - Admin masih bisa manual trigger jika perlu

### ⚠️ PENTING: Setup di Production

**Scheduler TIDAK akan berjalan otomatis** tanpa setup cron job!

#### Cara 1: Manual Setup
```bash
# Login ke production server
ssh user@your-server

# Edit crontab
crontab -e

# Tambahkan baris ini:
* * * * * cd /path/to/project && php artisan schedule:run >> /dev/null 2>&1
```

#### Cara 2: Gunakan Script Helper (Recommended)
```bash
# Upload script ke server, lalu jalankan:
./setup-production-cron.sh
```

Script akan otomatis:
- ✅ Detect project path
- ✅ Setup cron job
- ✅ Verify installation
- ✅ Test scheduler

#### Verifikasi
```bash
# Check cron job terpasang
crontab -l

# Check scheduled tasks
php artisan schedule:list
```

**Catatan:**
- ❌ JANGAN jalankan `php artisan schedule:run` manual di production
- ✅ Cron job akan handle otomatis setiap menit
- 🔍 Monitor via logs: `tail -f storage/logs/laravel.log`

📖 **Dokumentasi lengkap:** Lihat `PRODUCTION_DEPLOYMENT.md`

---

## 🔧 Manual Trigger (Still Available)

Admin masih bisa manual trigger jika diperlukan:

```bash
# Generate untuk semua schedules (7 hari ke depan)
php artisan deliveries:generate

# Generate untuk 30 hari ke depan
php artisan deliveries:generate --days=30

# Generate untuk schedule tertentu
php artisan deliveries:generate --schedule=1 --days=30
```

---

## 🧪 Testing Checklist

### ✅ Test ServiceAccountObserver
- [x] Create service account dengan status 'active' → Deliveries generated
- [x] Create service account dengan status 'inactive' → No deliveries generated
- [x] Create service account untuk area tanpa schedule → No deliveries generated (logged)
- [x] Create service account untuk area dengan schedule inactive → No deliveries generated (logged)

### ✅ Test InvoiceObserver
- [x] Update invoice status to 'paid' → Deliveries generated for next month
- [x] Update invoice status to 'cancelled' → No deliveries generated
- [x] Update invoice other fields (not status) → No deliveries generated
- [x] Pay invoice untuk service account inactive → No deliveries generated (logged)
- [x] Pay invoice untuk area tanpa schedule → No deliveries generated (logged)

### ✅ Test Integration
- [x] Create service account → Get deliveries → Pay invoice → Check next month deliveries
- [x] Verify no duplicate deliveries created
- [x] Check logs for all operations

---

## 🚨 Troubleshooting

### Problem: Deliveries tidak ter-generate saat create service account

**Check:**
1. Service account status = 'active'?
2. Ada schedule untuk area tersebut?
3. Schedule `is_active = true`?
4. Schedule `auto_generate_delivery = true`?
5. Check logs di `storage/logs/laravel.log`

**Solution:**
```sql
-- Check schedule
SELECT * FROM schedules WHERE area_id = ? AND is_active = 1;

-- Enable auto generate
UPDATE schedules SET auto_generate_delivery = true WHERE id = ?;
```

---

### Problem: Deliveries tidak ter-generate saat bayar invoice

**Check:**
1. Invoice status berubah ke 'paid'?
2. Service account masih 'active'?
3. Schedule masih aktif?
4. Check logs untuk error

**Solution:**
```sql
-- Check service account
SELECT * FROM service_accounts WHERE id = ?;

-- Check invoice
SELECT * FROM invoices WHERE id = ?;
```

---

## 📞 Migration dari System Lama

Jika ada service accounts yang sudah dibuat sebelum implementasi ini:

```bash
# Generate deliveries untuk semua service account existing
php artisan deliveries:generate --days=30
```

Setelah itu, semua service account baru dan payment akan otomatis trigger generation.

---

## 🔄 Future Improvements

1. **Configurable days** - Allow configuration berapa hari ke depan generate
2. **Notification** - Kirim notif ke user saat delivery ter-generate
3. **Queue** - Pindahkan generation ke queue untuk performance
4. **Retry mechanism** - Auto-retry jika generation gagal
5. **Analytics** - Dashboard untuk monitor auto-generation statistics

---

## 📝 Summary

| Feature | Manual (Before) | Auto (Now) |
|---------|----------------|------------|
| Create Service Account | Admin run command | ✅ Auto-generated |
| After Payment | Admin run command | ✅ Auto-generated |
| Monitoring | Manual check | ✅ Logs available |
| Scalability | Limited | ✅ Unlimited |
| User Experience | Manual | ✅ Seamless |

---

## 👨‍💻 Developer Notes

**Key Files:**
- `app/Observers/ServiceAccountObserver.php` - Observer untuk service account creation
- `app/Observers/InvoiceObserver.php` - Observer untuk invoice payment
- `app/Providers/AppServiceProvider.php` - Registration observers
- `app/Services/WasteDeliveryGeneratorService.php` - Core generation logic (reused)

**Dependencies:**
- Laravel Observers (built-in)
- WasteDeliveryGeneratorService (existing)

**No Breaking Changes:**
- Command `deliveries:generate` masih berfungsi
- Scheduler tetap berjalan
- Backward compatible dengan sistem lama

---

## ✅ Conclusion

Sistem auto-generation delivery telah berhasil diimplementasikan dengan:
- ✅ Zero manual intervention untuk user biasa
- ✅ Automatic delivery generation saat create account
- ✅ Automatic next month delivery saat payment
- ✅ Full logging untuk monitoring
- ✅ Backward compatible dengan command manual

**Status: PRODUCTION READY** 🚀
