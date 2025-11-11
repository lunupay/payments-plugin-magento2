# Lunu Payment Gateway for Magento 2

## Description

Accept cryptocurrency payments (Bitcoin, Ethereum, BNB, TRX, and more) in your Magento 2 store with automatic conversion to fiat currency. Payments go directly to your account in local currency via LunuPay (lunupay.com).

---

## 🚀 Quick Start

**New to Lunu?** See [QUICK_START.md](QUICK_START.md) for a 15-minute setup guide.

**Ready to deploy?**
- **Linux/Mac:** [DEPLOYMENT.md](DEPLOYMENT.md)
- **Windows:** [DEPLOYMENT_WINDOWS.md](DEPLOYMENT_WINDOWS.md)

**Need navigation help?** See [DOCUMENTATION_INDEX.md](DOCUMENTATION_INDEX.md) for a complete documentation map

---

## Requirements

- Magento 2.3.x or 2.4.x
- PHP 7.3 or higher
- PHP extensions: curl, json
- Valid Lunu merchant account (register at https://console.lunupay.com)

## Installation

Copy the folder ``` app/code/Lunu ``` to the site directory ``` app/code/ ```


Then execute the following commands from the Magento root directory:

```bash
php bin/magento module:enable Lunu_Merchant
php bin/magento setup:upgrade
php bin/magento setup:di:compile
php bin/magento setup:static-content:deploy -f
php bin/magento cache:flush
```

## Configuration

1. Log in to your Magento Admin Panel
2. Navigate to `Stores` → `Configuration` → `Sales` → `Payment Methods`
3. Find and expand the **Lunu Pay** section
4. Configure the following settings:

   - **Enabled**: Set to "Yes" to enable the payment method
   - **App ID**: Your production App ID from Lunu console
   - **API Secret**: Your production API Secret from Lunu console
   - **Sandbox Mode**: Enable for testing with sandbox credentials
   - **Sandbox App ID**: Your sandbox App ID (optional, for testing)
   - **Sandbox API Secret**: Your sandbox API Secret (optional, for testing)
   - **Payment Timeout**: Payment expiration time in seconds (default: 3600)
   - **Lunu Gift Enabled**: Enable Lunu gift feature
   - **Enable Logging**: Enable detailed logging for debugging (logs to `var/log/lunu.log`)

5. Click **Save Config**
6. Clear cache: `php bin/magento cache:flush`



# Attention!

Keep in mind that if the site in which You are using sandbox payments is not publicly
accessible for requests from the Internet, then notifications of changes in
the status of payments from Our processing service will not be able to reach
Your online store, as a result of which the status of orders in your store will not change.




## API Credentials

You can get your credentials in your account on the console.lunupay.com website
in the section https://console.lunupay.com/developer-options  

### Sandbox Mode (for testing)

For sandbox and development, you can use the following sandbox credentials:

  - Sandbox App Id: 8ce43c7a-2143-467c-b8b5-fa748c598ddd
  - Sandbox API Secret: f1819284-031e-42ad-8832-87c0f1145696

**Note:** For production use, you must obtain your own API credentials from the Lunu console.

## Features

- ✅ Accept multiple cryptocurrencies (Bitcoin, Ethereum, BNB, TRX, and more)
- ✅ Automatic conversion to fiat currency
- ✅ Secure payment processing with SSL encryption
- ✅ Sandbox mode for testing
- ✅ Real-time payment status updates via callbacks
- ✅ Order status synchronization
- ✅ Comprehensive logging for debugging
- ✅ Compatible with Magento 2.3.x and 2.4.x
- ✅ PHP 8.x support

## How It Works

1. Customer selects "Cryptocurrencies via Lunu" at checkout
2. Plugin creates a payment request with Lunu
3. Customer is redirected to Lunu widget to complete payment
4. Customer chooses cryptocurrency and completes transaction
5. Lunu sends payment confirmation callback to your store
6. Order status is updated automatically
7. Store receives funds in local currency

## Troubleshooting

### Payment callbacks not working

Make sure your Magento installation is publicly accessible from the internet. Lunu needs to send HTTP callbacks to your store to update payment status.

### Logging

Enable detailed logging in the admin configuration to debug issues. Logs are written to `var/log/lunu.log`.

### Testing

Always test in sandbox mode before enabling in production:
1. Enable "Sandbox Mode" in configuration
2. Use sandbox credentials provided above
3. Make test purchases to verify functionality
4. Check logs for any errors

## Support

- Email: support@lunu.io
- Website: https://lunu.io
- Console: https://console.lunupay.com

## License

This plugin is licensed under the MIT License. See [LICENSE](LICENSE) file for details.

## Deployment

### Quick Start

**Linux/Mac Users:**
```bash
# Use automated deployment script
./package.sh  # Create distribution package
# See DEPLOYMENT.md for full guide
```

**Windows Users:**
```batch
# Use automated deployment batch file
deploy-windows.bat
# See DEPLOYMENT_WINDOWS.md for full guide
```

### Detailed Guides

- **Linux/Mac/Production:** [DEPLOYMENT.md](DEPLOYMENT.md) - Complete production deployment guide
- **Windows/XAMPP/WAMP:** [DEPLOYMENT_WINDOWS.md](DEPLOYMENT_WINDOWS.md) - Windows-specific instructions

Both guides include:
- Step-by-step installation
- Configuration instructions
- Testing procedures
- Rollback procedures
- Troubleshooting tips

## Changelog

See [CHANGELOG.md](CHANGELOG.md) for version history and upgrade instructions.
