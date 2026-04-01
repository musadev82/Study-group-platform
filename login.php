<?php
session_start();
require_once 'config/db_config.php';

// Redirect if already logged in
if (isset($_SESSION['user_id'])) {
    header('Location: index.php');
    exit();
}

$error = '';

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    $email = trim($_POST['email'] ?? '');
    $password = $_POST['password'] ?? '';
    
    if (empty($email) || empty($password)) {
        $error = 'Please fill in all fields';
    } else {
        // Use mysqli with connection pooling optimization
        $stmt = $conn->prepare("SELECT id, name, email, password, role FROM users WHERE email = ? LIMIT 1");
        if ($stmt === false) {
            $error = 'Database error occurred';
        } else {
            $stmt->bind_param("s", $email);
            
            // Execute query with timeout handling
            if ($stmt->execute()) {
                $result = $stmt->get_result();
                
                if ($result->num_rows === 1) {
                    $user = $result->fetch_assoc();
                    
                    // Verify password (this is where the delay happens - it's intentional for security)
                    if (password_verify($password, $user['password'])) {
                        // Set session variables
                        $_SESSION['user_id'] = $user['id'];
                        $_SESSION['user_name'] = $user['name'];
                        $_SESSION['user_email'] = $user['email'];
                        $_SESSION['user_role'] = $user['role'];
                        
                        // Close statement before redirect
                        $stmt->close();
                        
                        // Redirect based on role
                        if ($user['role'] === 'admin') {
                            header('Location: admin/dashboard.php', true, 302);
                        } else {
                            header('Location: index.php', true, 302);
                        }
                        exit();
                    } else {
                        $error = 'Invalid email or password';
                    }
                } else {
                    $error = 'Invalid email or password';
                }
            } else {
                $error = 'Database query failed';
            }
            
            $stmt->close();
        }
    }
}
?>
<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Login - Study Group Platform</title>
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
            background: linear-gradient(135deg, #0f172a 0%, #1e293b 100%);
            min-height: 100vh;
            display: flex;
            align-items: center;
            justify-content: center;
            padding: 20px;
            position: relative;
            overflow: hidden;
        }

        /* Animated background elements */
        .blob {
            position: fixed;
            opacity: 0.12;
            mix-blend-mode: screen;
            filter: blur(80px);
            animation: blobAnimation 7s infinite;
            z-index: 0;
        }

        .blob1 {
            width: 400px;
            height: 400px;
            background: #6366f1;
            top: -100px;
            left: -100px;
            animation-delay: 0s;
            border-radius: 40% 60% 70% 30% / 40% 50% 60% 50%;
        }

        .blob2 {
            width: 350px;
            height: 350px;
            background: #8b5cf6;
            bottom: -100px;
            right: -100px;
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

        .login-container-wrapper {
            position: relative;
            z-index: 10;
            width: 100%;
            max-width: 340px;
            display: flex;
            align-items: center;
            justify-content: center;
        }

        .login-wrapper {
            width: 100%;
            position: relative;
            z-index: 1;
        }

        .login-container {
            background: rgba(255, 255, 255, 0.99);
            backdrop-filter: blur(30px);
            -webkit-backdrop-filter: blur(30px);
            border-radius: 20px;
            padding: 24px 24px;
            box-shadow: 0 20px 60px rgba(0, 0, 0, 0.1),
                        0 0 1px rgba(255, 255, 255, 0.5) inset;
            animation: slideInUp 0.6s cubic-bezier(0.34, 1.56, 0.64, 1);
            border: 1px solid rgba(229, 231, 235, 0.8);
            position: relative;
            overflow: hidden;
        }

        .login-container::before {
            content: '';
            position: absolute;
            top: 0;
            left: 0;
            right: 0;
            height: 0px;
            background: transparent;
            border-radius: 20px 20px 0 0;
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

        .login-header {
            text-align: center;
            margin-bottom: 20px;
            position: relative;
            z-index: 1;
        }

        .logo-icon {
            width: 52px;
            height: 52px;
            background: linear-gradient(135deg, #6366f1 0%, #8b5cf6 100%);
            border-radius: 14px;
            display: flex;
            align-items: center;
            justify-content: center;
            font-size: 26px;
            color: white;
            margin: 0 auto 12px;
            box-shadow: 0 12px 30px rgba(99, 102, 241, 0.3);
            border: 1px solid rgba(255, 255, 255, 0.2);
        }

        .login-header h1 {
            font-size: 24px;
            color: #1f2937;
            margin-bottom: 4px;
            font-weight: 800;
            letter-spacing: -0.5px;
            background: linear-gradient(135deg, #6366f1, #8b5cf6);
            -webkit-background-clip: text;
            -webkit-text-fill-color: transparent;
            background-clip: text;
        }

        .login-header p {
            color: #6b7280;
            font-size: 12px;
            font-weight: 600;
            line-height: 1.4;
        }

        .alert {
            padding: 14px 16px;
            border-radius: 10px;
            margin-bottom: 24px;
            display: flex;
            align-items: flex-start;
            gap: 12px;
            animation: slideDown 0.5s ease;
            position: relative;
            z-index: 1;
            overflow: hidden;
            font-size: 13px;
            border-left: 4px solid;
        }

        .alert::before {
            content: '';
            position: absolute;
            left: 0;
            top: 0;
            bottom: 0;
            width: 4px;
            background: #ef4444;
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

        .alert-danger {
            background: rgba(239, 68, 68, 0.1);
            color: #7f1d1d;
            border: 1px solid rgba(239, 68, 68, 0.2);
        }

        .alert i {
            font-size: 18px;
            flex-shrink: 0;
            color: #ef4444;
            margin-top: 2px;
        }

        .form-group {
            margin-bottom: 14px;
            position: relative;
            z-index: 1;
        }

        label {
            display: block;
            margin-bottom: 6px;
            color: #1f2937;
            font-weight: 700;
            font-size: 11px;
            text-transform: uppercase;
            letter-spacing: 0.8px;
            display: flex;
            align-items: center;
            gap: 6px;
        }

        label i {
            font-size: 13px;
            width: 16px;
            text-align: center;
            color: #6366f1;
        }

        .form-control {
            width: 100%;
            padding: 11px 14px;
            border: 2px solid #e5e7eb;
            border-radius: 10px;
            font-size: 13px;
            transition: all 0.3s cubic-bezier(0.4, 0, 0.2, 1);
            background: #f9fafb;
            color: #1f2937;
            font-family: inherit;
            font-weight: 500;
            position: relative;
            z-index: 2;
        }

        .form-control:focus {
            outline: none;
            border-color: #6366f1;
            background: #ffffff;
            box-shadow: 0 0 0 4px rgba(99, 102, 241, 0.15);
        }

        .form-control::placeholder {
            color: #9ca3af;
            font-weight: 500;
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
            color: #9ca3af;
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
            color: #6366f1;
            background: rgba(99, 102, 241, 0.1);
        }

        .remember-forgot {
            display: flex;
            justify-content: space-between;
            align-items: center;
            margin-bottom: 16px;
            flex-wrap: wrap;
            gap: 6px;
            position: relative;
            z-index: 1;
        }

        .remember-me {
            display: flex;
            align-items: center;
            gap: 6px;
            cursor: pointer;
            user-select: none;
        }

        .remember-me input[type="checkbox"] {
            width: 16px;
            height: 16px;
            cursor: pointer;
            accent-color: #6366f1;
        }

        .remember-me label {
            margin: 0;
            font-weight: 600;
            font-size: 11px;
            text-transform: none;
            letter-spacing: normal;
            cursor: pointer;
            color: #4b5563;
        }

        .forgot-link {
            color: #6366f1;
            text-decoration: none;
            font-weight: 700;
            font-size: 11px;
            transition: all 0.2s ease;
            text-transform: uppercase;
            letter-spacing: 0.5px;
        }

        .forgot-link:hover {
            color: #8b5cf6;
            text-decoration: none;
        }

        .btn-login {
            width: 100%;
            padding: 11px;
            background: linear-gradient(135deg, #6366f1 0%, #8b5cf6 100%);
            color: white;
            border: none;
            border-radius: 10px;
            font-size: 12px;
            font-weight: 700;
            cursor: pointer;
            transition: all 0.3s cubic-bezier(0.4, 0, 0.2, 1);
            text-transform: uppercase;
            letter-spacing: 0.8px;
            position: relative;
            overflow: hidden;
            box-shadow: 0 10px 30px rgba(99, 102, 241, 0.3);
            z-index: 1;
            display: flex;
            align-items: center;
            justify-content: center;
            gap: 8px;
        }

        .btn-login:hover {
            transform: translateY(-3px);
            box-shadow: 0 20px 50px rgba(99, 102, 241, 0.4);
        }

        .btn-login:active {
            transform: translateY(-1px);
        }

        .btn-login:disabled {
            opacity: 0.8;
            cursor: not-allowed;
        }

        .login-footer {
            text-align: center;
            margin-top: 14px;
            padding-top: 12px;
            border-top: 1px solid #e5e7eb;
            position: relative;
            z-index: 1;
        }

        .login-footer p {
            color: #6b7280;
            font-size: 12px;
            font-weight: 600;
        }

        .login-footer a {
            color: #6366f1;
            text-decoration: none;
            font-weight: 700;
            transition: all 0.2s ease;
        }

        .login-footer a:hover {
            color: #8b5cf6;
            text-decoration: none;
        }

        /* Tablet Responsive */
        @media (max-width: 768px) {
            .login-container {
                padding: 32px 28px;
                border-radius: 35px;
            }

            .login-header h1 {
                font-size: 24px;
            }

            .logo-icon {
                width: 54px;
                height: 54px;
                font-size: 26px;
            }
        }

        /* Mobile Responsive */
        @media (max-width: 480px) {
            .login-container-wrapper {
                max-width: 100%;
            }

            .login-container {
                padding: 28px 24px;
                border-radius: 30px;
            }

            .login-header {
                margin-bottom: 28px;
            }

            .login-header h1 {
                font-size: 22px;
                margin-bottom: 6px;
            }

            .login-header p {
                font-size: 12px;
            }

            .logo-icon {
                width: 50px;
                height: 50px;
                font-size: 24px;
                margin-bottom: 14px;
            }

            .form-group {
                margin-bottom: 18px;
            }

            label {
                font-size: 11px;
                margin-bottom: 7px;
            }

            .form-control {
                padding: 11px 13px;
                font-size: 13px;
            }

            .alert {
                padding: 12px 14px;
                font-size: 13px;
                margin-bottom: 20px;
            }

            .btn-login {
                padding: 12px;
                font-size: 13px;
                letter-spacing: 0.5px;
            }

            .remember-forgot {
                flex-direction: column;
                align-items: flex-start;
                gap: 12px;
                margin-bottom: 20px;
            }

            .login-footer {
                margin-top: 20px;
                padding-top: 16px;
            }

            .login-footer p {
                font-size: 12px;
            }
        }

        /* Small Mobile */
        @media (max-width: 360px) {
            .login-container {
                padding: 24px 20px;
                border-radius: 25px;
            }

            .login-header h1 {
                font-size: 20px;
            }

            .logo-icon {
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

    <!-- Login Container -->
    <div class="login-container-wrapper">
        <div class="login-wrapper">
            <div class="login-container">
                <div class="login-header">
                    <div class="logo-icon">
                        <i class="fas fa-book"></i>
                    </div>
                    <h1>Login</h1>
                    <p>Welcome back to Study Group Platform</p>
                </div>

                <?php if ($error): ?>
                    <div class="alert alert-danger">
                        <i class="fas fa-exclamation-circle"></i>
                        <span><?php echo htmlspecialchars($error); ?></span>
                    </div>
                <?php endif; ?>

                <form method="POST" action="">
                    <div class="form-group">
                        <label for="email">
                            <i class="fas fa-envelope"></i>Email
                        </label>
                        <input 
                            type="email" 
                            class="form-control" 
                            id="email" 
                            name="email" 
                            placeholder="your@email.com"
                            value="<?php echo htmlspecialchars($_POST['email'] ?? ''); ?>"
                            required
                        >
                    </div>

                    <div class="form-group">
                        <label for="password">
                            <i class="fas fa-lock"></i>Password
                        </label>
                        <div class="password-toggle">
                            <input 
                                type="password" 
                                class="form-control" 
                                id="password" 
                                name="password" 
                                placeholder="Enter password"
                                required
                            >
                            <button type="button" class="password-toggle-btn" onclick="togglePassword()">
                                <i class="fas fa-eye"></i>
                            </button>
                        </div>
                    </div>

                    <div class="remember-forgot">
                        <label class="remember-me">
                            <input type="checkbox" name="remember" id="remember">
                            <label for="remember">Remember me</label>
                        </label>
                        <a href="forgot_password.php" class="forgot-link">Forgot password?</a>
                    </div>

                    <button type="submit" class="btn-login">
                        <i class="fas fa-arrow-right"></i>Sign In
                    </button>
                </form>

                <div class="login-footer">
                    <p>New here? <a href="register.php">Create account</a></p>
                </div>
            </div>
        </div>
    </div>

    <script>
        function togglePassword() {
            const passwordInput = document.getElementById('password');
            const toggleBtn = document.querySelector('.password-toggle-btn');
            
            if (passwordInput.type === 'password') {
                passwordInput.type = 'text';
                toggleBtn.innerHTML = '<i class="fas fa-eye-slash"></i>';
            } else {
                passwordInput.type = 'password';
                toggleBtn.innerHTML = '<i class="fas fa-eye"></i>';
            }
        }

        // Form submission optimization
        const form = document.querySelector('form');
        const submitBtn = document.querySelector('.btn-login');

        form.addEventListener('submit', function(e) {
            if (submitBtn.disabled) {
                e.preventDefault();
                return;
            }

            // Basic client-side validation
            const email = document.getElementById('email').value.trim();
            const password = document.getElementById('password').value;

            if (!email || !password) {
                e.preventDefault();
                return;
            }

            // Disable button and show loading state
            submitBtn.disabled = true;
            submitBtn.innerHTML = '<i class="fas fa-spinner fa-spin"></i>Signing in...';
        });

        // Prevent double submission
        submitBtn.addEventListener('click', function(e) {
            if (this.disabled) {
                e.preventDefault();
            }
        });
    </script>
</body>
</html>
