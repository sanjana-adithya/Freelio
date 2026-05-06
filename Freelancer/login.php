<?php
session_start();
require_once('../connection.php');

// Check database connection
if (!$conp) {
    die("Database connection failed: " . mysqli_connect_error());
}

$notification = '';
$notification_type = '';
$notification_icon = '';

if (isset($_POST['login'])) {
    // Validate inputs
    $userName = trim($_POST['id']);
    $password = $_POST['psw'];

    // Basic validation
    if (empty($userName) || empty($password)) {
        $notification = "Please enter both email and password";
        $notification_type = 'danger';
        $notification_icon = 'fas fa-exclamation-triangle';
    } else {
        // Prepare statement to prevent SQL injection
        $query = "SELECT freelancers_id, email, name, password, profile_pic FROM freelancers WHERE email = ? AND status = 'active' LIMIT 1";
        $stmt = mysqli_prepare($conp, $query);
        
        if ($stmt) {
            mysqli_stmt_bind_param($stmt, 's', $userName);
            mysqli_stmt_execute($stmt);
            $result = mysqli_stmt_get_result($stmt);
            
            if ($result && mysqli_num_rows($result) == 1) {
                $user = mysqli_fetch_assoc($result);
                
                // Verify password (assuming passwords are hashed in database)
                if (password_verify($password, $user['password'])) {
                    // Store user data in session
                    $_SESSION['user'] = [
                        'user_id' => $user['freelancers_id'],
                        'email' => $user['email'],
                        'name' => $user['name'],
                        'profile_pic' => $user['profile_pic'],
                        'loggedin' => true,
                        'last_activity' => time()
                    ];

                    // Set success notification
                    $notification = "Login successful! Welcome, " . htmlspecialchars($user['name']) . ". Redirecting...";
                    $notification_type = 'success';
                    $notification_icon = 'fas fa-check-circle';
                    
                    // Store in session to persist through redirect
                    $_SESSION['login_notification'] = [
                        'message' => $notification,
                        'type' => $notification_type,
                        'icon' => $notification_icon
                    ];
                    
                    // Redirect to show the notification
                    header("Location: login.php");
                    exit();
                
                } else {
                    $notification = "Invalid email or password";
                    $notification_type = 'danger';
                    $notification_icon = 'fas fa-exclamation-triangle';
                }
            } else {
                $notification = "Invalid email or password, or account not available";
                $notification_type = 'danger';
                $notification_icon = 'fas fa-exclamation-triangle';
            }
            
            // Close statement
            mysqli_stmt_close($stmt);
        } else {
            $notification = "Database error. Please try again later.";
            $notification_type = 'danger';
            $notification_icon = 'fas fa-exclamation-triangle';
        }
    }
}

// Check for notification from session
if (isset($_SESSION['login_notification'])) {
    $notification = $_SESSION['login_notification']['message'];
    $notification_type = $_SESSION['login_notification']['type'];
    $notification_icon = $_SESSION['login_notification']['icon'];
    unset($_SESSION['login_notification']); // Clear after displaying
    
    // Set up redirect to main.php after showing message
    $redirectScript = '<script>
        setTimeout(function() {
            window.location.href = "main.php";
        }, 3000);
    </script>';
}
?>

<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Freelancer Login | Freelio</title>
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
            border-radius: 18px;
            box-shadow: 0 15px 40px rgba(9, 107, 104, 0.2);
            overflow: hidden;
            transition: all 0.4s cubic-bezier(0.25, 0.8, 0.25, 1);
            backdrop-filter: blur(6px);
            border: 1px solid rgba(255, 255, 255, 0.3);
        }
        
        .login-card:hover {
            transform: translateY(-5px);
            box-shadow: 0 20px 50px rgba(9, 107, 104, 0.3);
        }
        
        .login-header {
            background: linear-gradient(135deg, var(--primary), var(--accent));
            padding: 35px 30px;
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
            background: radial-gradient(circle, rgba(255,255,255,0.2) 0%, rgba(255,255,255,0) 70%);
            transform: rotate(30deg);
            animation: shine 6s infinite linear;
        }
        
        .logo {
            width: 70px;
            height: 70px;
            background: white;
            border-radius: 50%;
            display: flex;
            align-items: center;
            justify-content: center;
            margin: 0 auto 20px;
            box-shadow: 0 8px 20px rgba(0,0,0,0.1);
            transition: all 0.4s ease;
        }
        
        .logo:hover {
            transform: scale(1.05) rotate(5deg);
        }
        
        .logo i {
            color: var(--primary);
            font-size: 32px;
        }
        
        .login-header h1 {
            font-size: 26px;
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
            padding: 35px;
        }
        
        .form-group {
            margin-bottom: 28px;
            position: relative;
        }
        
        .form-label {
            display: block;
            margin-bottom: 10px;
            color: var(--primary);
            font-weight: 600;
            font-size: 15px;
            letter-spacing: 0.3px;
        }
        
        .input-wrapper {
            position: relative;
        }
        
        .input-icon {
            position: absolute;
            left: 18px;
            top: 50%;
            transform: translateY(-50%);
            color: var(--primary);
            font-size: 18px;
            transition: all 0.3s ease;
        }
        
        .form-input {
            width: 100%;
            padding: 15px 15px 15px 50px;
            border: 2px solid #e0e0e0;
            border-radius: 12px;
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
            right: 18px;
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
            border-radius: 12px;
            font-size: 16px;
            font-weight: 600;
            cursor: pointer;
            transition: all 0.4s cubic-bezier(0.25, 0.8, 0.25, 1);
            margin-top: 15px;
            box-shadow: 0 6px 20px rgba(9, 107, 104, 0.25);
            position: relative;
            overflow: hidden;
            letter-spacing: 0.5px;
            z-index: 1;
        }
        
        .btn-login:hover {
            transform: translateY(-3px);
            box-shadow: 0 10px 30px rgba(18, 153, 144, 0.4);
        }
        
        .btn-login:active {
            transform: translateY(1px);
        }
        
        .btn-login::before {
            content: '';
            position: absolute;
            top: 0;
            left: -100%;
            width: 100%;
            height: 100%;
            background: linear-gradient(90deg, transparent, rgba(255,255,255,0.3), transparent);
            transition: 0.6s;
            z-index: -1;
        }
        
        .btn-login:hover::before {
            left: 100%;
        }
        
        .form-footer {
            display: flex;
            justify-content: space-between;
            align-items: center;
            margin: 20px 0 30px;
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
            margin-top: 30px;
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
                padding: 30px 20px;
            }
            
            .login-body {
                padding: 30px 20px;
            }
            
            .logo {
                width: 60px;
                height: 60px;
            }
            
            .login-header h1 {
                font-size: 24px;
            }
            
            .form-footer {
                flex-direction: column;
                align-items: flex-start;
                gap: 15px;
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
    <?php if ($notification): ?>
        <div class="notification">
            <div class="custom-alert alert-<?= $notification_type ?>">
                <i class="<?= $notification_icon ?> alert-icon"></i>
                <div class="alert-content">
                    <div class="alert-title">
                        <?= $notification_type === 'success' ? 'Success!' : ($notification_type === 'danger' ? 'Oops!' : 'Warning!') ?>
                    </div>
                    <div class="alert-message"><?= $notification ?></div>
                </div>
                <button class="alert-close" aria-label="Close">&times;</button>
            </div>
        </div>
    <?php endif; ?>

    <div id="errorNotification" class="notification" style="display: none;">
        <div class="custom-alert alert-danger">
            <i class="fas fa-exclamation-triangle alert-icon"></i>
            <div class="alert-content">
                <div class="alert-title">Oops!</div>
                <div class="alert-message" id="errorMessage"></div>
            </div>
            <button class="alert-close" aria-label="Close">&times;</button>
        </div>
    </div>

    <div class="login-container">
        <div class="login-card">
            <div class="login-header">
                <div class="logo">
                    <i class="fas fa-user-tie"></i>
                </div>
                <h1>Welcome Back</h1>
                <p>Sign in to access your freelancer dashboard</p>
            </div>
            
            <div class="login-body">
                <form action="<?php echo htmlspecialchars($_SERVER['PHP_SELF']); ?>" method="POST">
                    <div class="form-group">
                        <label for="id" class="form-label">Email Address</label>
                        <div class="input-wrapper">
                            <i class="fas fa-envelope input-icon"></i>
                            <input type="email" id="id" name="id" class="form-input" placeholder="your.email@example.com" required>
                        </div>
                    </div>
                    
                    <div class="form-group">
                        <label for="psw" class="form-label">Password</label>
                        <div class="input-wrapper">
                            <i class="fas fa-lock input-icon"></i>
                            <input type="password" id="psw" name="psw" class="form-input" placeholder="••••••••" required>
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
                        New to Freelio? <a href="freelanceregister.php">Create account <i class="fas fa-arrow-right"></i></a>
                    </div>
                </form>
            </div>
        </div>
    </div>

    <?php if (isset($redirectScript)) echo $redirectScript; ?>

    <script src="https://cdn.jsdelivr.net/npm/bootstrap@5.3.0/dist/js/bootstrap.bundle.min.js"></script>
    <script>
        // Toggle password visibility
        const togglePassword = document.getElementById('togglePassword');
        const passwordInput = document.getElementById('psw');
        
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
            input.addEventListener('focus', function() {
                this.parentElement.querySelector('.input-icon').style.color = 'var(--accent)';
                this.parentElement.querySelector('.input-icon').style.transform = 'translateY(-50%) scale(1.1)';
            });
            
            input.addEventListener('blur', function() {
                this.parentElement.querySelector('.input-icon').style.color = 'var(--primary)';
                this.parentElement.querySelector('.input-icon').style.transform = 'translateY(-50%) scale(1)';
            });
        });
        
        // Add button press effect
        const loginBtn = document.querySelector('.btn-login');
        loginBtn.addEventListener('mousedown', function() {
            this.style.transform = 'translateY(1px)';
            this.style.boxShadow = '0 4px 15px rgba(9, 107, 104, 0.25)';
        });
        
        loginBtn.addEventListener('mouseup', function() {
            this.style.transform = 'translateY(-3px)';
            this.style.boxShadow = '0 10px 30px rgba(18, 153, 144, 0.4)';
        });
        
        // Check if background image loads, otherwise fallback
        document.addEventListener('DOMContentLoaded', function() {
            const bgImg = new Image();
            bgImg.src = '../src/logos.png';
            bgImg.onerror = function() {
                document.body.style.background = 'linear-gradient(135deg, var(--primary), var(--accent))';
            };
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
        
        // Auto-close success notification after 3 seconds
        const successAlert = document.querySelector('.alert-success');
        if (successAlert) {
            setTimeout(() => {
                successAlert.style.animation = 'slideOut 0.5s ease-out forwards';
                setTimeout(() => {
                    successAlert.remove();
                }, 500);
            }, 2500); // Close after 2.5 seconds (before redirect)
        }
    </script>
</body>
</html>