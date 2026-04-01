<?php
/**
 * Email Helper Class
 * Handles sending emails using PHPMailer
 */

class EmailHelper {
    
    /**
     * Send email using mail() function with proper headers
     * This is a fallback for basic email sending
     */
    public static function sendSimpleEmail($to, $subject, $htmlBody) {
        $headers = "MIME-Version: 1.0\r\n";
        $headers .= "Content-type: text/html; charset=UTF-8\r\n";
        $headers .= "From: " . EMAIL_FROM_NAME . " <" . EMAIL_FROM_EMAIL . ">\r\n";
        $headers .= "Reply-To: " . EMAIL_FROM_EMAIL . "\r\n";
        $headers .= "Return-Path: " . EMAIL_FROM_EMAIL . "\r\n";
        $headers .= "X-Mailer: PHP/" . phpversion() . "\r\n";
        
        return mail($to, $subject, $htmlBody, $headers);
    }
    
    /**
     * Send password reset email
     */
    public static function sendPasswordResetEmail($userEmail, $userName, $resetLink) {
        $subject = "Password Reset Request - Study Group Platform";
        
        $htmlBody = "
        <html>
        <head>
            <style>
                body { font-family: Arial, sans-serif; background: #f5f5f5; }
                .container { max-width: 600px; margin: 0 auto; padding: 20px; }
                .box { background: white; padding: 30px; border-radius: 10px; box-shadow: 0 2px 10px rgba(0,0,0,0.1); }
                .header { text-align: center; margin-bottom: 30px; }
                .header h1 { color: #667eea; margin: 0; font-size: 28px; }
                .content { color: #333; line-height: 1.8; font-size: 14px; }
                .button { 
                    display: inline-block; 
                    padding: 14px 35px; 
                    background: linear-gradient(135deg, #667eea, #764ba2); 
                    color: white; 
                    text-decoration: none; 
                    border-radius: 8px; 
                    margin: 25px 0;
                    font-weight: bold;
                }
                .button:hover { opacity: 0.9; }
                .button-link { word-break: break-all; }
                .footer { 
                    text-align: center; 
                    margin-top: 40px; 
                    padding-top: 20px; 
                    border-top: 1px solid #eee; 
                    color: #999; 
                    font-size: 12px;
                }
                .warning { 
                    background: #fff3cd;
                    border: 1px solid #ffc107;
                    color: #856404;
                    padding: 15px;
                    border-radius: 5px;
                    margin-top: 20px; 
                    font-size: 12px;
                    line-height: 1.6;
                }
                .warning strong { display: block; margin-bottom: 8px; }
            </style>
        </head>
        <body>
            <div class='container'>
                <div class='box'>
                    <div class='header'>
                        <h1>🔐 Password Reset</h1>
                    </div>
                    <div class='content'>
                        <p>Hi " . htmlspecialchars($userName) . ",</p>
                        <p>We received a request to reset your password for your Study Group Platform account. Click the button below to create a new password:</p>
                        <center>
                            <a href='" . htmlspecialchars($resetLink) . "' class='button'>Reset Password</a>
                        </center>
                        <p><strong>Or copy and paste this link in your browser:</strong></p>
                        <p class='button-link'><code>" . htmlspecialchars($resetLink) . "</code></p>
                        <div class='warning'>
                            <strong>⚠️ Security Information:</strong>
                            • This link will expire in 1 hour<br>
                            • If you didn't request this, please ignore this email<br>
                            • Never share your password reset link with anyone<br>
                            • We will never ask for your password via email
                        </div>
                        <p style='margin-top: 25px; color: #999; font-size: 12px;'>This is an automated message, please do not reply to this email.</p>
                    </div>
                    <div class='footer'>
                        <p>© 2024 Study Group Platform. All rights reserved.</p>
                        <p>Questions? Contact us at support@studygroup.com</p>
                    </div>
                </div>
            </div>
        </body>
        </html>
        ";
        
        return self::sendSimpleEmail($userEmail, $subject, $htmlBody);
    }
    
    /**
     * Send welcome email for new users
     */
    public static function sendWelcomeEmail($userEmail, $userName) {
        $subject = "Welcome to Study Group Platform!";
        
        $htmlBody = "
        <html>
        <head>
            <style>
                body { font-family: Arial, sans-serif; background: #f5f5f5; }
                .container { max-width: 600px; margin: 0 auto; padding: 20px; }
                .box { background: white; padding: 30px; border-radius: 10px; box-shadow: 0 2px 10px rgba(0,0,0,0.1); }
                .header { text-align: center; margin-bottom: 30px; }
                .header h1 { color: #667eea; margin: 0; }
                .content { color: #333; line-height: 1.8; }
                .features { margin: 20px 0; }
                .feature { padding: 10px; margin: 10px 0; border-left: 4px solid #667eea; padding-left: 15px; }
                .footer { text-align: center; margin-top: 30px; padding-top: 20px; border-top: 1px solid #eee; color: #999; font-size: 12px; }
            </style>
        </head>
        <body>
            <div class='container'>
                <div class='box'>
                    <div class='header'>
                        <h1>👋 Welcome to Study Group Platform!</h1>
                    </div>
                    <div class='content'>
                        <p>Hi " . htmlspecialchars($userName) . ",</p>
                        <p>Thank you for joining our Study Group Platform! We're excited to have you on board.</p>
                        <div class='features'>
                            <div class='feature'>📚 <strong>Create Study Groups:</strong> Form groups with classmates and organize study sessions</div>
                            <div class='feature'>💬 <strong>Chat & Communication:</strong> Connect with your group members in real-time</div>
                            <div class='feature'>📅 <strong>Schedule Meetings:</strong> Plan virtual meetings and study sessions</div>
                            <div class='feature'>📝 <strong>Share Resources:</strong> Upload and share study materials with your groups</div>
                        </div>
                        <p>Get started by logging in to your account and creating your first study group!</p>
                        <p style='margin-top: 25px;'>Happy studying!</p>
                    </div>
                    <div class='footer'>
                        <p>© 2024 Study Group Platform. All rights reserved.</p>
                    </div>
                </div>
            </div>
        </body>
        </html>
        ";
        
        return self::sendSimpleEmail($userEmail, $subject, $htmlBody);
    }
}
?>
