# Deployment Guide - Lunu Payment Gateway for Magento 2

This guide provides step-by-step instructions for deploying the Lunu Payment Gateway plugin to production environments.

## Table of Contents

1. [Pre-Deployment Checklist](#pre-deployment-checklist)
2. [Deployment Methods](#deployment-methods)
3. [Installation Steps](#installation-steps)
4. [Configuration](#configuration)
5. [Post-Deployment Verification](#post-deployment-verification)
6. [Going Live](#going-live)
7. [Monitoring](#monitoring)
8. [Rollback Procedures](#rollback-procedures)
9. [Troubleshooting](#troubleshooting)

---

## Pre-Deployment Checklist

### System Requirements

Verify your environment meets the following requirements:

```bash
# Check PHP version (must be 7.3 or higher)
php -v

# Check required PHP extensions
php -m | grep -E "curl|json"

# Check Magento version
php bin/magento --version
```

**Required:**
- ✅ PHP 7.3 or higher (PHP 8.x supported)
- ✅ Magento 2.3.x or 2.4.x
- ✅ PHP extensions: curl, json
- ✅ HTTPS enabled on your store
- ✅ Public callback URL accessible from internet

### Lunu Account Requirements

- ✅ Active Lunu merchant account
- ✅ Production API credentials from https://console.lunupay.com
- ✅ Sandbox credentials for testing (optional but recommended)
- ✅ Store registered in Lunu console

### Backup Requirements

Before deployment, create backups:

```bash
# 1. Backup database
mysqldump -u [username] -p [database_name] > backup_$(date +%Y%m%d_%H%M%S).sql

# 2. Backup files
tar -czf magento_backup_$(date +%Y%m%d_%H%M%S).tar.gz /path/to/magento/

# 3. Backup current modules (if upgrading)
tar -czf modules_backup_$(date +%Y%m%d_%H%M%S).tar.gz app/code/
```

### Server Preparation

```bash
# 1. Enable maintenance mode
php bin/magento maintenance:enable

# 2. Clear cache
php bin/magento cache:flush

# 3. Check file permissions
ls -la app/code/
```

---

## Deployment Methods

### Method 1: Manual Installation (Recommended for First-Time Install)

**Advantages:**
- Full control over files
- Easy to verify installation
- No Composer conflicts

**Best for:**
- First-time installations
- Servers without Composer
- Quick testing

### Method 2: Composer Installation (Recommended for Production)

**Advantages:**
- Automated dependency management
- Easy updates
- Version control

**Best for:**
- Production environments
- Automated deployments
- CI/CD pipelines

### Method 3: Automated Deployment (Advanced)

**Advantages:**
- Fully automated
- Consistent deployments
- Rollback capabilities

**Best for:**
- Enterprise environments
- Multiple servers
- DevOps workflows

---

## Installation Steps

### Method 1: Manual Installation

#### Step 1: Upload Files

```bash
# Option A: Using SCP (from your local machine)
scp -r app/code/Lunu user@server:/path/to/magento/app/code/

# Option B: Using SFTP
# Connect via SFTP and upload:
# - app/code/Lunu/ to app/code/Lunu/

# Option C: Direct on server
cd /path/to/magento
mkdir -p app/code/Lunu
# Upload files to this directory
```

#### Step 2: Set Permissions

```bash
cd /path/to/magento

# Set ownership (adjust user:group to your web server user)
chown -R www-data:www-data app/code/Lunu/

# Set directory permissions
find app/code/Lunu/ -type d -exec chmod 755 {} \;

# Set file permissions
find app/code/Lunu/ -type f -exec chmod 644 {} \;
```

#### Step 3: Enable Module

```bash
# Enable the module
php bin/magento module:enable Lunu_Merchant

# Verify module is enabled
php bin/magento module:status Lunu_Merchant
# Should output: "Module is enabled"
```

#### Step 4: Run Setup

```bash
# Run setup upgrade
php bin/magento setup:upgrade

# Compile dependency injection
php bin/magento setup:di:compile

# Deploy static content (adjust locale as needed)
php bin/magento setup:static-content:deploy en_US -f

# Reindex (if needed)
php bin/magento indexer:reindex

# Flush cache
php bin/magento cache:flush
```

#### Step 5: Verify Installation

```bash
# Check module status
php bin/magento module:status | grep Lunu

# Verify files are in place
ls -la app/code/Lunu/Merchant/

# Check for any errors in logs
tail -f var/log/system.log
```

---

### Method 2: Composer Installation

#### Step 1: Add Repository (if not published to Packagist)

```bash
cd /path/to/magento

# Add private repository (adjust URL)
composer config repositories.lunu git https://github.com/lunu/magento2-plugin.git
```

#### Step 2: Require Package

```bash
# Install the package
composer require lunu/magento2-plugin:^2.0

# If installing from local archive
composer config repositories.lunu path /path/to/lunu-plugin
composer require lunu/magento2-plugin:@dev
```

#### Step 3: Enable and Setup

```bash
# Enable module
php bin/magento module:enable Lunu_Merchant

# Run setup
php bin/magento setup:upgrade
php bin/magento setup:di:compile
php bin/magento setup:static-content:deploy -f
php bin/magento cache:flush
```

---

### Method 3: Automated Deployment Script

Create a deployment script:

```bash
#!/bin/bash
# deploy-lunu.sh

set -e

MAGENTO_ROOT="/path/to/magento"
BACKUP_DIR="/path/to/backups"
DATE=$(date +%Y%m%d_%H%M%S)

echo "Starting Lunu Payment Gateway deployment..."

# 1. Create backup
echo "Creating backup..."
mysqldump -u root -p magento_db > "${BACKUP_DIR}/db_backup_${DATE}.sql"
tar -czf "${BACKUP_DIR}/code_backup_${DATE}.tar.gz" "${MAGENTO_ROOT}/app/code/"

# 2. Enable maintenance mode
echo "Enabling maintenance mode..."
php "${MAGENTO_ROOT}/bin/magento" maintenance:enable

# 3. Install/Update module
echo "Installing module..."
# (Copy files or run composer here)

# 4. Run Magento setup
echo "Running Magento setup..."
php "${MAGENTO_ROOT}/bin/magento" module:enable Lunu_Merchant
php "${MAGENTO_ROOT}/bin/magento" setup:upgrade
php "${MAGENTO_ROOT}/bin/magento" setup:di:compile
php "${MAGENTO_ROOT}/bin/magento" setup:static-content:deploy en_US -f

# 5. Clear cache
echo "Clearing cache..."
php "${MAGENTO_ROOT}/bin/magento" cache:flush

# 6. Disable maintenance mode
echo "Disabling maintenance mode..."
php "${MAGENTO_ROOT}/bin/magento" maintenance:disable

echo "Deployment completed successfully!"
```

Make it executable and run:

```bash
chmod +x deploy-lunu.sh
./deploy-lunu.sh
```

---

## Configuration

### Step 1: Access Admin Panel

1. Log in to Magento Admin Panel
2. Navigate to: **Stores** → **Configuration** → **Sales** → **Payment Methods**
3. Find and expand **Lunu Pay** section

### Step 2: Sandbox Configuration (Testing)

```
Enabled: Yes
Sandbox Mode: Yes
Sandbox App ID: 8ce43c7a-2143-467c-b8b5-fa748c598ddd
Sandbox API Secret: f1819284-031e-42ad-8832-87c0f1145696
Payment Timeout: 3600
Enable Logging: Yes
```

Click **Save Config**

### Step 3: Test Sandbox Installation

```bash
# Clear cache
php bin/magento cache:flush

# Test by placing an order
# 1. Browse store as customer
# 2. Add product to cart
# 3. Checkout with "Cryptocurrencies via Lunu"
# 4. Complete sandbox payment
# 5. Verify order status updates
```

### Step 4: Monitor Logs

```bash
# Watch logs in real-time
tail -f var/log/lunu.log

# Check for errors
grep -i error var/log/lunu.log
grep -i failed var/log/lunu.log
```

### Step 5: Production Configuration

Once sandbox testing is successful:

```
Enabled: Yes
Sandbox Mode: No
App ID: [YOUR_PRODUCTION_APP_ID]
API Secret: [YOUR_PRODUCTION_API_SECRET]
Payment Timeout: 3600
Lunu Gift Enabled: Yes (optional)
Enable Logging: No (or Yes for initial monitoring)
```

Click **Save Config** and flush cache.

---

## Post-Deployment Verification

### Verification Checklist

```bash
# 1. Verify module is active
php bin/magento module:status Lunu_Merchant
# Expected: "Module is enabled"

# 2. Check for compilation errors
php bin/magento setup:di:compile --dry-run
# Expected: No errors

# 3. Verify configuration
php bin/magento config:show payment/lunu_merchant/active
# Expected: 1

# 4. Check payment methods
php bin/magento payment:method:list
# Expected: lunu_merchant listed

# 5. Test frontend
curl -I https://yourstore.com/checkout/
# Expected: 200 OK

# 6. Check logs
tail -20 var/log/lunu.log
# Expected: No critical errors
```

### Frontend Verification

1. **Customer View:**
   - Visit checkout page
   - Verify "Cryptocurrencies via Lunu" appears in payment methods
   - Check payment method logo/icon displays correctly

2. **Test Order Flow:**
   - Place a small test order (sandbox or production)
   - Verify redirect to Lunu widget
   - Complete payment
   - Verify order status updates
   - Check email notifications sent

3. **Admin Verification:**
   - Check order appears in admin
   - Verify payment information stored
   - Check order status is correct

---

## Going Live

### Pre-Launch Checklist

- [ ] Sandbox testing completed successfully
- [ ] Production API credentials configured
- [ ] Sandbox mode disabled
- [ ] Test order completed in production
- [ ] Email notifications verified
- [ ] Callback URL tested
- [ ] SSL certificate valid
- [ ] Logging configured appropriately
- [ ] Backup created
- [ ] Monitoring set up
- [ ] Support team notified

### Launch Process

```bash
# 1. Final configuration check
php bin/magento config:show payment/lunu_merchant

# 2. Clear all caches
php bin/magento cache:clean
php bin/magento cache:flush
rm -rf var/cache/* var/page_cache/* var/view_preprocessed/*

# 3. Warm up cache (optional)
curl -s https://yourstore.com/ > /dev/null
curl -s https://yourstore.com/checkout/ > /dev/null

# 4. Disable maintenance mode if enabled
php bin/magento maintenance:disable

# 5. Monitor logs
tail -f var/log/lunu.log var/log/system.log
```

### First Transaction Monitoring

For the first few production transactions:

1. **Monitor in Real-Time:**
   ```bash
   # Terminal 1: Lunu logs
   tail -f var/log/lunu.log
   
   # Terminal 2: System logs
   tail -f var/log/system.log
   
   # Terminal 3: PHP errors (adjust path)
   tail -f /var/log/php-fpm/error.log
   ```

2. **Check Each Step:**
   - Payment request creation
   - Redirect to widget
   - Callback reception
   - Order status update
   - Email notification

3. **Verify Admin:**
   - Order appears correctly
   - Payment details saved
   - Status transitions proper

---

## Monitoring

### Log Monitoring

```bash
# Real-time monitoring
tail -f var/log/lunu.log

# Search for errors
grep -i error var/log/lunu.log | tail -20

# Monitor payment flow
grep -E "Payment|callback|Order" var/log/lunu.log

# Check last 24 hours activity
find var/log -name "lunu.log*" -mtime -1 -exec tail -50 {} \;
```

### Performance Monitoring

```bash
# Check API response times (if logging enabled)
grep "Request successful" var/log/lunu.log | grep -oP "status: \K[0-9]+"

# Monitor order processing
mysql -u root -p magento_db -e "
  SELECT COUNT(*) as total_orders, 
         SUM(CASE WHEN status='complete' THEN 1 ELSE 0 END) as completed,
         SUM(CASE WHEN status='canceled' THEN 1 ELSE 0 END) as canceled
  FROM sales_order
  WHERE payment_method='lunu_merchant'
  AND created_at > DATE_SUB(NOW(), INTERVAL 24 HOUR);
"
```

### Automated Monitoring Script

```bash
#!/bin/bash
# monitor-lunu.sh - Run via cron every 15 minutes

MAGENTO_ROOT="/path/to/magento"
LOG_FILE="${MAGENTO_ROOT}/var/log/lunu.log"
ALERT_EMAIL="admin@yourstore.com"

# Check for errors in last 15 minutes
ERRORS=$(find "$LOG_FILE" -mmin -15 -exec grep -i "error\|failed" {} \; | wc -l)

if [ "$ERRORS" -gt 5 ]; then
    echo "Lunu Payment Gateway: $ERRORS errors detected in last 15 minutes" | \
        mail -s "Alert: Lunu Payment Issues" "$ALERT_EMAIL"
fi
```

Add to cron:
```bash
*/15 * * * * /path/to/monitor-lunu.sh
```

### Health Check Endpoint

Create a custom health check:

```bash
# Quick health check
php bin/magento lunu:check 2>&1

# Or check configuration
php bin/magento config:show payment/lunu_merchant/active
```

---

## Rollback Procedures

### Emergency Rollback (Immediate)

If critical issues occur:

```bash
# 1. Enable maintenance mode
php bin/magento maintenance:enable

# 2. Disable the module
php bin/magento module:disable Lunu_Merchant

# 3. Flush cache
php bin/magento cache:flush

# 4. Disable maintenance mode
php bin/magento maintenance:disable
```

### Full Rollback (Complete Removal)

```bash
# 1. Enable maintenance mode
php bin/magento maintenance:enable

# 2. Disable module
php bin/magento module:disable Lunu_Merchant

# 3. Remove files
rm -rf app/code/Lunu/

# 4. Run setup upgrade
php bin/magento setup:upgrade

# 5. Clear cache and compile
php bin/magento cache:flush
php bin/magento setup:di:compile

# 6. Disable maintenance mode
php bin/magento maintenance:disable
```

### Restore from Backup

```bash
# 1. Restore database
mysql -u root -p magento_db < backup_YYYYMMDD_HHMMSS.sql

# 2. Restore files
tar -xzf code_backup_YYYYMMDD_HHMMSS.tar.gz -C /

# 3. Clear cache
php bin/magento cache:flush

# 4. Verify
php bin/magento module:status
```

---

## Troubleshooting

### Common Issues and Solutions

#### Issue 1: Module Not Showing in Admin

**Symptoms:** Payment method not visible in admin configuration

**Solution:**
```bash
# Clear cache
php bin/magento cache:clean config
php bin/magento cache:flush

# Verify module is enabled
php bin/magento module:status Lunu_Merchant

# If disabled, enable it
php bin/magento module:enable Lunu_Merchant
php bin/magento setup:upgrade
```

#### Issue 2: Payment Method Not Showing at Checkout

**Symptoms:** "Cryptocurrencies via Lunu" not visible at checkout

**Solutions:**
```bash
# 1. Verify configuration
php bin/magento config:show payment/lunu_merchant/active
# Should return: 1

# 2. Clear cache
php bin/magento cache:clean
rm -rf var/cache/* var/page_cache/*

# 3. Regenerate static content
php bin/magento setup:static-content:deploy -f

# 4. Check JavaScript
# Open browser console, look for JavaScript errors
```

#### Issue 3: Callback Not Received

**Symptoms:** Orders not updating after payment

**Diagnosis:**
```bash
# Check if callback URL is accessible
curl -X POST https://yourstore.com/lunu/payment/callback \
  -H "Content-Type: application/json" \
  -d '{"test": "data"}'

# Should return: OK
```

**Solutions:**
- Verify store is publicly accessible (not localhost)
- Check firewall rules allow incoming POST requests
- Verify SSL certificate is valid
- Check server logs for blocked requests

#### Issue 4: SSL Verification Failures

**Symptoms:** API requests failing with SSL errors

**Diagnosis:**
```bash
# Test SSL connectivity
curl -v https://api.lunupay.com

# Check PHP cURL SSL support
php -r "var_dump(curl_version());"
```

**Solutions:**
```bash
# Update CA certificates (Ubuntu/Debian)
sudo apt-get update
sudo apt-get install ca-certificates

# Update CA certificates (CentOS/RHEL)
sudo yum update ca-certificates
```

#### Issue 5: Orders Stuck in Pending

**Symptoms:** Orders not transitioning to complete

**Solutions:**
1. Check logs: `tail -f var/log/lunu.log`
2. Verify callback is being received
3. Check payment ID matches
4. Verify amount verification passes

#### Issue 6: Performance Issues

**Symptoms:** Slow checkout process

**Solutions:**
```bash
# Enable production mode
php bin/magento deploy:mode:set production

# Enable caching
php bin/magento cache:enable

# Use Redis for cache (if available)
# Configure in app/etc/env.php
```

### Getting Help

1. **Check Logs:**
   ```bash
   tail -100 var/log/lunu.log
   tail -100 var/log/system.log
   tail -100 var/log/exception.log
   ```

2. **Enable Debug Logging:**
   - Admin: Stores → Configuration → Sales → Payment Methods → Lunu Pay
   - Set "Enable Logging" to "Yes"
   - Save and test again

3. **Contact Support:**
   - Email: support@lunu.io
   - Include:
     - Magento version
     - PHP version
     - Plugin version
     - Relevant log entries
     - Steps to reproduce

---

## Deployment Checklist

Print this checklist for each deployment:

### Pre-Deployment
- [ ] Backup database
- [ ] Backup files
- [ ] Review CHANGELOG
- [ ] Test in staging environment
- [ ] Notify team of deployment

### Deployment
- [ ] Enable maintenance mode
- [ ] Upload files / run composer
- [ ] Set correct permissions
- [ ] Enable module
- [ ] Run setup:upgrade
- [ ] Compile DI
- [ ] Deploy static content
- [ ] Flush cache

### Post-Deployment
- [ ] Verify module status
- [ ] Test in sandbox mode
- [ ] Configure production credentials
- [ ] Test production order
- [ ] Verify callbacks working
- [ ] Check email notifications
- [ ] Monitor logs for 1 hour
- [ ] Disable maintenance mode

### Final
- [ ] Update documentation
- [ ] Notify team deployment complete
- [ ] Monitor for 24 hours
- [ ] Archive deployment logs

---

## Best Practices

### Security
1. Always use HTTPS
2. Keep API credentials secure
3. Regularly rotate credentials
4. Monitor logs for suspicious activity
5. Keep Magento and PHP updated

### Performance
1. Use production mode in production
2. Enable all Magento caches
3. Use Redis/Varnish if available
4. Monitor API response times
5. Disable debug logging in production

### Maintenance
1. Test updates in staging first
2. Schedule deployments during low traffic
3. Keep backups for 30 days
4. Document all changes
5. Review logs weekly

---

## Support and Resources

- **Documentation:** README.md, TESTING.md, SECURITY.md
- **Changelog:** CHANGELOG.md
- **Email Support:** support@lunu.io
- **Lunu Console:** https://console.lunupay.com
- **Magento DevDocs:** https://devdocs.magento.com

---

**Version:** 2.0.1  
**Last Updated:** 2025-10-10  
**Maintained by:** Lunu Solutions GmbH

