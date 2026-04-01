<?php
session_start();
require_once 'config/db_config.php';

// Redirect if already logged in
if (isset($_SESSION['user_id'])) {
    header('Location: index.php');
    exit();
}

$message = '';
$message_type = '';
$token_valid = false;
$token = isset($_GET['token']) ? trim($_GET['token']) : '';

// Verify token
if ($token) {
    $token_hash = hash('sha256', $token);
    $stmt = $conn->prepare("SELECT id, email, name FROM users WHERE reset_token = ? AND reset_token_expires > NOW() LIMIT 1");
    $stmt->bind_param("s", $token_hash);
    $stmt->execute();
    $result = $stmt->get_result();
    
    if ($result->num_rows === 1) {
        $token_valid = true;
        $user = $result->fetch_assoc();
    } else {
        $message = 'Invalid or expired password reset link';
        $message_type = 'error';
    }
    $stmt->close();
}

if ($_SERVER['REQUEST_METHOD'] === 'POST' && $token_valid) {
    $password = $_POST['password'] ?? '';
    $password_confirm = $_POST['password_confirm'] ?? '';
    
    if (empty($password) || empty($password_confirm)) {
        $message = 'Please fill in all fields';
        $message_type = 'error';
    } elseif (strlen($password) < 8) {
        $message = 'Password must be at least 8 characters long';
        $message_type = 'error';
    } elseif ($password !== $password_confirm) {
        $message = 'Passwords do not match';
        $message_type = 'error';
    } else {
        // Hash the new password
        $hashed_password = password_hash($password, PASSWORD_BCRYPT);
        
        // Update password and clear reset token
        $update_stmt = $conn->prepare("UPDATE users SET password = ?, reset_token = NULL, reset_token_expires = NULL WHERE id = ?");
        $update_stmt->bind_param("si", $hashed_password, $user['id']);
        
        if ($update_stmt->execute()) {
            $message = 'Password reset successful! You can now login with your new password.';
            $message_type = 'success';
            $token_valid = false;
        } else {
            $message = 'An error occurred. Please try again.';
            $message_type = 'error';
        }
        $update_stmt->close();
    }
}
?>
<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Reset Password - Study Group Platform</title>
    <link rel="stylesheet" href="assets/css/style.css?v=2.0">
    <link rel="stylesheet" href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/6.4.0/css/all.min.css">
    <style>
        * {
            margin: 0;
            padding: 0;
            box-sizing: border-box;
        }

        html, body {
            width: 100%;
            height: 100%;
        }

        body {
            font-family: -apple-system, BlinkMacSystemFont, 'Segoe UI', 'Roboto', 'Oxygen', 'Ubuntu', 'Cantarell', sans-serif;
            background: linear-gradient(135deg, #e8eaf6 0%, #f3e5f5 50%, #ede7f6 100%);
            min-height: 100vh;
            display: flex;
            align-items: center;
            justify-content: center;
            padding: 40px 20px;
            position: relative;
            overflow: hidden;
        }

        .blob {
            position: fixed;
            opacity: 0.15;
            mix-blend-mode: multiply;
            filter: blur(60px);
            animation: blobAnimation 7s infinite;
            z-index: 0;
        }

        .blob1 {
            width: 300px;
            height: 300px;
            background: #ffffff;
            top: -50px;
            left: -50px;
            animation-delay: 0s;
            border-radius: 40% 60% 70% 30% / 40% 50% 60% 50%;
        }

        .blob2 {
            width: 250px;
            height: 250px;
            background: #ffffff;
            bottom: -80px;
            right: -80px;
            animation-delay: 2s;
            border-radius: 70% 30% 66% 34% / 33% 66% 34% 67%;
        }

        @keyframes blobAnimation {
            0%, 100% { transform: translate(0, 0) scale(1); }
            50% { transform: translate(30px, -30px) scale(1.1); }
        }

        .navbar {
            display: none !important;
        }

        .container-wrapper {
            position: relative;
            z-index: 10;
            width: 100%;
            max-width: 380px;
            display: flex;
            align-items: center;
            justify-content: center;
        }

        .wrapper {
            width: 100%;
            position: relative;
            z-index: 1;
        }

        .form-container {
            background: rgba(255, 255, 255, 0.98);
            backdrop-filter: blur(10px);
            -webkit-backdrop-filter: blur(10px);
            border-radius: 40px;
            padding: 32px 28px;
            box-shadow: 0 20px 60px rgba(0, 0, 0, 0.15),
                        0 0 1px rgba(255, 255, 255, 0.5) inset;
            animation: slideInUp 0.6s cubic-bezier(0.34, 1.56, 0.64, 1);
            border: 1px solid rgba(255, 255, 255, 0.6);
            position: relative;
            overflow: hidden;
        }

        .form-container::before {
            content: '';
            position: absolute;
            top: 0;
            left: 0;
            right: 0;
            height: 4px;
            background: linear-gradient(90deg, #c4b5fd, #d8b4fe);
            border-radius: 40px 40px 0 0;
        }

        @keyframes slideInUp {
            from {
                opacity: 0;
                transform: translateY(30px);
            }
            to {
                opacity: 1;
                transform: translateY(0);
            }
        }

        .form-header {
            text-align: center;
            margin-bottom: 24px;
            position: relative;
            z-index: 1;
        }

        .form-header-icon {
            width: 56px;
            height: 56px;
            background: linear-gradient(135deg, #c4b5fd 0%, #d8b4fe 100%);
            border-radius: 14px;
            display: flex;
            align-items: center;
            justify-content: center;
            font-size: 26px;
            color: white;
            margin: 0 auto 12px;
            animation: float 3s ease-in-out infinite;
            box-shadow: 0 12px 30px rgba(102, 126, 234, 0.25);
            border: 1px solid rgba(255, 255, 255, 0.2);
        }

        @keyframes float {
            0%, 100% { transform: translateY(0px); }
            50% { transform: translateY(-8px); }
        }

        .form-header h1 {
            font-size: 26px;
            color: #1a202c;
            margin-bottom: 6px;
            font-weight: 700;
            letter-spacing: -0.5px;
        }

        .form-header p {
            color: #718096;
            font-size: 12px;
            font-weight: 500;
            line-height: 1.3;
        }

        .message {
            padding: 12px 14px;
            border-radius: 12px;
            margin-bottom: 20px;
            display: flex;
            align-items: flex-start;
            gap: 12px;
            animation: slideDown 0.5s ease;
            position: relative;
            z-index: 1;
            overflow: hidden;
            font-size: 13px;
        }

        .message::before {
            content: '';
            position: absolute;
            left: 0;
            top: 0;
            bottom: 0;
            width: 3px;
        }

        @keyframes slideDown {
            from {
                opacity: 0;
                transform: translateY(-15px);
            }
            to {
                opacity: 1;
                transform: translateY(0);
            }
        }

        .message-success {
            background: rgba(34, 197, 94, 0.08);
            color: #15803d;
            border: 1px solid rgba(34, 197, 94, 0.2);
        }

        .message-success::before {
            background: #22c55e;
        }

        .message-error {
            background: rgba(220, 38, 38, 0.08);
            color: #991b1b;
            border: 1px solid rgba(220, 38, 38, 0.2);
        }

        .message-error::before {
            background: #dc2626;
        }

        .message i {
            font-size: 16px;
            flex-shrink: 0;
            margin-top: 2px;
        }

        .form-group {
            margin-bottom: 16px;
            position: relative;
            z-index: 1;
        }

        label {
            display: block;
            margin-bottom: 6px;
            color: #2d3748;
            font-weight: 600;
            font-size: 11px;
            text-transform: uppercase;
            letter-spacing: 0.7px;
            display: flex;
            align-items: center;
            gap: 5px;
        }

        label i {
            font-size: 13px;
            width: 16px;
            text-align: center;
            color: #667eea;
        }

        .form-control {
            width: 100%;
            padding: 12px 14px;
            border: 1.5px solid #e2e8f0;
            border-radius: 10px;
            font-size: 14px;
            transition: all 0.3s cubic-bezier(0.4, 0, 0.2, 1);
            background: linear-gradient(135deg, #f8f9fa 0%, #f0f3f7 100%);
            color: #2d3748;
            font-family: inherit;
            font-weight: 500;
            position: relative;
            z-index: 2;
        }

        .form-control:focus {
            outline: none;
            border-color: #667eea;
            background: #ffffff;
            box-shadow: 0 0 0 3px rgba(102, 126, 234, 0.08),
                        inset 0 0 0 1px rgba(102, 126, 234, 0.1);
        }

        .form-control::placeholder {
            color: #cbd5e0;
            font-weight: 400;
        }

        .password-toggle {
            position: relative;
        }

        .password-toggle-btn {
            position: absolute;
            right: 12px;
            top: 50%;
            transform: translateY(-50%);
            background: none;
            border: none;
            cursor: pointer;
            font-size: 16px;
            color: #cbd5e0;
            transition: all 0.2s ease;
            width: 36px;
            height: 36px;
            display: flex;
            align-items: center;
            justify-content: center;
            z-index: 3;
            border-radius: 6px;
        }

        .password-toggle-btn:hover {
            color: #667eea;
            background: rgba(102, 126, 234, 0.08);
        }

        .btn-submit {
            width: 100%;
            padding: 13px;
            background: linear-gradient(135deg, #c4b5fd 0%, #d8b4fe 100%);
            color: white;
            border: none;
            border-radius: 10px;
            font-size: 15px;
            font-weight: 700;
            cursor: pointer;
            transition: all 0.3s cubic-bezier(0.4, 0, 0.2, 1);
            text-transform: uppercase;
            letter-spacing: 1px;
            position: relative;
            overflow: hidden;
            box-shadow: 0 10px 25px rgba(102, 126, 234, 0.25);
            z-index: 1;
            display: flex;
            align-items: center;
            justify-content: center;
            gap: 8px;
            font-size: 14px;
            margin-top: 6px;
        }

        .btn-submit:hover {
            transform: translateY(-2px);
            box-shadow: 0 15px 35px rgba(102, 126, 234, 0.35);
        }

        .btn-submit:active {
            transform: translateY(0px);
        }

        .btn-submit:disabled {
            opacity: 0.8;
            cursor: not-allowed;
        }

        .form-footer {
            text-align: center;
            margin-top: 18px;
            padding-top: 16px;
            border-top: 1px solid #e2e8f0;
            position: relative;
            z-index: 1;
        }

        .form-footer p {
            color: #718096;
            font-size: 12px;
            font-weight: 500;
        }

        .form-footer a {
            color: #667eea;
            text-decoration: none;
            font-weight: 700;
            transition: all 0.2s ease;
        }

        .form-footer a:hover {
            color: #764ba2;
            text-decoration: underline;
        }

        .hidden {
            display: none;
        }

        @media (max-width: 480px) {
            .form-container {
                padding: 28px 24px;
                border-radius: 30px;
            }

            .form-header h1 {
                font-size: 22px;
            }

            .form-header p {
                font-size: 11px;
            }

            .form-header-icon {
                width: 50px;
                height: 50px;
                font-size: 24px;
                margin-bottom: 12px;
            }

            label {
                font-size: 10px;
            }

            .form-control {
                padding: 11px 13px;
                font-size: 13px;
            }

            .message {
                font-size: 12px;
                padding: 10px 12px;
            }
        }

        @media (max-width: 360px) {
            .form-container {
                padding: 24px 20px;
                border-radius: 25px;
            }

            .form-header h1 {
                font-size: 20px;
            }

            .form-header-icon {
                width: 48px;
                height: 48px;
                font-size: 22px;
            }

            .form-control {
                padding: 10px 12px;
                font-size: 13px;
            }
        }
    </style>
</head>
<body>
    <!-- Animated background blobs -->
    <div class="blob blob1"></div>
    <div class="blob blob2"></div>

    <!-- Reset Password Container -->
    <div class="container-wrapper">
        <div class="wrapper">
            <div class="form-container">
                <div class="form-header">
                    <div class="form-header-icon">
                        <i class="fas fa-lock"></i>
                    </div>
                    <h1>Create New Password</h1>
                    <p>Enter your new password below</p>
                </div>

                <?php if ($message): ?>
                    <div class="message message-<?php echo $message_type; ?>">
                        <i class="fas fa-<?php echo $message_type === 'success' ? 'check-circle' : 'exclamation-circle'; ?>"></i>
                        <span><?php echo htmlspecialchars($message); ?></span>
                    </div>
                <?php endif; ?>

                <?php if ($token_valid): ?>
                    <form method="POST" action="">
                        <div class="form-group">
                            <label for="password">
                                <i class="fas fa-lock"></i>New Password
                            </label>
                            <div class="password-toggle">
                                <input 
                                    type="password" 
                                    class="form-control" 
                                    id="password" 
                                    name="password" 
                                    placeholder="At least 8 characters"
                                    required
                                >
                                <button type="button" class="password-toggle-btn" onclick="togglePassword('password')">
                                    <i class="fas fa-eye"></i>
                                </button>
                            </div>
                        </div>

                        <div class="form-group">
                            <label for="password_confirm">
                                <i class="fas fa-lock"></i>Confirm Password
                            </label>
                            <div class="password-toggle">
                                <input 
                                    type="password" 
                                    class="form-control" 
                                    id="password_confirm" 
                                    name="password_confirm" 
                                    placeholder="Confirm password"
                                    required
                                >
                                <button type="button" class="password-toggle-btn" onclick="togglePassword('password_confirm')">
                                    <i class="fas fa-eye"></i>
                                </button>
                            </div>
                        </div>

                        <button type="submit" class="btn-submit">
                            <i class="fas fa-check"></i>Reset Password
                        </button>
                    </form>
                <?php else: ?>
                    <div class="form-footer">
                        <p><a href="login.php">Back to Login</a></p>
                    </div>
                <?php endif; ?>
            </div>
        </div>
    </div>

    <script>
        function togglePassword(fieldId) {
            const field = document.getElementById(fieldId);
            const btn = event.target.closest('.password-toggle-btn');
            
            if (field.type === 'password') {
                field.type = 'text';
                btn.innerHTML = '<i class="fas fa-eye-slash"></i>';
            } else {
                field.type = 'password';
                btn.innerHTML = '<i class="fas fa-eye"></i>';
            }
        }

        <?php if ($token_valid): ?>
        const form = document.querySelector('form');
        const submitBtn = document.querySelector('.btn-submit');

        form.addEventListener('submit', function(e) {
            if (submitBtn.disabled) {
                e.preventDefault();
                return;
            }

            const password = document.getElementById('password').value;
            const confirmPassword = document.getElementById('password_confirm').value;

            if (!password || !confirmPassword) {
                e.preventDefault();
                return;
            }

            submitBtn.disabled = true;
            submitBtn.innerHTML = '<i class="fas fa-spinner fa-spin"></i>Resetting...';
        });
        <?php endif; ?>
    </script>
</body>
</html>
