# Changelog

All notable changes to the Lunu Payment Gateway for Magento 2 will be documented in this file.

The format is based on [Keep a Changelog](https://keepachangelog.com/en/1.0.0/),
and this project adheres to [Semantic Versioning](https://semver.org/spec/v2.0.0.html).

## [2.0.1] - 2025-10-10

### Security
- **CRITICAL**: Enabled SSL certificate verification for all API requests (CVE protection)
- Removed production API credentials from public documentation
- Improved authentication handling and credential validation

### Changed
- Complete refactoring of Payment model for better maintainability
- Replaced global constants with class constants
- Implemented proper Magento logging system (logs to var/log/lunu.log)
- Removed direct ObjectManager usage from controllers
- Enhanced environment detection logic
- Improved error handling throughout the codebase

### Fixed
- Fixed constructor side effects in Callback controller
- Fixed version inconsistency between composer.json and module.xml
- Added CSRF protection to callback endpoint
- Fixed payment amount comparison precision issues
- Improved quote restoration on payment initiation

### Added
- PHP 8.x compatibility with strict type declarations
- Comprehensive PHPDoc blocks throughout codebase
- Proper dependency injection for all dependencies
- Enhanced admin configuration with better field descriptions
- Detailed logging system for debugging
- User-friendly cancellation message
- Support for Magento 2.4.x

### Documentation
- Updated README with system requirements and compatibility matrix
- Added CHANGELOG for version tracking
- Improved installation instructions
- Updated copyright notices to 2025
- Added MIT license references throughout code

### Removed
- Removed commented debug code
- Removed hardcoded development environment detection
- Cleaned up unused variables and functions

## [2.0.0] - Previous Release

### Added
- Initial release of Lunu Payment Gateway
- Cryptocurrency payment support (BTC, ETH, BNB, TRX, etc.)
- Sandbox and production mode support
- Order management and status synchronization
- Widget integration for payment flow
- Admin configuration panel

---

## Version Support

| Version | Magento 2.3.x | Magento 2.4.x | PHP 7.3 | PHP 7.4 | PHP 8.0+ |
|---------|---------------|---------------|---------|---------|----------|
| 2.0.1   | ✓             | ✓             | ✓       | ✓       | ✓        |
| 2.0.0   | ✓             | Limited       | ✓       | ✓       | ✗        |

## Upgrade Guide

### From 2.0.0 to 2.0.1

1. Backup your current installation
2. Replace the module files with the new version
3. Run the following commands:
   ```bash
   php bin/magento setup:upgrade
   php bin/magento setup:di:compile
   php bin/magento cache:flush
   ```
4. Verify your API credentials are still configured correctly in the admin panel
5. Test payment flow in sandbox mode before enabling in production

### Important Notes

- **Security**: Version 2.0.1 includes critical security fixes. Upgrade is strongly recommended.
- **Logging**: New logging system can be enabled in admin configuration for debugging.
- **Compatibility**: Fully tested with Magento 2.3.x and 2.4.x.

