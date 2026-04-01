<?php
/**
 * Email Configuration Test Page
 * Use this to diagnose email sending issues
 */

require_once 'config/email_config.php';
require_once 'includes/EmailHelper.php';

$test_result = '';
$test_message = '';
$test_type = '';

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    $test_email = trim($_POST['test_email'] ?? '');
    
    if (empty($test_email)) {
        $test_message = 'Please enter an email address';
        $test_type = 'error';
    } else {
        // Test email sending
        $subject = "Test Email - Study Group Platform";
        $htmlBody = "
        <html>
        <head>
            <style>
                body { font-family: Arial; background: #f5f5f5; }
                .container { max-width: 600px; margin: 0 auto; padding: 20px; }
                .box { background: white; padding: 30px; border-radius: 10px; }
            </style>
        </head>
        <body>
            <div class='container'>
                <div class='box'>
                    <h1>✅ Test Email Successful!</h1>
                    <p>If you received this email, your email configuration is working correctly.</p>
                    <p><strong>Configuration Details:</strong></p>
                    <ul>
                        <li>SMTP Host: " . EMAIL_HOST . "</li>
                        <li>SMTP Port: " . EMAIL_PORT . "</li>
                        <li>From Email: " . EMAIL_FROM_EMAIL . "</li>
                        <li>From Name: " . EMAIL_FROM_NAME . "</li>
                    </ul>
                    <p style='margin-top: 30px; color: #999; font-size: 12px;'>You can now use the Forgot Password feature!</p>
                </div>
            </div>
        </body>
        </html>
        ";
        
        $result = EmailHelper::sendSimpleEmail($test_email, $subject, $htmlBody);
        
        if ($result) {
            $test_message = '✅ Email sent successfully! Check your inbox for the test email.';
            $test_type = 'success';
        } else {
            $test_message = '❌ Email failed to send. Check the configuration below.';
            $test_type = 'error';
        }
    }
}
?>
<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Email Configuration Test</title>
    <link rel="stylesheet" href="assets/css/style.css?v=2.0">
    <link rel="stylesheet" href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/6.4.0/css/all.min.css">
    <style>
        body {
            background: linear-gradient(135deg, #e8eaf6 0%, #f3e5f5 50%, #ede7f6 100%);
            min-height: 100vh;
            padding: 40px 20px;
        }
        .container {
            max-width: 800px;
            margin: 0 auto;
        }
        .test-card {
            background: white;
            border-radius: 20px;
            padding: 40px;
            box-shadow: 0 20px 60px rgba(0,0,0,0.15);
            margin-bottom: 20px;
        }
        .test-card h1 {
            color: #667eea;
            margin-bottom: 30px;
            text-align: center;
        }
        .test-form {
            display: flex;
            gap: 10px;
            margin-bottom: 30px;
        }
        .test-form input {
            flex: 1;
            padding: 12px 15px;
            border: 2px solid #e2e8f0;
            border-radius: 10px;
            font-size: 14px;
        }
        .test-form button {
            padding: 12px 30px;
            background: linear-gradient(135deg, #c4b5fd, #d8b4fe);
            color: white;
            border: none;
            border-radius: 10px;
            font-weight: 700;
            cursor: pointer;
            transition: all 0.3s;
        }
        .test-form button:hover {
            transform: translateY(-2px);
            box-shadow: 0 10px 25px rgba(102, 126, 234, 0.3);
        }
        .message {
            padding: 15px 20px;
            border-radius: 10px;
            margin-bottom: 30px;
            display: flex;
            align-items: center;
            gap: 12px;
        }
        .message-success {
            background: rgba(34, 197, 94, 0.1);
            border: 2px solid #22c55e;
            color: #15803d;
        }
        .message-error {
            background: rgba(220, 38, 38, 0.1);
            border: 2px solid #dc2626;
            color: #991b1b;
        }
        .config-section {
            background: #f8f9fa;
            padding: 20px;
            border-radius: 10px;
            margin-bottom: 20px;
            border-left: 4px solid #667eea;
        }
        .config-section h3 {
            color: #667eea;
            margin-bottom: 15px;
            display: flex;
            align-items: center;
            gap: 10px;
        }
        .config-item {
            background: white;
            padding: 12px 15px;
            margin-bottom: 10px;
            border-radius: 8px;
            font-family: monospace;
            font-size: 13px;
            word-break: break-all;
        }
        .config-label {
            color: #667eea;
            font-weight: 700;
        }
        .troubleshoot {
            background: #fffbea;
            border: 2px solid #fcd34d;
            padding: 20px;
            border-radius: 10px;
            margin-top: 20px;
        }
        .troubleshoot h3 {
            color: #b45309;
            margin-bottom: 15px;
        }
        .troubleshoot ol {
            margin-left: 20px;
            color: #78350f;
        }
        .troubleshoot li {
            margin-bottom: 10px;
            line-height: 1.6;
        }
        .back-link {
            text-align: center;
            margin-top: 30px;
        }
        .back-link a {
            color: white;
            text-decoration: none;
            font-weight: 700;
            transition: all 0.3s;
        }
        .back-link a:hover {
            opacity: 0.8;
        }
    </style>
</head>
<body>
    <div class="container">
        <div class="test-card">
            <h1>📧 Email Configuration Test</h1>
            
            <form method="POST" action="">
                <div class="test-form">
                    <input 
                        type="email" 
                        name="test_email" 
                        placeholder="Enter your email to test..."
                        required
                    >
                    <button type="submit">
                        <i class="fas fa-paper-plane"></i> Send Test Email
                    </button>
                </div>
            </form>

            <?php if ($test_message): ?>
                <div class="message message-<?php echo $test_type; ?>">
                    <i class="fas fa-<?php echo $test_type === 'success' ? 'check-circle' : 'exclamation-circle'; ?>"></i>
                    <span><?php echo htmlspecialchars($test_message); ?></span>
                </div>
            <?php endif; ?>

            <div class="config-section">
                <h3><i class="fas fa-cogs"></i> Current Email Configuration</h3>
                <div class="config-item">
                    <span class="config-label">SMTP Host:</span> <?php echo EMAIL_HOST; ?>
                </div>
                <div class="config-item">
                    <span class="config-label">SMTP Port:</span> <?php echo EMAIL_PORT; ?>
                </div>
                <div class="config-item">
                    <span class="config-label">From Email:</span> <?php echo EMAIL_FROM_EMAIL; ?>
                </div>
                <div class="config-item">
                    <span class="config-label">From Name:</span> <?php echo EMAIL_FROM_NAME; ?>
                </div>
            </div>

            <div class="troubleshoot">
                <h3><i class="fas fa-wrench"></i> If Email is NOT Working - Troubleshooting Steps:</h3>
                <ol>
                    <li><strong>Enable "Less Secure Apps":</strong>
                        <br>Go to <a href="https://myaccount.google.com/security" target="_blank" style="color: #b45309; text-decoration: underline;">https://myaccount.google.com/security</a>
                        <br>Find "Less secure app access" and turn it ON
                    </li>
                    <li><strong>Check Email Credentials:</strong>
                        <br>Make sure EMAIL_USERNAME and EMAIL_PASSWORD are correct in <code>config/email_config.php</code>
                    </li>
                    <li><strong>Restart Apache:</strong>
                        <br>Open XAMPP Control Panel → Stop Apache → Start Apache
                    </li>
                    <li><strong>Check Gmail Account:</strong>
                        <br>Make sure the Gmail account you're using is valid and not blocked
                    </li>
                    <li><strong>Alternative - Use Mailtrap:</strong>
                        <br>Sign up at <a href="https://mailtrap.io/" target="_blank" style="color: #b45309; text-decoration: underline;">https://mailtrap.io/</a> for a free testing account
                        <br>Update config with Mailtrap SMTP credentials
                    </li>
                </ol>
            </div>
        </div>

        <div class="back-link">
            <a href="login.php">← Back to Login</a>
        </div>
    </div>
</body>
</html>
