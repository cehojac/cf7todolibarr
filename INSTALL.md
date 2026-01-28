# 📦 Contact Form 7 to Dolibarr - Installation Guide

## Overview
This plugin automatically sends Contact Form 7 form submissions to your Dolibarr CRM/ERP via REST API.

---

## 🔧 Requirements

- **WordPress**: 5.0 or higher
- **PHP**: 8.0 or higher
- **Contact Form 7**: Latest version (required)
- **Dolibarr**: 10.0+ with REST API enabled
- **Composer**: For dependency management

---

## 📥 Installation Steps

### 1. Install Dependencies
```bash
cd cf7todolibarr
composer install
```

### 2. Activate the Plugin
1. Upload the `cf7todolibarr` folder to `/wp-content/plugins/`
2. Go to WordPress Admin → Plugins
3. Activate **Contact Form 7 to Dolibarr**

### 3. Configure Dolibarr API

#### Enable REST API in Dolibarr
1. Login to Dolibarr as administrator
2. Go to **Home → Setup → Modules/Applications**
3. Search for **"API/Web services"** and enable it
4. Go to **Home → Setup → Users & Groups**
5. Edit your user and generate an **API Key** (DOLAPIKEY)
6. Copy the API key for later use

---

## ⚙️ Plugin Configuration

### 1. Access Settings
Go to **WordPress Admin → CF7 to Dolibarr**

### 2. Configure Connection
Fill in the following fields:

- **Dolibarr URL**: Your Dolibarr instance URL (e.g., `https://your-dolibarr.com`)
- **API Key (DOLAPIKEY)**: The API key generated in Dolibarr
- **Entity Type**: Choose where to send data:
  - **Third Party**: Creates customers/suppliers
  - **Contact**: Creates contact records
  - **Lead**: Creates leads/opportunities

### 3. Field Mapping (Optional)
Map Contact Form 7 field names to Dolibarr fields using JSON format:

```json
{
  "your-name": "name",
  "your-email": "email",
  "your-phone": "phone",
  "your-company": "company",
  "your-message": "message"
}
```

Leave empty for automatic mapping.

### 4. Test Connection
Click **Test Dolibarr Connection** to verify your settings.

---

## 🎯 Usage

Once configured, the plugin works automatically:

1. User submits a Contact Form 7 form
2. CF7 sends the email as usual
3. Plugin intercepts the submission (hook: `wpcf7_mail_sent`)
4. Data is sent to Dolibarr via REST API
5. Success/errors are logged in WordPress error log

---

## 📋 Default Field Mappings

### For Third Party (Customer/Supplier)
| CF7 Field | Dolibarr Field |
|-----------|----------------|
| `name` or `your-name` | `name` |
| `email` or `your-email` | `email` |
| `phone` or `your-phone` | `phone` |
| `company` | `name` (overrides name) |
| `address` | `address` |
| `zip` | `zip` |
| `town` or `city` | `town` |
| `country` | `country_code` |
| `message` or `your-message` | Added to `note_private` |

### For Contact
| CF7 Field | Dolibarr Field |
|-----------|----------------|
| `name` or `your-name` | Split into `firstname` + `lastname` |
| `email` or `your-email` | `email` |
| `phone` or `your-phone` | `phone_pro` |
| `message` or `your-message` | Added to `note_private` |

### For Lead/Opportunity
All fields are combined into the lead description with proper formatting.

---

## 🐛 Troubleshooting

### Check WordPress Error Log
Enable WordPress debugging in `wp-config.php`:
```php
define('WP_DEBUG', true);
define('WP_DEBUG_LOG', true);
```

Check `/wp-content/debug.log` for errors like:
- `CF7 to Dolibarr Error: ...`
- `CF7 to Dolibarr Success: ...`

### Common Issues

**❌ "Dolibarr URL and API Key must be configured"**
- Solution: Fill in settings in WordPress Admin → CF7 to Dolibarr

**❌ "Connection failed: HTTP 401"**
- Solution: Check your API Key is correct and user has API permissions

**❌ "Connection failed: HTTP 403"**
- Solution: Ensure API module is enabled in Dolibarr

**❌ "Connection failed: HTTP 404"**
- Solution: Verify Dolibarr URL is correct (no trailing slash)

**❌ No data appears in Dolibarr**
- Solution: Check error log, verify field mapping, test connection

---

## 🔒 Security Notes

- API keys are stored in WordPress options (encrypted by WordPress)
- All data is sanitized before sending to Dolibarr
- HTTPS is recommended for both WordPress and Dolibarr
- Use WordPress capability checks (`manage_options`) for settings

---

## 📞 Support

For issues or questions:
- Check error logs first
- Test connection in plugin settings
- Verify Dolibarr API is accessible
- Contact: antonella.framework@carlos-herrera.com

---

## 🎉 Credits

Built with **Antonella Framework** for WordPress
- Framework: https://antonellaframework.com
- Author: Carlos Herrera
