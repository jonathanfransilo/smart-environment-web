# Dokumentasi Menu Invoices dan Payments Admin Panel

## 📋 Overview

Implementasi lengkap menu **Invoices (Tagihan)** dan **Payments (Pembayaran)** di admin panel untuk mengelola sistem billing dan pembayaran pelanggan.

## 🎯 Fungsi Menu

### 1. **Invoices (Tagihan)**
Menu untuk mengelola tagihan yang diterbitkan kepada pelanggan.

**Fitur:**
- ✅ Lihat daftar semua tagihan dengan pagination
- ✅ Filter berdasarkan:
  - Nomor tagihan
  - Status (Belum Dibayar / Sudah Dibayar / Dibatalkan)
  - Pelanggan (Service Account)
  - Rentang tanggal (dari - sampai)
- ✅ Buat tagihan baru (manual atau dari waste delivery)
- ✅ Edit informasi tagihan
- ✅ Lihat detail tagihan lengkap
- ✅ Hapus tagihan (jika belum ada pembayaran)
- ✅ Tracking pembayaran per tagihan

**Informasi yang Ditampilkan:**
- Nomor tagihan (invoice_number)
- Pelanggan (service account)
- Total tagihan
- Status pembayaran
- Tanggal diterbitkan
- Tanggal dibayar
- Virtual Account (jika ada)
- Waste Delivery terkait (jika ada)
- Riwayat pembayaran

---

### 2. **Payments (Pembayaran)**
Menu untuk mengelola transaksi pembayaran dari berbagai metode.

**Fitur:**
- ✅ Lihat daftar semua pembayaran dengan pagination
- ✅ Filter berdasarkan:
  - ID Transaksi
  - Metode pembayaran (VA, QRIS, GoPay, ShopeePay, dll)
  - Tipe pembayaran (Virtual Account, QRIS, E-Wallet)
  - Status (Pending, Settlement, Success, Failed, dll)
  - Rentang tanggal
- ✅ Tambah pembayaran manual (untuk rekonsiliasi)
- ✅ Edit informasi pembayaran
- ✅ Lihat detail pembayaran lengkap
- ✅ Hapus pembayaran (hanya status failed/cancelled/expired)
- ✅ Auto-update status tagihan saat pembayaran berhasil

**Informasi yang Ditampilkan:**
- Transaction ID (Midtrans & Provider)
- Invoice terkait
- Jumlah pembayaran
- Metode & channel pembayaran
- Status transaksi
- Waktu transaksi
- Metadata (informasi tambahan)

---

## 🏗️ Struktur Implementasi

### Backend (Laravel)

#### 1. **Controllers**
```
app/Http/Controllers/Admin/
├── InvoiceController.php      # CRUD untuk Invoices
└── PaymentController.php      # CRUD untuk Payments
```

**InvoiceController Methods:**
- `index()` - Daftar tagihan dengan filter
- `create()` - Form buat tagihan
- `store()` - Simpan tagihan baru
- `show($id)` - Detail tagihan
- `edit($id)` - Form edit tagihan
- `update($id)` - Update tagihan
- `destroy($id)` - Hapus tagihan

**PaymentController Methods:**
- `index()` - Daftar pembayaran dengan filter
- `create()` - Form tambah pembayaran
- `store()` - Simpan pembayaran baru (+ auto update invoice)
- `show($id)` - Detail pembayaran
- `edit($id)` - Form edit pembayaran
- `update($id)` - Update pembayaran (+ auto update invoice)
- `destroy($id)` - Hapus pembayaran

#### 2. **Routes**
```php
// routes/web.php
Route::resource('invoices', \App\Http\Controllers\Admin\InvoiceController::class, ['as' => 'admin']);
Route::resource('payments', \App\Http\Controllers\Admin\PaymentController::class, ['as' => 'admin']);
```

**Generated Routes:**
```
GET     /admin/invoices              - admin.invoices.index
GET     /admin/invoices/create       - admin.invoices.create
POST    /admin/invoices              - admin.invoices.store
GET     /admin/invoices/{id}         - admin.invoices.show
GET     /admin/invoices/{id}/edit    - admin.invoices.edit
PUT     /admin/invoices/{id}         - admin.invoices.update
DELETE  /admin/invoices/{id}         - admin.invoices.destroy

GET     /admin/payments              - admin.payments.index
GET     /admin/payments/create       - admin.payments.create
POST    /admin/payments              - admin.payments.store
GET     /admin/payments/{id}         - admin.payments.show
GET     /admin/payments/{id}/edit    - admin.payments.edit
PUT     /admin/payments/{id}         - admin.payments.update
DELETE  /admin/payments/{id}         - admin.payments.destroy
```

#### 3. **Views**
```
resources/views/admin/
├── invoices/
│   ├── index.blade.php      # List tagihan dengan filter
│   ├── create.blade.php     # Form buat tagihan
│   ├── edit.blade.php       # Form edit tagihan
│   └── show.blade.php       # Detail tagihan
└── payments/
    ├── index.blade.php      # List pembayaran dengan filter
    ├── create.blade.php     # Form tambah pembayaran
    ├── edit.blade.php       # Form edit pembayaran
    └── show.blade.php       # Detail pembayaran
```

#### 4. **Permissions**
```php
// database/seeders/RolePermissionSeeder.php
'read_invoice', 'create_invoice', 'update_invoice', 'delete_invoice',
'read_payment', 'create_payment', 'update_payment', 'delete_payment',
```

**Permission Guards:** `api` dan `web`

---

## 💡 Business Logic

### Invoice Management

**1. Pembuatan Tagihan:**
- Bisa dari waste delivery (otomatis) atau manual
- Invoice number harus unique
- Status default: `not_paid`
- Bisa set VA number dan expiry (untuk integrasi payment gateway)

**2. Update Status:**
- Status berubah `paid` otomatis ketika total payment >= total invoice
- Tanggal `paid_at` otomatis terisi saat status berubah jadi paid

**3. Validasi Hapus:**
- Invoice hanya bisa dihapus jika belum ada pembayaran
- Mencegah data inconsistency

### Payment Management

**1. Recording Pembayaran:**
- Bisa dari webhook Midtrans (otomatis) atau manual
- Mendukung multiple payment methods (VA, QRIS, E-Wallet, Cash)
- Simpan transaction IDs dari provider dan Midtrans

**2. Auto-Update Invoice:**
- Saat payment status = `settlement` atau `success`:
  - Hitung total pembayaran sukses
  - Jika >= total invoice, update invoice jadi `paid`
  - Set `paid_at` timestamp

**3. Validasi Hapus:**
- Payment hanya bisa dihapus jika status `failed`, `cancelled`, atau `expired`
- Payment sukses tidak bisa dihapus (audit trail)

---

## 🔧 Fitur Khusus

### 1. **Multi-Filter Search**

**Invoice Filters:**
- `invoice_number` - Cari nomor tagihan
- `status` - Filter status pembayaran
- `service_account_id` - Filter per pelanggan
- `date_from` / `date_to` - Range tanggal terbit

**Payment Filters:**
- `transaction_id` - Cari ID transaksi (provider atau Midtrans)
- `payment_method` - Filter metode (VA, QRIS, GoPay, dll)
- `payment_type` - Filter tipe (virtual_account, qris, ewallet)
- `status` - Filter status transaksi
- `invoice_id` - Filter per tagihan
- `date_from` / `date_to` - Range tanggal transaksi

### 2. **Relationship Loading**

**Invoice Relations:**
```php
->with(['serviceAccount.user', 'wasteDelivery', 'payments'])
```

**Payment Relations:**
```php
->with(['invoice.serviceAccount.user', 'invoice.wasteDelivery'])
```

### 3. **Data Display**

**Status Badges:**
- 🟢 Green: Lunas / Settlement / Success
- 🟡 Yellow: Belum Dibayar / Pending
- 🔴 Red: Failed / Cancelled
- ⚪ Gray: Expired / Dibatalkan

**Currency Format:**
```php
Rp {{ number_format($amount, 0, ',', '.') }}
```

**Date Format:**
```php
{{ \Carbon\Carbon::parse($date)->format('d M Y, H:i') }}
```

---

## 🎨 UI Components

### Index Pages
- Search bar dengan placeholder
- Multi-select filters
- Pagination links
- Action buttons (Detail, Edit, Hapus)
- Empty state message
- Responsive table

### Form Pages
- Back button
- Validation error messages
- Required field indicators (*)
- Placeholder texts
- Auto-filled timestamps
- Cancel & Submit buttons

### Detail Pages
- Back button
- Edit button
- Section headers
- Grid layouts untuk info
- Related data display
- Transaction history table
- Metadata JSON display

---

## 🔐 Security & Validation

### Permissions Check
```php
$this->middleware('permission:read_invoice')->only('index', 'show');
$this->middleware('permission:create_invoice')->only('create', 'store');
$this->middleware('permission:update_invoice')->only('edit', 'update');
$this->middleware('permission:delete_invoice')->only('destroy');
```

### Validation Rules

**Invoice:**
- service_account_id: required, exists
- invoice_number: required, unique
- total_amount: required, numeric, min:0
- status: required, in:not_paid,paid,cancelled
- issued_at: required, date
- paid_at: nullable, date
- va_number: nullable, string
- va_expiry_at: nullable, date

**Payment:**
- invoice_id: required, exists
- amount: required, numeric, min:0
- payment_method: required, string
- status: required, in:pending,settlement,success,failed,cancelled,expired
- metadata: nullable, json

### Database Transactions
```php
DB::beginTransaction();
try {
    // Operations...
    DB::commit();
} catch (\Exception $e) {
    DB::rollBack();
    // Error handling...
}
```

---

## 📊 Integration dengan Payment Gateway

Menu ini sudah terintegrasi dengan **Midtrans Payment Gateway**:

### Webhook Handler
```
POST /api/midtrans/webhook
```

**Alur:**
1. User bayar via Midtrans (VA/QRIS/E-Wallet)
2. Midtrans kirim notification ke webhook
3. Webhook verify signature & create Payment record
4. Payment status `settlement` → Invoice auto jadi `paid`
5. Admin bisa lihat di menu Payments

### Manual Recording
Admin juga bisa input pembayaran manual untuk:
- Pembayaran cash
- Rekonsiliasi
- Koreksi data
- Payment dari channel lain

---

## 🚀 Cara Akses

1. **Login sebagai Admin**
2. **Navigasi ke Menu:**
   - Invoices: `/admin/invoices`
   - Payments: `/admin/payments`

3. **Operasi CRUD:**
   - **Create:** Klik tombol "Buat Tagihan" / "Tambah Pembayaran"
   - **Read:** List otomatis muncul di index
   - **Update:** Klik tombol "Edit" di row
   - **Delete:** Klik tombol "Hapus" (dengan konfirmasi)
   - **Detail:** Klik tombol "Detail" untuk info lengkap

4. **Filter Data:**
   - Isi filter yang diinginkan
   - Klik "Filter"
   - Klik "Reset" untuk clear semua filter

---

## 📝 Contoh Use Case

### Use Case 1: Lihat Tagihan Belum Dibayar
1. Buka `/admin/invoices`
2. Pilih filter Status: "Belum Dibayar"
3. Klik "Filter"
4. List tagihan yang belum lunas muncul

### Use Case 2: Tracking Pembayaran Invoice
1. Buka detail invoice
2. Scroll ke "Riwayat Pembayaran"
3. Lihat semua payment yang terkait
4. Klik link payment untuk detail transaksi

### Use Case 3: Input Pembayaran Cash
1. Buka `/admin/payments/create`
2. Pilih Invoice
3. Isi jumlah pembayaran
4. Pilih metode: "Cash"
5. Set status: "Success"
6. Simpan → Invoice otomatis jadi Paid

### Use Case 4: Rekonsiliasi Manual
1. Buka `/admin/payments`
2. Filter berdasarkan tanggal
3. Cari transaksi yang belum tercatat
4. Tambah pembayaran manual
5. Isi Provider Transaction ID untuk tracking

---

## ✅ Testing Checklist

- [ ] Akses menu Invoices tanpa error
- [ ] Akses menu Payments tanpa error
- [ ] Filter invoice berdasarkan status
- [ ] Filter payment berdasarkan metode
- [ ] Buat invoice baru
- [ ] Buat payment baru
- [ ] Edit invoice
- [ ] Edit payment
- [ ] Lihat detail invoice dengan payment history
- [ ] Lihat detail payment dengan invoice info
- [ ] Hapus invoice (tanpa payment)
- [ ] Gagal hapus invoice (ada payment)
- [ ] Hapus payment (status failed)
- [ ] Gagal hapus payment (status success)
- [ ] Auto-update invoice saat payment success
- [ ] Pagination berfungsi
- [ ] Reset filter berfungsi

---

## 🛠️ Troubleshooting

### Error: Permission Denied
**Solution:**
```bash
php artisan db:seed --class=RolePermissionSeeder
```

### Error: View Not Found
**Solution:** Pastikan semua view sudah dibuat di:
- `resources/views/admin/invoices/`
- `resources/views/admin/payments/`

### Error: Relation Not Found
**Solution:** Pastikan model sudah define relationships:
```php
// Invoice.php
public function payments() { return $this->hasMany(Payment::class); }

// Payment.php
public function invoice() { return $this->belongsTo(Invoice::class); }
```

### Error: Route Not Found
**Solution:** Clear route cache:
```bash
php artisan route:clear
php artisan route:cache
```

---

## 📌 File Changes Summary

### Created Files (12):
1. `app/Http/Controllers/Admin/InvoiceController.php`
2. `app/Http/Controllers/Admin/PaymentController.php`
3. `resources/views/admin/invoices/index.blade.php`
4. `resources/views/admin/invoices/create.blade.php`
5. `resources/views/admin/invoices/edit.blade.php`
6. `resources/views/admin/invoices/show.blade.php`
7. `resources/views/admin/payments/index.blade.php`
8. `resources/views/admin/payments/create.blade.php`
9. `resources/views/admin/payments/edit.blade.php`
10. `resources/views/admin/payments/show.blade.php`

### Modified Files (2):
1. `routes/web.php` - Updated routes dari simple view ke resource
2. `database/seeders/RolePermissionSeeder.php` - Added permissions

---

## 🎓 Best Practices Applied

1. ✅ **Separation of Concerns** - Controller, View, Model terpisah
2. ✅ **DRY Principle** - Reusable components (x-button, x-table)
3. ✅ **Security** - Permission middleware, CSRF protection, SQL injection prevention
4. ✅ **User Experience** - Filters, pagination, confirmation dialogs
5. ✅ **Data Integrity** - Validation, DB transactions, relationship constraints
6. ✅ **Maintainability** - Clear naming, comments, documentation
7. ✅ **Responsive Design** - Mobile-friendly grid layouts
8. ✅ **Error Handling** - Try-catch blocks, user-friendly messages

---

## 📞 Support

Jika ada pertanyaan atau issue, pastikan:
1. Check error logs di `storage/logs/laravel.log`
2. Verify permissions dengan `php artisan permission:show`
3. Test di browser dengan DevTools Console aktif
4. Check database constraints dan foreign keys

---

**Implementasi Selesai! 🎉**

Menu Invoices dan Payments sudah siap digunakan dengan fitur lengkap CRUD, filtering, dan integration dengan payment gateway.
