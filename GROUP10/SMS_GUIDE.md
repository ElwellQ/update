# SMS Alert Configuration Guide

## Common Reasons SMS Won't Send

### 1. **Phone Number Not Configured** ❌ MOST COMMON
- **For Users:** Must enter their phone number in Settings → Phone & Password
- **For Admin:** Must enter default phone in Settings → SMS Alerts
- **Solution:** Go to [SMS Status Page](sms_status.php) and follow the checklist

### 2. **API Key Not Entered**
- Admin must obtain API key from iProGtech SMS provider
- Enter in Settings → SMS Alerts → API Token field
- Without this, SMS service cannot authenticate requests

### 3. **SMS is Disabled**
- Admin must check "Enable SMS notifications" checkbox
- Even if everything else is configured, alerts won't send if disabled

### 4. **User Phone is Empty**
- System tries user phone first, then falls back to admin phone
- If user has a specific phone set, that takes priority
- Users must update their own phone in account settings

### 5. **Wrong Phone Format**
- The system auto-formats Philippines numbers (+63 prefix)
- Valid formats:
  - ✓ `9171234567` (10 digits)
  - ✓ `+639171234567` (with country code)
  - ✓ `+63 917 123 4567` (with spaces - will be cleaned)

### 6. **API Not Reachable**
- Check internet connection to https://sms.iprogtech.com
- Check firewall/proxy settings
- iProGtech SMS service might be down

## How SMS Alert Flow Works

```
Loud Noise Detected (10+ seconds)
        ↓
Dashboard JavaScript triggers
        ↓
Calls: send_sms_alert_new.php
        ↓
Gets user phone from settings
        ↓
Validates phone number
        ↓
Sends to iProGtech API
        ↓
iProGtech sends actual SMS
        ↓
User receives SMS ✓
```

## Quick Test

1. Visit: `localhost/GROUP10/sms_status.php`
2. Check the configuration checklist
3. Follow the "How to Fix" section for any ✗ items
4. Admin can visit `test_sms.php` for detailed diagnostics

## Configuration Checklist

- [ ] Admin has entered API Token in Settings
- [ ] Admin has entered phone number in Settings
- [ ] Admin has enabled SMS (checkbox checked)
- [ ] User has entered their phone number in Settings
- [ ] Internet connection is working
- [ ] Noise threshold is set to detect loud sounds (default: 75dB)

## Debugging

Check the file `sms_alerts.log` in the root directory for:
- Sent SMS attempts
- HTTP response codes
- API errors

Example log entry:
```
2024-12-11 10:30:45 - Noise: 92dB - Sending to: +639171234567 - Msg: Loud noise detected
2024-12-11 10:30:47 - HTTP Code: 200 - Error: - Response: {"status":"success"}
```

## Files Involved

- `send_sms_alert_new.php` - Main SMS sender
- `sms_config.php` - SMS configuration initialization
- `alert_settings.php` - Admin/User settings page
- `functions.php` - getSMSSettings() function
- `sms_status.php` - Status checking page
- `test_sms.php` - Diagnostic tool (admin only)
