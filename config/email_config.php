<?php
/**
 * Email Configuration
 * Configure your email settings here
 */

// Email Configuration - Gmail with Less Secure Apps
// This allows you to use your regular Gmail password WITHOUT needing 2FA or App Password
// Make sure to enable "Less Secure Apps" in your Gmail settings first!

define('EMAIL_HOST', 'smtp.gmail.com');
define('EMAIL_PORT', 587);
define('EMAIL_USERNAME', 'support@studygroup.com');        // Gmail account for SENDING (dummy/placeholder)
define('EMAIL_PASSWORD', 'your-gmail-password-here');      // Password of the Gmail account above
define('EMAIL_FROM_NAME', 'Study Group Platform');
define('EMAIL_FROM_EMAIL', 'support@studygroup.com');      // Generic support email (no personal email!)

// ============================================
// HOW IT WORKS - IMPORTANT!
// ============================================
// When user enters their email in forgot password form:
// 1. App sends reset link TO their email
// 2. Email appears to come FROM: support@studygroup.com
// 3. User receives it on their personal email
// 4. They can reset their password!
//
// SETUP:
// Step 1: Create a Gmail account (or use existing one)
// Step 2: Enable "Less Secure Apps" on that Gmail: https://myaccount.google.com/security
// Step 3: Replace 'support@studygroup.com' with that Gmail email
// Step 4: Replace 'your-gmail-password-here' with that Gmail password
// Step 5: Restart Apache
// Step 6: In your app, enter YOUR personal email (musa1122kk@gmail.com) in forgot password
// Step 7: You'll receive reset link on your personal email!
// ============================================

?>
