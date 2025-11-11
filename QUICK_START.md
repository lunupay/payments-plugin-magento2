# Quick Start Guide - Lunu Payment Gateway

Get up and running with Lunu payments in 15 minutes.

## Prerequisites

- ✅ Magento 2.3.x or 2.4.x installed
- ✅ PHP 7.3+ with curl and json extensions
- ✅ HTTPS enabled on your store
- ✅ Lunu merchant account (register at https://console.lunupay.com)

---

## Step 1: Install (5 minutes)

### Linux/Mac

```bash
cd /path/to/magento
# Copy plugin files
cp -r /path/to/lunu-plugin/app/code/Lunu app/code/

# Enable and install
php bin/magento module:enable Lunu_Merchant
php bin/magento setup:upgrade
php bin/magento setup:di:compile
php bin/magento setup:static-content:deploy -f
php bin/magento cache:flush
```

### Windows

```batch
cd C:\xampp\htdocs\magento2

REM Use automated script
deploy-windows.bat

REM Or manually copy files to app\code\Lunu\
```

---

## Step 2: Configure Sandbox (5 minutes)

1. **Access Admin Panel:**
   - Navigate to: `Stores` → `Configuration` → `Sales` → `Payment Methods`
   - Expand: `Lunu Pay`

2. **Enter Sandbox Credentials:**
   ```
   Enabled: Yes
   Sandbox Mode: Yes
   Sandbox App ID: 8ce43c7a-2143-467c-b8b5-fa748c598ddd
   Sandbox API Secret: f1819284-031e-42ad-8832-87c0f1145696
   Payment Timeout: 3600
   Enable Logging: Yes
   ```

3. **Save and Clear Cache:**
   ```bash
   # Linux/Mac
   php bin/magento cache:flush
   
   # Windows
   php bin\magento cache:flush
   ```

---

## Step 3: Test (5 minutes)

1. **Place Test Order:**
   - Visit your store frontend
   - Add a product to cart
   - Go to checkout
   - Select "Cryptocurrencies via Lunu"
   - Complete billing information
   - Click "Place Order"

2. **Complete Sandbox Payment:**
   - You'll be redirected to Lunu widget
   - Select a cryptocurrency
   - Complete the test payment
   - Should redirect back to success page

3. **Verify in Admin:**
   - Check order in admin panel
   - Status should be "Complete"
   - Check `var/log/lunu.log` for details

---

## Step 4: Go Live

### Get Production Credentials

1. Log in to https://console.lunupay.com
2. Navigate to: `Developer Options`
3. Copy your production App ID and API Secret

### Update Configuration

1. **Admin Panel:**
   - `Stores` → `Configuration` → `Sales` → `Payment Methods` → `Lunu Pay`

2. **Production Settings:**
   ```
   Enabled: Yes
   Sandbox Mode: No
   App ID: [Your Production App ID]
   API Secret: [Your Production API Secret]
   Payment Timeout: 3600
   Enable Logging: No (or Yes for initial monitoring)
   ```

3. **Save and Test:**
   - Save configuration
   - Clear cache
   - Place a small real order to verify

---

## Common Issues & Solutions

### Payment Method Not Showing

```bash
# Clear cache
php bin/magento cache:clean
php bin/magento cache:flush

# Regenerate static content
php bin/magento setup:static-content:deploy -f
```

### Module Not Enabled

```bash
# Check status
php bin/magento module:status Lunu_Merchant

# If disabled, enable it
php bin/magento module:enable Lunu_Merchant
php bin/magento setup:upgrade
```

### Callbacks Not Working

**Issue:** Store must be publicly accessible

**Solutions:**
- ✅ Use a real domain (not localhost)
- ✅ Enable HTTPS
- ✅ For local testing, use ngrok: `ngrok http 80`

### Check Logs

```bash
# Linux/Mac
tail -f var/log/lunu.log

# Windows
type var\log\lunu.log
# Or: Get-Content var\log\lunu.log -Wait -Tail 50
```

---

## Configuration Reference

### Minimal Configuration (Sandbox)

```
Enabled: Yes
Sandbox Mode: Yes
Sandbox App ID: 8ce43c7a-2143-467c-b8b5-fa748c598ddd
Sandbox API Secret: f1819284-031e-42ad-8832-87c0f1145696
```

### Production Configuration

```
Enabled: Yes
Sandbox Mode: No
App ID: [Your Production App ID]
API Secret: [Your Production API Secret]
Payment Timeout: 3600
Enable Logging: No
```

### All Options Explained

| Option | Description | Default |
|--------|-------------|---------|
| **Enabled** | Enable/disable payment method | No |
| **App ID** | Production API App ID | (empty) |
| **API Secret** | Production API Secret | (empty) |
| **Sandbox Mode** | Use test environment | No |
| **Sandbox App ID** | Sandbox API App ID | 8ce43c7a... |
| **Sandbox API Secret** | Sandbox API Secret | f1819284... |
| **Payment Timeout** | Payment expiration (seconds) | 3600 |
| **Lunu Gift Enabled** | Enable Lunu gift feature | No |
| **Enable Logging** | Log to var/log/lunu.log | No |

---

## What Happens During a Payment?

1. **Customer Checkout:**
   - Customer selects "Cryptocurrencies via Lunu"
   - Clicks "Place Order"

2. **Order Creation:**
   - Magento creates order with "Pending Payment" status
   - Sends order details to Lunu API

3. **Payment Widget:**
   - Customer redirected to Lunu widget
   - Selects cryptocurrency (BTC, ETH, etc.)
   - Completes payment

4. **Callback Processing:**
   - Lunu sends payment confirmation to your store
   - Magento receives callback
   - Updates order status to "Complete"
   - Sends order confirmation email

5. **Settlement:**
   - You receive funds in fiat currency
   - Customer receives goods/services

---

## Next Steps

### For Testing
- Read: [TESTING.md](TESTING.md) - Comprehensive testing guide
- Test various scenarios: success, cancellation, timeout
- Verify email notifications

### For Production
- Read: [DEPLOYMENT.md](DEPLOYMENT.md) or [DEPLOYMENT_WINDOWS.md](DEPLOYMENT_WINDOWS.md)
- Set up monitoring
- Configure proper logging
- Test rollback procedures

### For Security
- Read: [SECURITY.md](SECURITY.md) - Security best practices
- Enable HTTPS everywhere
- Secure API credentials
- Monitor logs regularly

---

## Need Help?

### Documentation
- **Full README:** [README.md](README.md)
- **Testing Guide:** [TESTING.md](TESTING.md)
- **Deployment:** [DEPLOYMENT.md](DEPLOYMENT.md)
- **Windows:** [DEPLOYMENT_WINDOWS.md](DEPLOYMENT_WINDOWS.md)
- **Security:** [SECURITY.md](SECURITY.md)
- **Changelog:** [CHANGELOG.md](CHANGELOG.md)

### Support
- **Email:** support@lunu.io
- **Website:** https://lunu.io
- **Console:** https://console.lunupay.com

### Troubleshooting
1. Check logs: `var/log/lunu.log`
2. Review [TESTING.md](TESTING.md) troubleshooting section
3. Contact support with log excerpts

---

## Success Checklist

- [ ] Plugin installed successfully
- [ ] Module enabled
- [ ] Sandbox configured
- [ ] Test order completed
- [ ] Order status updated correctly
- [ ] Production credentials obtained
- [ ] Production configured
- [ ] Real test order completed
- [ ] Monitoring set up
- [ ] Team trained

---

**Congratulations!** You're now accepting cryptocurrency payments! 🎉

For questions or support, contact: support@lunu.io

---

**Version:** 2.0.1  
**Last Updated:** 2025-10-10  
**Estimated Setup Time:** 15 minutes

