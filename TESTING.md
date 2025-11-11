# Testing Guide

This guide will help you test the Lunu Payment Gateway plugin before deploying to production.

## Prerequisites

- Magento 2.3.x or 2.4.x installed and configured
- Lunu plugin installed and activated
- Access to Magento admin panel
- Test products in your store

## Test Environment Setup

### 1. Enable Sandbox Mode

1. Go to `Stores` → `Configuration` → `Sales` → `Payment Methods` → `Lunu Pay`
2. Set **Enabled** to "Yes"
3. Set **Sandbox Mode** to "Yes"
4. Configure sandbox credentials:
   - **Sandbox App ID**: `8ce43c7a-2143-467c-b8b5-fa748c598ddd`
   - **Sandbox API Secret**: `f1819284-031e-42ad-8832-87c0f1145696`
5. Set **Enable Logging** to "Yes"
6. Save configuration and clear cache

### 2. Verify Installation

Run the following commands to verify the plugin is properly installed:

```bash
php bin/magento module:status Lunu_Merchant
# Should show: Module is enabled

php bin/magento setup:upgrade --dry-run
# Should complete without errors
```

## Test Cases

### Test Case 1: Basic Payment Flow (Happy Path)

**Objective**: Verify successful payment completion

**Steps**:
1. Browse your store as a customer
2. Add a product to cart
3. Proceed to checkout
4. Select "Cryptocurrencies via Lunu" as payment method
5. Complete billing/shipping information
6. Click "Place Order"
7. You should be redirected to Lunu widget
8. In sandbox mode, complete test payment
9. Verify redirect to success page
10. Check order status in admin (should be "Complete")

**Expected Result**: ✅ Order created and marked as complete

**Log Check**:
```bash
tail -f var/log/lunu.log
# Should show: Payment creation, callback received, order completed
```

---

### Test Case 2: Payment Cancellation

**Objective**: Verify proper handling of cancelled payments

**Steps**:
1. Start checkout process as in Test Case 1
2. Proceed to Lunu widget
3. Click cancel/back button
4. You should return to cart
5. Verify order status in admin

**Expected Result**: ✅ Order cancelled, customer can retry

---

### Test Case 3: Payment Timeout

**Objective**: Verify expired payment handling

**Setup**: Set payment timeout to 60 seconds in configuration

**Steps**:
1. Start checkout process
2. Proceed to Lunu widget
3. Wait for payment to expire (>60 seconds)
4. Try to complete payment
5. Check order status

**Expected Result**: ✅ Order marked as cancelled/expired

---

### Test Case 4: Callback Processing

**Objective**: Verify callback handling from Lunu

**Prerequisites**: Store must be publicly accessible

**Steps**:
1. Complete a payment
2. Monitor logs: `tail -f var/log/lunu.log`
3. Verify callback is received
4. Check payment status is updated

**Expected Result**: ✅ Callback logged, order status updated

**Log Pattern**:
```
Lunu Payment: Payment callback received
Lunu Payment: Payment verification
Lunu Payment: Order completed and email sent
```

---

### Test Case 5: Amount Verification

**Objective**: Ensure payment amounts match order totals

**Steps**:
1. Create order with various amounts ($10, $100, $1000)
2. Check logs for amount verification
3. Verify no amount mismatch errors

**Expected Result**: ✅ All amounts match correctly

---

### Test Case 6: Multiple Currencies

**Objective**: Test different store currencies

**Steps**:
1. Configure multiple currencies in store
2. Test payments in USD, EUR, GBP
3. Verify correct currency sent to Lunu

**Expected Result**: ✅ Currency correctly passed to Lunu API

---

### Test Case 7: Concurrent Orders

**Objective**: Test multiple simultaneous orders

**Steps**:
1. Open multiple browser sessions
2. Create orders simultaneously
3. Complete payments
4. Verify all orders processed correctly

**Expected Result**: ✅ All orders handled independently

---

### Test Case 8: Error Handling

**Objective**: Test error scenarios

**Test 8a: Invalid API Credentials**
1. Enter incorrect API credentials
2. Try to place order
3. Verify error message shown

**Test 8b: Network Failure**
1. Temporarily block outbound connections
2. Try to place order
3. Verify graceful error handling

**Expected Result**: ✅ Clear error messages, no crashes

---

## Validation Checklist

Before going to production, verify:

### Configuration
- [ ] Plugin enabled
- [ ] Production credentials configured
- [ ] Sandbox mode disabled
- [ ] Payment timeout appropriate (3600 seconds)
- [ ] Logging disabled (or logs secured)

### Functionality
- [ ] Payment flow works end-to-end
- [ ] Order status updates correctly
- [ ] Email notifications sent
- [ ] Cancelled orders handled properly
- [ ] Callbacks received successfully

### Security
- [ ] HTTPS enabled on entire site
- [ ] Callback URL publicly accessible
- [ ] API credentials secured
- [ ] No sensitive data in frontend

### Performance
- [ ] Payment creation < 2 seconds
- [ ] Callback processing < 1 second
- [ ] No memory leaks
- [ ] Proper resource cleanup

### User Experience
- [ ] Payment method visible at checkout
- [ ] Clear payment instructions
- [ ] Proper error messages
- [ ] Success/failure redirects work
- [ ] Cart restoration on cancellation

## Debugging Tips

### Enable Detailed Logging

```php
// In app/code/Lunu/Merchant/etc/adminhtml/config.xml
<logs_enabled>1</logs_enabled>
```

### Check Log Files

```bash
# Lunu specific logs
tail -f var/log/lunu.log

# Magento system logs
tail -f var/log/system.log
tail -f var/log/exception.log

# PHP errors
tail -f /var/log/php-fpm/error.log
```

### Test Callback Manually

```bash
curl -X POST https://yourstore.com/lunu/payment/callback \
  -H "Content-Type: application/json" \
  -d '{
    "id": "test-payment-id",
    "shop_order_id": "000000123",
    "status": "paid",
    "amount": "100.00"
  }'
```

### Verify Module Files

```bash
php bin/magento module:status
php bin/magento setup:di:compile --dry-run
```

### Clear Cache

```bash
php bin/magento cache:clean
php bin/magento cache:flush
```

## Common Issues

### Issue: Payment method not showing

**Solution**:
1. Verify module is enabled: `php bin/magento module:status`
2. Clear cache: `php bin/magento cache:flush`
3. Check configuration is saved
4. Verify no conflicting payment modules

### Issue: Callback not received

**Solution**:
1. Verify store is publicly accessible
2. Check firewall/security rules
3. Verify correct callback URL in logs
4. Test callback URL manually

### Issue: SSL errors

**Solution**:
1. Verify SSL certificate is valid
2. Check server has updated CA certificates
3. Verify PHP cURL supports SSL

### Issue: Order not updating

**Solution**:
1. Check callback is received (logs)
2. Verify payment ID matches
3. Check amount verification passes
4. Review exception.log for errors

## Production Testing

After deploying to production:

1. **Smoke Test**: Complete one small test transaction
2. **Monitor**: Watch logs for first few hours
3. **Alert**: Set up monitoring for failures
4. **Backup**: Ensure database backups are current
5. **Support**: Have Lunu support contact ready

## Load Testing (Optional)

For high-volume stores:

```bash
# Using Apache Bench
ab -n 100 -c 10 https://yourstore.com/checkout/

# Using curl with parallel requests
seq 1 100 | xargs -n1 -P10 curl -s "https://yourstore.com/lunu/payment/placeOrder"
```

## Support

If tests fail:
1. Check logs: `var/log/lunu.log`
2. Review this testing guide
3. Contact support: support@lunu.io

## Reporting Issues

When reporting issues, include:
- Magento version
- PHP version
- Plugin version
- Error logs
- Steps to reproduce
- Expected vs actual behavior

