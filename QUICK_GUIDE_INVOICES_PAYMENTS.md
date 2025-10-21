# Quick Start Guide - Menu Invoices & Payments

## 🚀 Akses Menu

### URL:
- **Invoices:** `http://localhost:8000/admin/invoices`
- **Payments:** `http://localhost:8000/admin/payments`

### Login Requirement:
- Role: **Admin**
- Permissions: Sudah otomatis terassign ke role admin

---

## 📋 Invoices (Tagihan)

### Fitur Utama:
✅ **List Tagihan** - View semua invoice dengan filter  
✅ **Buat Tagihan** - Input tagihan manual atau dari delivery  
✅ **Edit Tagihan** - Update informasi invoice  
✅ **Detail Tagihan** - Lihat info lengkap + payment history  
✅ **Hapus Tagihan** - Delete invoice (jika belum ada payment)  

### Filter Options:
- Nomor Tagihan
- Status (Belum Dibayar / Sudah Dibayar / Dibatalkan)
- Pelanggan (Service Account)
- Rentang Tanggal

### Workflow:
1. Waste Delivery → Auto generate Invoice
2. Invoice status: `not_paid`
3. Payment masuk → Invoice jadi `paid`

---

## 💳 Payments (Pembayaran)

### Fitur Utama:
✅ **List Pembayaran** - View semua transaksi dengan filter  
✅ **Tambah Pembayaran** - Input manual untuk rekonsiliasi  
✅ **Edit Pembayaran** - Update info transaksi  
✅ **Detail Pembayaran** - Lihat info lengkap + invoice terkait  
✅ **Hapus Pembayaran** - Delete payment (hanya status failed/cancelled/expired)  

### Filter Options:
- Transaction ID
- Metode Pembayaran (VA, QRIS, GoPay, ShopeePay)
- Tipe Pembayaran (Virtual Account, QRIS, E-Wallet)
- Status (Pending, Settlement, Success, Failed)
- Rentang Tanggal

### Payment Sources:
1. **Otomatis**: Midtrans Webhook → Create Payment
2. **Manual**: Admin input via form (untuk cash/rekonsiliasi)

---

## 🔄 Integration Flow

```
User Bayar via Midtrans
    ↓
Webhook Notification
    ↓
Create Payment Record
    ↓
Payment Status = Settlement
    ↓
Auto Update Invoice to Paid
    ↓
Admin Monitor di Dashboard
```

---

## 🎯 Common Tasks

### Task 1: Cek Tagihan Belum Lunas
1. Buka `/admin/invoices`
2. Filter Status: "Belum Dibayar"
3. Klik Filter

### Task 2: Input Pembayaran Cash
1. Buka `/admin/payments/create`
2. Pilih Invoice
3. Metode: Cash
4. Status: Success
5. Simpan

### Task 3: Rekonsiliasi Payment
1. Buka `/admin/payments`
2. Cari berdasarkan Transaction ID
3. Edit jika perlu koreksi
4. Update status

### Task 4: Lihat History Payment per Invoice
1. Buka detail invoice
2. Scroll ke "Riwayat Pembayaran"
3. Klik detail payment untuk info lengkap

---

## 📊 Status Colors

| Status | Color | Meaning |
|--------|-------|---------|
| 🟢 Green | Lunas / Settlement / Success | Pembayaran berhasil |
| 🟡 Yellow | Belum Dibayar / Pending | Menunggu pembayaran |
| 🔴 Red | Failed / Cancelled | Pembayaran gagal |
| ⚪ Gray | Expired / Dibatalkan | Sudah tidak valid |

---

## ⚙️ Setup (Sudah Dilakukan)

✅ Controllers created  
✅ Routes registered  
✅ Views created  
✅ Permissions added  
✅ Seeder run  

### Manual Setup (jika diperlukan):
```bash
# Run permission seeder
php artisan db:seed --class=RolePermissionSeeder

# Clear cache
php artisan route:clear
php artisan cache:clear
```

---

## 🔐 Permissions

| Permission | Description |
|------------|-------------|
| `read_invoice` | View invoice list & detail |
| `create_invoice` | Create new invoice |
| `update_invoice` | Edit invoice |
| `delete_invoice` | Delete invoice |
| `read_payment` | View payment list & detail |
| `create_payment` | Add new payment |
| `update_payment` | Edit payment |
| `delete_payment` | Delete payment |

---

## 📁 File Structure

```
app/Http/Controllers/Admin/
├── InvoiceController.php      ← CRUD Invoice
└── PaymentController.php      ← CRUD Payment

resources/views/admin/
├── invoices/
│   ├── index.blade.php        ← List
│   ├── create.blade.php       ← Form buat
│   ├── edit.blade.php         ← Form edit
│   └── show.blade.php         ← Detail
└── payments/
    ├── index.blade.php        ← List
    ├── create.blade.php       ← Form tambah
    ├── edit.blade.php         ← Form edit
    └── show.blade.php         ← Detail
```

---

## 🐛 Troubleshooting

### Error 403 Forbidden
**Cause:** User tidak punya permission  
**Fix:**
```bash
php artisan db:seed --class=RolePermissionSeeder
```

### Error 500 Internal Server Error
**Cause:** Missing relationship atau data  
**Check:**
- `storage/logs/laravel.log`
- Browser DevTools Console

### Menu Tidak Muncul
**Cause:** Routes belum clear  
**Fix:**
```bash
php artisan route:clear
php artisan route:cache
```

---

## 📖 Full Documentation

Lihat dokumentasi lengkap di:
**`ADMIN_INVOICES_PAYMENTS_DOCUMENTATION.md`**

---

**Selamat Menggunakan! 🎉**
