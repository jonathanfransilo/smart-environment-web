# 🚀 Production Deployment Guide

## 📅 Laravel Scheduler Setup (PENTING!)

### 1. Setup Cron Job di Production Server

Setelah deploy ke production server, **WAJIB** setup cron job untuk Laravel Scheduler:

```bash
# Login ke production server
ssh user@your-production-server

# Edit crontab
crontab -e
```

Tambahkan baris ini:
```bash
* * * * * cd /home/neurrochmat/Sirkular/smart-environment-web && php artisan schedule:run >> /dev/null 2>&1
```

**Catatan:**
- Ganti path `/home/neurrochmat/Sirkular/smart-environment-web` sesuai lokasi project di production server
- Pastikan PHP path sudah benar (jika PHP tidak di PATH, gunakan full path seperti `/usr/bin/php`)

### 2. Verifikasi Cron Job Terpasang

```bash
crontab -l
```

Output harusnya menampilkan:
```
* * * * * cd /home/neurrochmat/Sirkular/smart-environment-web && php artisan schedule:run >> /dev/null 2>&1
```

### 3. Test Scheduler

```bash
cd /home/neurrochmat/Sirkular/smart-environment-web
php artisan schedule:list
```

Output contoh:
```
  0 0 * * * ........................... deliveries:generate --days=7  Next Due: 7 hours from now
```

---

## 🔄 Apa yang Akan Berjalan Otomatis?

Setelah cron job terpasang, sistem akan otomatis menjalankan:

### Daily Schedule (00:00 / Midnight)
- **Command:** `php artisan deliveries:generate --days=7`
- **Fungsi:** Generate waste deliveries untuk 7 hari ke depan
- **Tujuan:** Safety net / catch up jika observer gagal

---

## 🎯 Auto Delivery Generation System

Sistem Anda memiliki **2 layer** untuk generate deliveries:

### Layer 1: Observer (Primary - Real-time)
✅ Otomatis jalan tanpa setup apapun
- `ServiceAccountObserver` → Generate saat service account dibuat
- `InvoiceObserver` → Generate saat invoice dibayar
- Target: 30 hari ke depan

### Layer 2: Scheduler (Secondary - Daily Backup)
⚠️ **PERLU SETUP CRON JOB** (langkah di atas)
- Command: `deliveries:generate --days=7`
- Waktu: Setiap hari jam 00:00
- Target: 7 hari ke depan
- Tujuan: Catch up jika observer gagal

---

## 🧪 Testing di Production

Setelah cron job terpasang, tunggu sampai jam 00:00 atau test manual:

### Manual Test (Development/Testing Only)
```bash
php artisan schedule:run
```

### Check Logs
```bash
tail -f storage/logs/laravel.log | grep -i "delivery"
```

---

## ⚙️ Alternative: Supervisor (Recommended for Production)

Untuk production yang lebih robust, gunakan **Supervisor** untuk manage scheduler:

### 1. Install Supervisor
```bash
sudo apt-get install supervisor
```

### 2. Create Config File
```bash
sudo nano /etc/supervisor/conf.d/laravel-scheduler.conf
```

Content:
```ini
[program:laravel-scheduler]
process_name=%(program_name)s
command=/bin/bash -c "while true; do php /home/neurrochmat/Sirkular/smart-environment-web/artisan schedule:run --verbose --no-interaction; sleep 60; done"
autostart=true
autorestart=true
user=www-data
redirect_stderr=true
stdout_logfile=/home/neurrochmat/Sirkular/smart-environment-web/storage/logs/scheduler.log
```

### 3. Reload Supervisor
```bash
sudo supervisorctl reread
sudo supervisorctl update
sudo supervisorctl start laravel-scheduler
```

---

## 🐳 Docker Environment

Jika menggunakan Docker, tambahkan service untuk cron:

```yaml
# docker-compose.yml
services:
  scheduler:
    build: .
    command: /bin/bash -c "while true; do php artisan schedule:run; sleep 60; done"
    volumes:
      - .:/var/www/html
    depends_on:
      - app
```

---

## 📊 Monitoring Scheduler

### Check if Scheduler Running
```bash
# Check cron status
sudo service cron status

# Check Laravel scheduler logs
tail -f storage/logs/laravel.log | grep schedule
```

### Debug Scheduler Issues
```bash
# Run scheduler manually to see output
php artisan schedule:run -v

# List all scheduled tasks
php artisan schedule:list

# Test scheduler without actually running
php artisan schedule:test
```

---

## 🚨 Troubleshooting

### Problem: Scheduler tidak jalan

**Checklist:**
1. ✅ Cron job sudah terpasang? → `crontab -l`
2. ✅ Cron service running? → `sudo service cron status`
3. ✅ PHP path benar? → `which php`
4. ✅ Project path benar?
5. ✅ File permissions OK? → `ls -la storage/logs`

**Solution:**
```bash
# Restart cron service
sudo service cron restart

# Test manual
cd /home/neurrochmat/Sirkular/smart-environment-web
php artisan schedule:run -v
```

### Problem: Permission denied

```bash
# Fix storage permissions
sudo chown -R www-data:www-data storage/
sudo chmod -R 775 storage/
```

---

## ✅ Deployment Checklist

Sebelum consider production ready, pastikan:

- [ ] Cron job terpasang dan verified (`crontab -l`)
- [ ] Cron service running (`sudo service cron status`)
- [ ] Test manual scheduler (`php artisan schedule:run`)
- [ ] Check logs ada output (`storage/logs/laravel.log`)
- [ ] Observer registered di `AppServiceProvider`
- [ ] Database migrations dijalankan
- [ ] Cache cleared (`php artisan cache:clear`)
- [ ] Config cached (`php artisan config:cache`)
- [ ] Environment file configured (`.env`)

---

## 📞 Support

Jika ada masalah dengan scheduler di production, check:
1. Cron logs: `/var/log/syslog` atau `/var/log/cron`
2. Laravel logs: `storage/logs/laravel.log`
3. Permissions: `ls -la storage/logs`

---

## 🎉 Summary

**DO in Production:**
- ✅ Setup cron job (one time)
- ✅ Verify cron running
- ✅ Monitor logs

**DON'T in Production:**
- ❌ Run `php artisan schedule:run` manually
- ❌ Forget to setup cron job
- ❌ Ignore scheduler errors in logs

**System akan otomatis generate deliveries via:**
1. Observer (instant, real-time) ← Primary
2. Scheduler (daily, backup) ← Secondary (needs cron job)

---

**Status:** Ready for production deployment! 🚀
