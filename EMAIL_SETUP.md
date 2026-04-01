# Email Configuration Guide

## Issue: Emails Not Being Sent on XAMPP

The basic PHP `mail()` function requires SMTP server configuration, which is often not set up on local XAMPP installations. Here are solutions:

---

## ✅ Solution 1: Use Gmail with App Password (RECOMMENDED)

### Step 1: Enable 2-Factor Authentication on Gmail
1. Go to https://myaccount.google.com/
2. Click "Security" in the left menu
3. Enable "2-Step Verification"

### Step 2: Generate App Password
1. Go back to Google Account
2. Go to "Security"
3. Find "App passwords" (appears only after 2FA is enabled)
4. Select "Mail" and "Windows Computer" (or your device)
5. Copy the 16-character password

### Step 3: Update Email Config
Edit `config/email_config.php`:
```php
define('EMAIL_HOST', 'smtp.gmail.com');
define('EMAIL_PORT', 587);
define('EMAIL_USERNAME', 'your-email@gmail.com');
define('EMAIL_PASSWORD', 'your-16-char-app-password');  // Use the generated app password
define('EMAIL_FROM_NAME', 'Study Group Platform');
define('EMAIL_FROM_EMAIL', 'your-email@gmail.com');
```

### Step 4: Configure php.ini for XAMPP
Edit `C:\xampp\php\php.ini`:

Find and update the `[mail function]` section:
```ini
[mail function]
SMTP = smtp.gmail.com
smtp_port = 587
sendmail_program = "C:\xampp\sendmail\sendmail.exe -t -i"
sendmail_path = "C:\xampp\sendmail\sendmail.exe -t -i"
```

Edit `C:\xampp\sendmail\sendmail.ini`:
```ini
smtp_server=smtp.gmail.com
smtp_port=587
error_logfile="C:\xampp\sendmail\error.log"
debug_logfile="C:\xampp\sendmail\debug.log"
auth_username=your-email@gmail.com
auth_password=your-16-char-app-password
force_sender=your-email@gmail.com
```

### Step 5: Restart Apache
1. Open XAMPP Control Panel
2. Click "Stop" for Apache
3. Click "Start" for Apache

---

## ✅ Solution 2: Use Mailtrap (For Testing)

### Step 1: Create Free Mailtrap Account
1. Go to https://mailtrap.io/
2. Sign up for free account
3. Create a new inbox

### Step 2: Get SMTP Credentials
1. Click on your inbox
2. Go to "SMTP Settings"
3. Copy credentials

### Step 3: Update Email Config
Edit `config/email_config.php`:
```php
define('EMAIL_HOST', 'smtp.mailtrap.io');
define('EMAIL_PORT', 465);
define('EMAIL_USERNAME', 'your-mailtrap-username');
define('EMAIL_PASSWORD', 'your-mailtrap-password');
define('EMAIL_FROM_NAME', 'Study Group Platform');
define('EMAIL_FROM_EMAIL', 'from@example.com');
```

---

## ✅ Solution 3: Use Outlook/Microsoft Email

### Step 1: Update Email Config
Edit `config/email_config.php`:
```php
define('EMAIL_HOST', 'smtp-mail.outlook.com');
define('EMAIL_PORT', 587);
define('EMAIL_USERNAME', 'your-outlook-email@outlook.com');
define('EMAIL_PASSWORD', 'your-outlook-password');
define('EMAIL_FROM_NAME', 'Study Group Platform');
define('EMAIL_FROM_EMAIL', 'your-outlook-email@outlook.com');
```

---

## ✅ Solution 4: Use SendGrid (Production)

### Step 1: Create SendGrid Account
1. Go to https://sendgrid.com/
2. Create free account
3. Verify sender email
4. Generate API key

### Step 2: Update Email Config
Edit `config/email_config.php`:
```php
define('EMAIL_HOST', 'smtp.sendgrid.net');
define('EMAIL_PORT', 587);
define('EMAIL_USERNAME', 'apikey');
define('EMAIL_PASSWORD', 'your-sendgrid-api-key');
define('EMAIL_FROM_NAME', 'Study Group Platform');
define('EMAIL_FROM_EMAIL', 'verified-email@yourdomain.com');
```

---

## 🔍 Testing Your Email Configuration

After updating the configuration:

1. Go to your application
2. Click "Forgot Password"
3. Enter your test email
4. Check if email arrives

**If using Mailtrap:** Check your Mailtrap inbox
**If using Gmail:** Check your Gmail inbox (and spam folder)

---

## ❌ Common Issues & Solutions

### Issue 1: "SMTP connection refused"
- Check if port is correct (587 for TLS, 465 for SSL)
- Verify your internet connection
- Try using a different SMTP service

### Issue 2: "Authentication failed"
- Double-check username and password
- For Gmail, ensure you're using App Password (not regular password)
- Check if 2FA is enabled on Gmail

### Issue 3: "Port blocked by ISP"
- Some ISPs block port 587/465
- Contact your ISP or use port 2525 (check if your SMTP provider supports it)

### Issue 4: "Certificate validation error"
- This is usually with certain SMTP servers
- Try using port 465 instead of 587
- Or contact your SMTP provider for guidance

---

## ✅ File Structure

```
config/
  ├── email_config.php          (← Update this with your SMTP settings)
  ├── db_config.php
includes/
  └── EmailHelper.php           (← Email sending logic)
forgot_password.php             (← Uses EmailHelper)
reset_password.php
```

---

## 📝 Current Implementation

The system uses the `EmailHelper` class which:
1. Takes email, name, and reset link
2. Creates HTML email template
3. Sends via PHP mail() function with proper headers

Once you configure SMTP, it will automatically work!

---

## 🚀 Production Deployment

When deploying to production:
1. Never commit `email_config.php` with real credentials
2. Use environment variables instead
3. Consider using a managed email service (SendGrid, AWS SES, etc.)
4. Use HTTPS for password reset links
5. Implement rate limiting on forgot password endpoint

---

Need help? Email configuration issues are usually solved by:
1. Verifying SMTP credentials are correct
2. Checking firewall/port settings
3. Using a different SMTP service
4. Contacting your hosting provider
