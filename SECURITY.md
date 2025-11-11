# Security Policy

## Supported Versions

We take security seriously and actively maintain the following versions:

| Version | Supported          |
| ------- | ------------------ |
| 2.0.1   | :white_check_mark: |
| 2.0.0   | :x:                |
| < 2.0   | :x:                |

## Security Updates in Version 2.0.1

Version 2.0.1 includes critical security fixes:

- ✅ SSL certificate verification enabled for all API communications
- ✅ Removal of production credentials from public documentation
- ✅ CSRF protection for callback endpoints
- ✅ Enhanced authentication and credential validation
- ✅ Secure logging practices (sensitive data removed from logs)
- ✅ Improved error handling to prevent information disclosure

## Reporting a Vulnerability

If you discover a security vulnerability in the Lunu Payment Gateway plugin, please report it responsibly:

### Do NOT:
- Open a public GitHub issue
- Disclose the vulnerability publicly before it has been addressed

### Please DO:
1. Email details to: **security@lunu.io**
2. Include:
   - Description of the vulnerability
   - Steps to reproduce
   - Potential impact
   - Suggested fix (if available)
   - Your contact information

### What to Expect:
- **Initial Response**: Within 48 hours
- **Status Update**: Within 7 days
- **Fix Timeline**: Critical issues within 14 days, others within 30 days
- **Credit**: We will credit researchers who responsibly disclose vulnerabilities

## Security Best Practices

When using the Lunu Payment Gateway:

### For Merchants:

1. **Keep Updated**: Always use the latest version
2. **Secure Credentials**: 
   - Store API credentials securely
   - Use different credentials for production and sandbox
   - Rotate credentials periodically
3. **HTTPS Only**: Ensure your Magento store runs on HTTPS
4. **Access Control**: Restrict admin panel access
5. **Monitor Logs**: Enable logging and monitor for suspicious activity
6. **Test First**: Always test in sandbox mode before production

### For Developers:

1. **Code Review**: Review all plugin updates before deployment
2. **Secure Configuration**: Store sensitive config in secure locations
3. **Input Validation**: The plugin validates all inputs, but verify in your environment
4. **Callback Security**: Ensure callback endpoint is accessible but secured
5. **Database Security**: Follow Magento security best practices
6. **Regular Audits**: Perform security audits periodically

## Known Security Considerations

### Callback Endpoint
- The callback endpoint (`/lunu/payment/callback`) must be publicly accessible
- CSRF protection is disabled for this endpoint (by design for webhook processing)
- Security is ensured through:
  - Payment ID verification
  - Amount verification
  - Status validation
  - API re-verification of payment status

### Logging
- Sensitive data (emails, full API responses) may be logged when logging is enabled
- Disable logging in production or ensure log files are secured
- Log file location: `var/log/lunu.log`

### API Communication
- All API communications use HTTPS with SSL verification
- Credentials are transmitted using HTTP Basic Authentication over SSL
- API endpoints are region-specific and configurable

## Security Checklist for Production

Before going live, ensure:

- [ ] Running latest plugin version (2.0.1+)
- [ ] Production API credentials configured (not sandbox)
- [ ] HTTPS enabled on entire site
- [ ] Callback URL is publicly accessible
- [ ] Logging disabled or log files secured
- [ ] Admin panel access restricted
- [ ] Regular backups configured
- [ ] Security patches applied to Magento
- [ ] PHP and server security best practices followed

## Compliance

This plugin is designed to comply with:
- PCI DSS (Payment Card Industry Data Security Standard) - N/A for crypto payments
- GDPR (General Data Protection Regulation) - Minimal personal data processing
- Standard e-commerce security practices

**Note**: Merchants are responsible for their own compliance requirements.

## Contact

For security concerns: security@lunu.io  
For general support: support@lunu.io  
Website: https://lunu.io

