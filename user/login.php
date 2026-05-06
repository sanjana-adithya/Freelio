<?php
// Enable error reporting for debugging
error_reporting(E_ALL);
ini_set('display_errors', 1);

session_start(); // Start the session at the very beginning
require_once('../connection.php');

// Check database connection
if (!$conp) {
    die("Database connection failed: " . mysqli_connect_error());
}

$error = '';
$notification_type = '';
$notification_icon = '';

// Check for existing notifications (e.g., from a redirect)
if (isset($_SESSION['notification'])) {
    $error = $_SESSION['notification'];
    $notification_type = $_SESSION['notification_type'];
    $notification_icon = $_SESSION['notification_icon'];
    // Clear the notification from session after displaying
    unset($_SESSION['notification']);
    unset($_SESSION['notification_type']);
    unset($_SESSION['notification_icon']);
    
    // Set up redirect to main.php after showing message
    $redirectScript = '<script>
        setTimeout(function() {
            window.location.href = "main.php";
        }, 3000);
    </script>';
}

if (isset($_POST['login'])) {
    // Sanitize and validate inputs
    $email = filter_input(INPUT_POST, 'email', FILTER_SANITIZE_EMAIL);
    $password = $_POST['password'];

    // Validate inputs
    if (empty($email) || empty($password)) {
        $error = "Please enter both email and password";
        $notification_type = 'danger';
        $notification_icon = 'fas fa-exclamation-triangle';
    } elseif (!filter_var($email, FILTER_VALIDATE_EMAIL)) {
        $error = "Please enter a valid email address";
        $notification_type = 'danger';
        $notification_icon = 'fas fa-exclamation-triangle';
    } else {
        // Prepare SQL statement - removed 'status' column as it doesn't exist
        $query = "SELECT user_id, email, name, password, phone, profile_pic, isAvailable
                  FROM user
                  WHERE email = ?
                  LIMIT 1";

        $stmt = mysqli_prepare($conp, $query);

        if ($stmt) {
            mysqli_stmt_bind_param($stmt, 's', $email);
            mysqli_stmt_execute($stmt);
            $result = mysqli_stmt_get_result($stmt);

            if ($result && mysqli_num_rows($result) == 1) {
                $user = mysqli_fetch_assoc($result);

                // Verify password
                if (password_verify($password, $user['password'])) {
                    // Check account availability
                    if ($user['isAvailable'] != 1) {
                        $error = "Your account is not currently available";
                        $notification_type = 'warning';
                        $notification_icon = 'fas fa-exclamation-circle';
                    } else {
                        // Regenerate session ID for security
                        session_regenerate_id(true);

                        // Set main session variable for user data
                        $_SESSION['user'] = [
                            'user_id' => $user['user_id'],
                            'email' => $user['email'],
                            'userName' => $user['name'],
                            'profile_pic' => $user['profile_pic'],
                            'phone' => $user['phone'],
                            'isAvailable' => $user['isAvailable'],
                            'loggedin' => true, // Indicate user is logged in
                            'last_activity' => time() // Track last activity for potential session timeout
                        ];

                        // Set success notification
                        $_SESSION['notification'] = 'Login successful! Redirecting...';
                        $_SESSION['notification_type'] = 'success';
                        $_SESSION['notification_icon'] = 'fas fa-check-circle';

                        // Redirect back to login page to show the message
                        header("Location: login.php");
                        exit();
                    }
                } else {
                    $error = "Invalid email or password";
                    $notification_type = 'danger';
                    $notification_icon = 'fas fa-exclamation-triangle';
                }
            } else {
                $error = "Invalid email or password";
                $notification_type = 'danger';
                $notification_icon = 'fas fa-exclamation-triangle';
            }

            mysqli_stmt_close($stmt);
        } else {
            $error = "Database error. Please try again later.";
            $notification_type = 'danger';
            $notification_icon = 'fas fa-exclamation-triangle';
            error_log("Login prepare error: " . mysqli_error($conp));
        }
    }
}
?>

<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>User Login | Freelio</title>
    <link rel="icon" type="image/png" href="../src/logoo.png">
    <link rel="stylesheet" href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/6.4.0/css/all.min.css">
    <style>
        :root {
            --primary: #096B68;
            --accent: #129990;
            --light-bg: #FFFBDE;
            --soft-cyan: #90D1CA;
            --dark-primary: #075955;
            --text-dark: #333;
            --text-medium: #555;
            --text-light: #777;
            --success-bg: #d1e7dd;
            --success-text: #0f5132;
            --success-border: #badbcc;
            --danger-bg: #f8d7da;
            --danger-text: #842029;
            --danger-border: #f5c2c7;
            --warning-bg: #fff3cd;
            --warning-text: #664d03;
            --warning-border: #ffecb5;
        }

        * {
            margin: 0;
            padding: 0;
            box-sizing: border-box;
        }

        body {
            font-family: 'Segoe UI', Tahoma, Geneva, Verdana, sans-serif;
            background-color: var(--light-bg);
            color: var(--text-dark);
            min-height: 100vh;
            display: flex;
            align-items: center;
            justify-content: center;
            padding: 20px;
            background-image: url('../src/logos.png');
            background-size: cover;
            background-position: center;
            background-attachment: fixed;
            background-blend-mode: soft-light;
        }

        .login-container {
            width: 100%;
            max-width: 440px;
            animation: fadeIn 0.6s ease-out;
        }

        .login-card {
            background: rgba(255, 255, 255, 0.96);
            border-radius: 16px;
            box-shadow: 0 20px 50px rgba(9, 107, 104, 0.15);
            overflow: hidden;
            transition: all 0.4s cubic-bezier(0.25, 0.8, 0.25, 1);
            backdrop-filter: blur(6px);
            border: 1px solid rgba(255, 255, 255, 0.3);
        }

        .login-card:hover {
            transform: translateY(-5px);
            box-shadow: 0 25px 60px rgba(9, 107, 104, 0.2);
        }

        .login-header {
            background: linear-gradient(135deg, var(--primary), var(--accent));
            padding: 30px;
            text-align: center;
            color: white;
            position: relative;
            overflow: hidden;
        }

        .login-header::before {
            content: '';
            position: absolute;
            top: -50%;
            left: -50%;
            width: 200%;
            height: 200%;
            background: radial-gradient(circle, rgba(255,255,255,0.15) 0%, rgba(255,255,255,0) 70%);
            transform: rotate(30deg);
            animation: shine 6s infinite linear;
        }

        .logo {
            width: 60px;
            height: 60px;
            background: white;
            border-radius: 50%;
            display: flex;
            align-items: center;
            justify-content: center;
            margin: 0 auto 15px;
            box-shadow: 0 5px 15px rgba(0,0,0,0.1);
            transition: all 0.4s ease;
        }

        .logo:hover {
            transform: scale(1.05) rotate(5deg);
        }

        .logo i {
            color: var(--primary);
            font-size: 28px;
        }

        .login-header h1 {
            font-size: 24px;
            margin-bottom: 8px;
            position: relative;
            font-weight: 700;
            letter-spacing: 0.5px;
        }

        .login-header p {
            opacity: 0.9;
            font-size: 15px;
            position: relative;
            font-weight: 400;
        }

        .login-body {
            padding: 30px;
        }

        .form-group {
            margin-bottom: 25px;
            position: relative;
        }

        .form-label {
            display: block;
            margin-bottom: 8px;
            color: var(--primary);
            font-weight: 600;
            font-size: 14px;
            letter-spacing: 0.3px;
        }

        .input-wrapper {
            position: relative;
        }

        .input-icon {
            position: absolute;
            left: 15px;
            top: 50%;
            transform: translateY(-50%);
            color: var(--primary);
            font-size: 18px;
            transition: all 0.3s ease;
        }

        .form-input {
            width: 100%;
            padding: 14px 14px 14px 45px;
            border: 2px solid #e0e0e0;
            border-radius: 10px;
            font-size: 15px;
            transition: all 0.3s ease;
            background-color: rgba(255, 255, 255, 0.8);
            color: var(--text-dark);
            font-weight: 500;
        }

        .form-input:focus {
            outline: none;
            border-color: var(--accent);
            box-shadow: 0 0 0 4px rgba(18, 153, 144, 0.15);
            background-color: white;
        }

        .form-input:focus + .input-icon {
            color: var(--accent);
            transform: translateY(-50%) scale(1.1);
        }

        .form-input::placeholder {
            color: var(--text-light);
            font-weight: 400;
        }

        .password-toggle {
            position: absolute;
            right: 15px;
            top: 50%;
            transform: translateY(-50%);
            color: var(--text-light);
            cursor: pointer;
            transition: all 0.3s ease;
            font-size: 18px;
            background: none;
            border: none;
            padding: 5px;
        }

        .password-toggle:hover {
            color: var(--primary);
            transform: translateY(-50%) scale(1.1);
        }

        .btn-login {
            width: 100%;
            padding: 16px;
            background: linear-gradient(135deg, var(--primary), var(--accent));
            color: white;
            border: none;
            border-radius: 10px;
            font-size: 16px;
            font-weight: 600;
            cursor: pointer;
            transition: all 0.4s cubic-bezier(0.25, 0.8, 0.25, 1);
            margin-top: 10px;
            box-shadow: 0 4px 15px rgba(9, 107, 104, 0.25);
            position: relative;
            overflow: hidden;
            letter-spacing: 0.5px;
            z-index: 1;
        }

        .btn-login:hover {
            transform: translateY(-3px);
            box-shadow: 0 8px 25px rgba(18, 153, 144, 0.35);
        }

        .btn-login:active {
            transform: translateY(0);
        }

        .btn-login::before {
            content: '';
            position: absolute;
            top: 0;
            left: -100%;
            width: 100%;
            height: 100%;
            background: linear-gradient(90deg, transparent, rgba(255,255,255,0.3), transparent);
            transition: 0.5s;
            z-index: -1;
        }

        .btn-login:hover::before {
            left: 100%;
        }

        .form-footer {
            display: flex;
            justify-content: space-between;
            align-items: center;
            margin-bottom: 20px;
        }

        .remember-me {
            display: flex;
            align-items: center;
        }

        .remember-me input {
            margin-right: 8px;
            accent-color: var(--primary);
        }

        .remember-me label {
            color: var(--text-medium);
            font-size: 14px;
            cursor: pointer;
        }

        .forgot-password a {
            color: var(--text-medium);
            font-size: 14px;
            text-decoration: none;
            transition: all 0.3s ease;
            font-weight: 500;
        }

        .forgot-password a:hover {
            color: var(--primary);
            text-decoration: underline;
        }

        .register-link {
            text-align: center;
            margin-top: 25px;
            color: var(--text-medium);
            font-size: 15px;
        }

        .register-link a {
            color: var(--primary);
            font-weight: 600;
            text-decoration: none;
            transition: all 0.3s ease;
            display: inline-flex;
            align-items: center;
        }

        .register-link a:hover {
            color: var(--accent);
            text-decoration: underline;
        }

        .register-link a i {
            margin-left: 8px;
            transition: transform 0.3s ease;
        }

        .register-link a:hover i {
            transform: translateX(5px);
        }

        .notification {
            position: fixed;
            top: 20px;
            right: 20px;
            z-index: 1000;
            max-width: 400px;
            animation: slideIn 0.5s ease-out;
        }

        .custom-alert {
            border-radius: 12px;
            padding: 16px 20px;
            display: flex;
            align-items: center;
            box-shadow: 0 5px 15px rgba(0,0,0,0.1);
            border-left: 5px solid;
            transition: all 0.4s ease;
            transform-origin: top right;
        }

        .alert-success {
            background-color: var(--success-bg);
            color: var(--success-text);
            border-left-color: var(--accent);
        }

        .alert-danger {
            background-color: var(--danger-bg);
            color: var(--danger-text);
            border-left-color: var(--danger-text);
        }

        .alert-warning {
            background-color: var(--warning-bg);
            color: var(--warning-text);
            border-left-color: var(--warning-text);
        }

        .alert-icon {
            font-size: 24px;
            margin-right: 15px;
            flex-shrink: 0;
        }

        .alert-content {
            flex-grow: 1;
        }

        .alert-title {
            font-weight: 600;
            margin-bottom: 5px;
        }

        .alert-message {
            font-size: 14px;
        }

        .alert-close {
            background: none;
            border: none;
            color: inherit;
            font-size: 18px;
            margin-left: 15px;
            cursor: pointer;
            opacity: 0.7;
            transition: opacity 0.3s;
        }

        .alert-close:hover {
            opacity: 1;
        }

        .error {
            color: var(--danger-text);
            font-size: 14px;
            margin-top: 5px;
            display: flex;
            align-items: center;
        }

        .error i {
            margin-right: 5px;
        }

        .is-invalid {
            border-color: var(--danger-text) !important;
        }

        @keyframes shine {
            0% { transform: rotate(30deg) translate(-10%, -10%); }
            100% { transform: rotate(30deg) translate(10%, 10%); }
        }

        @keyframes fadeIn {
            from { opacity: 0; transform: translateY(20px); }
            to { opacity: 1; transform: translateY(0); }
        }

        @keyframes slideIn {
            from { transform: translateX(100%); opacity: 0; }
            to { transform: translateX(0); opacity: 1; }
        }

        @keyframes slideOut {
            from { transform: translateX(0); opacity: 1; }
            to { transform: translateX(100%); opacity: 0; }
        }

        @media (max-width: 480px) {
            .login-header {
                padding: 25px 20px;
            }

            .login-body {
                padding: 25px 20px;
            }

            .logo {
                width: 50px;
                height: 50px;
            }

            .login-header h1 {
                font-size: 22px;
            }

            .notification {
                max-width: 90%;
                left: 5%;
                right: 5%;
                top: 10px;
            }

            .custom-alert {
                padding: 12px 15px;
            }
        }
    </style>
</head>
<body>
    <?php if (!empty($error)): ?>
        <div class="notification">
            <div class="custom-alert alert-<?= $notification_type ?>">
                <i class="<?= $notification_icon ?> alert-icon"></i>
                <div class="alert-content">
                    <div class="alert-title">
                        <?= $notification_type === 'success' ? 'Success!' : ($notification_type === 'danger' ? 'Oops!' : 'Warning!') ?>
                    </div>
                    <div class="alert-message"><?= htmlspecialchars($error) ?></div>
                </div>
                <button class="alert-close" aria-label="Close">×</button>
            </div>
        </div>
    <?php endif; ?>

    <div class="login-container">
        <div class="login-card">
            <div class="login-header">
                <div class="logo">
                    <i class="fas fa-user"></i>
                </div>
                <h1>User Login</h1>
                <p>Access your account dashboard</p>
            </div>

            <div class="login-body">
                <form method="POST" action="">
                    <div class="form-group">
                        <label for="email" class="form-label">Email Address</label>
                        <div class="input-wrapper">
                            <i class="fas fa-envelope input-icon"></i>
                            <input type="email" id="email" name="email" class="form-input <?= isset($error) && ($_POST['email'] ?? '') ? 'is-invalid' : '' ?>"
                                   value="<?= htmlspecialchars($_POST['email'] ?? '') ?>"
                                   placeholder="your.email@example.com" required>
                        </div>
                    </div>

                    <div class="form-group">
                        <label for="password" class="form-label">Password</label>
                        <div class="input-wrapper">
                            <i class="fas fa-lock input-icon"></i>
                            <input type="password" id="password" name="password" class="form-input"
                                   placeholder="••••••••" required>
                            <button type="button" class="password-toggle" id="togglePassword">
                                <i class="fas fa-eye"></i>
                            </button>
                        </div>
                    </div>
                    <div class="form-footer">
                        <div class="remember-me">
                            <input type="checkbox" id="remember" name="remember">
                            <label for="remember">Remember me</label>
                        </div>
                        <div class="forgot-password">
                            <a href="#">Forgot password?</a>
                        </div>
                    </div>

                    <button type="submit" name="login" class="btn-login">
                        <i class="fas fa-sign-in-alt"></i> Login
                    </button>

                    <div class="register-link">
                        Don't have an account? <a href="userregister.php">Register here <i class="fas fa-arrow-right"></i></a>
                    </div>
                </form>
            </div>
        </div>
    </div>

    <?php if (isset($redirectScript)) echo $redirectScript; ?>

    <script>
        // Toggle password visibility
        const togglePassword = document.getElementById('togglePassword');
        const passwordInput = document.getElementById('password');

        togglePassword.addEventListener('click', function() {
            const type = passwordInput.getAttribute('type') === 'password' ? 'text' : 'password';
            passwordInput.setAttribute('type', type);
            const icon = this.querySelector('i');
            icon.classList.toggle('fa-eye');
            icon.classList.toggle('fa-eye-slash');

            // Add animation
            this.style.transform = 'translateY(-50%) scale(1.2)';
            setTimeout(() => {
                this.style.transform = 'translateY(-50%) scale(1)';
            }, 200);
        });

        // Add focus effects
        const inputs = document.querySelectorAll('.form-input');
        inputs.forEach(input => {
            const icon = input.previousElementSibling;
            if (icon && icon.classList.contains('input-icon')) {
                input.addEventListener('focus', function() {
                    icon.style.color = 'var(--accent)';
                    icon.style.transform = 'translateY(-50%) scale(1.1)';
                });

                input.addEventListener('blur', function() {
                    icon.style.color = 'var(--primary)';
                    icon.style.transform = 'translateY(-50%) scale(1)';
                });
            }
        });

        // Button press effect
        const loginBtn = document.querySelector('.btn-login');
        loginBtn.addEventListener('mousedown', function() {
            this.style.transform = 'translateY(1px)';
            this.style.boxShadow = '0 4px 15px rgba(9, 107, 104, 0.25)';
        });

        loginBtn.addEventListener('mouseup', function() {
            this.style.transform = 'translateY(-3px)';
            this.style.boxShadow = '0 8px 25px rgba(18, 153, 144, 0.35)';
        });

        // Notification close functionality
        document.querySelectorAll('.alert-close').forEach(closeBtn => {
            closeBtn.addEventListener('click', function() {
                const alert = this.closest('.custom-alert');
                alert.style.animation = 'slideOut 0.5s ease-out forwards';
                setTimeout(() => {
                    alert.remove();
                }, 500);
            });
        });

        // Auto-close success notification after 2.5 seconds (before redirect)
        const successAlert = document.querySelector('.alert-success');
        if (successAlert) {
            setTimeout(() => {
                successAlert.style.animation = 'slideOut 0.5s ease-out forwards';
                setTimeout(() => {
                    successAlert.remove();
                }, 500);
            }, 2500);
        }

        // Check if background image loads, otherwise fallback
        document.addEventListener('DOMContentLoaded', function() {
            const bgImg = new Image();
            bgImg.src = '../src/logos.png';
            bgImg.onerror = function() {
                document.body.style.background = 'linear-gradient(135deg, var(--primary), var(--accent))';
            };
        });
    </script>
</body>
</html>