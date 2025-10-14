#!/bin/bash

# Production Setup Helper Script
# Run this script on production server after deployment

echo "================================================"
echo "🚀 Laravel Production Setup Helper"
echo "================================================"
echo ""

# Get current directory
CURRENT_DIR=$(pwd)
echo "📁 Current directory: $CURRENT_DIR"
echo ""

# Check if we're in Laravel project
if [ ! -f "artisan" ]; then
    echo "❌ Error: artisan file not found!"
    echo "   Please run this script from Laravel project root directory"
    exit 1
fi

echo "✅ Laravel project detected"
echo ""

# Check PHP
PHP_PATH=$(which php)
if [ -z "$PHP_PATH" ]; then
    echo "❌ Error: PHP not found in PATH"
    exit 1
fi

echo "✅ PHP found at: $PHP_PATH"
PHP_VERSION=$($PHP_PATH -v | head -n 1)
echo "   Version: $PHP_VERSION"
echo ""

# Check if crontab command exists
if ! command -v crontab &> /dev/null; then
    echo "❌ Error: crontab command not found!"
    echo "   Please install cron package first:"
    echo "   sudo apt-get install cron"
    exit 1
fi

echo "✅ Crontab command available"
echo ""

# Check if cron job already exists
EXISTING_CRON=$(crontab -l 2>/dev/null | grep -c "schedule:run")

if [ "$EXISTING_CRON" -gt 0 ]; then
    echo "⚠️  Warning: Cron job for Laravel scheduler already exists!"
    echo ""
    echo "Current crontab:"
    crontab -l | grep "schedule:run"
    echo ""
    read -p "Do you want to replace it? (y/n): " -n 1 -r
    echo ""
    if [[ ! $REPLY =~ ^[Yy]$ ]]; then
        echo "❌ Setup cancelled"
        exit 0
    fi
    # Remove existing cron
    crontab -l | grep -v "schedule:run" | crontab -
fi

# Add cron job
CRON_ENTRY="* * * * * cd $CURRENT_DIR && $PHP_PATH artisan schedule:run >> /dev/null 2>&1"

echo "📝 Adding cron job..."
echo "   Entry: $CRON_ENTRY"
echo ""

(crontab -l 2>/dev/null; echo "$CRON_ENTRY") | crontab -

if [ $? -eq 0 ]; then
    echo "✅ Cron job added successfully!"
else
    echo "❌ Failed to add cron job"
    exit 1
fi

echo ""
echo "================================================"
echo "Verifying setup..."
echo "================================================"
echo ""

# Verify cron job
echo "📋 Current crontab:"
crontab -l | grep "schedule:run"
echo ""

# Test scheduler
echo "🧪 Testing scheduler..."
$PHP_PATH artisan schedule:list
echo ""

# Check permissions
echo "🔐 Checking storage permissions..."
if [ -w "storage/logs" ]; then
    echo "✅ storage/logs is writable"
else
    echo "⚠️  Warning: storage/logs is not writable!"
    echo "   Run: sudo chown -R $USER:$USER storage/"
    echo "   Or:  sudo chmod -R 775 storage/"
fi

echo ""
echo "================================================"
echo "✅ Setup Complete!"
echo "================================================"
echo ""
echo "Next steps:"
echo "1. ✅ Cron job installed - Will run every minute"
echo "2. 🔍 Monitor logs: tail -f storage/logs/laravel.log"
echo "3. 🧪 Test manually: php artisan schedule:run"
echo "4. 📊 Check schedule: php artisan schedule:list"
echo ""
echo "Scheduler will automatically run:"
echo "• deliveries:generate --days=7 (daily at 00:00)"
echo ""
echo "🎉 Your Laravel Scheduler is now active!"
echo ""
