<?php
require_once('../connection.php');

// Initialize variables
$errors = [];

if ($_SERVER["REQUEST_METHOD"] === "POST" && isset($_POST['submit'])) {
    try {
        // Set timezone to Asia/Colombo (Sri Lanka) for local datetime
        date_default_timezone_set('Asia/Colombo');
        $created_at = date("Y-m-d H:i:s"); // Local datetime at registration

        // Validate inputs
        $name = trim($_POST['name']);
        $email = trim($_POST['email']);
        $phone = trim($_POST['phone']);
        $password = $_POST['password'];

        // Name validation
        if (empty($name)) {
            $errors['name'] = "Name is required";
        } elseif (strlen($name) > 100) {
            $errors['name'] = "Name must be less than 100 characters";
        }
        
        // Email validation
        if (empty($email)) {
            $errors['email'] = "Email is required";
        } elseif (!filter_var($email, FILTER_VALIDATE_EMAIL)) {
            $errors['email'] = "Invalid email format";
        } elseif (strlen($email) > 100) {
            $errors['email'] = "Email must be less than 100 characters";
        }
        
        // Phone validation
        if (empty($phone)) {
            $errors['phone'] = "Phone number is required";
        } elseif (!preg_match('/^\+?\d{10,15}$/', $phone)) {
            $errors['phone'] = "Phone must be 10-15 digits and may start with +";
        }
        
        // Password validation
        if (empty($password)) {
            $errors['password'] = "Password is required";
        } else {
            if (strlen($password) < 8) {
                $errors['password'] = "Password must be at least 8 characters";
            }
            if (!preg_match('/[A-Z]/', $password)) {
                $errors['password'] = "Password must contain at least one uppercase letter";
            }
            if (!preg_match('/[a-z]/', $password)) {
                $errors['password'] = "Password must contain at least one lowercase letter";
            }
            if (!preg_match('/[0-9]/', $password)) {
                $errors['password'] = "Password must contain at least one number";
            }
            if (!preg_match('/[^A-Za-z0-9]/', $password)) {
                $errors['password'] = "Password must contain at least one special character";
            }
        }
        
        // Check if email already exists in either user or freelancers table
        if (!isset($errors['email'])) {
            // Check user table
            $stmt_user = mysqli_prepare($conp, "SELECT user_id FROM user WHERE email = ?");
            mysqli_stmt_bind_param($stmt_user, 's', $email);
            mysqli_stmt_execute($stmt_user);
            mysqli_stmt_store_result($stmt_user);
            
            // Check freelancers table
            $stmt_freelancer = mysqli_prepare($conp, "SELECT freelancers_id FROM freelancers WHERE email = ?");
            mysqli_stmt_bind_param($stmt_freelancer, 's', $email);
            mysqli_stmt_execute($stmt_freelancer);
            mysqli_stmt_store_result($stmt_freelancer);
            
            if (mysqli_stmt_num_rows($stmt_user) > 0 || mysqli_stmt_num_rows($stmt_freelancer) > 0) {
                $errors['email'] = "Email already registered";
            }
            
            mysqli_stmt_close($stmt_user);
            mysqli_stmt_close($stmt_freelancer);
        }
        
        // Process profile picture
        $profile_pic = null;
        if (isset($_FILES['profile_pic']) && $_FILES['profile_pic']['error'] === UPLOAD_ERR_OK) {
            $upload_dir = "uploads/";
            if (!is_dir($upload_dir)) {
                mkdir($upload_dir, 0755, true);
            }
            $allowed_types = ['image/jpeg', 'image/png', 'image/gif'];

            $file_info = finfo_open(FILEINFO_MIME_TYPE);
            $mime = finfo_file($file_info, $_FILES['profile_pic']['tmp_name']);
            finfo_close($file_info);

            if (!in_array($mime, $allowed_types)) {
                $errors['profile_pic'] = "Only JPG, PNG, and GIF files are allowed";
            } elseif ($_FILES['profile_pic']['size'] > 3 * 1024 * 1024) {
                $errors['profile_pic'] = "File must be less than 2MB";
            } else {
                $ext = pathinfo($_FILES['profile_pic']['name'], PATHINFO_EXTENSION);
                $filename = uniqid() . '.' . $ext;
                $target_file = $upload_dir . $filename;
                
                if (move_uploaded_file($_FILES['profile_pic']['tmp_name'], $target_file)) {
                    $profile_pic = $target_file;
                } else {
                    $errors['profile_pic'] = "Failed to upload image";
                }
            }
        } else {
            $errors['profile_pic'] = "Profile picture is required";
        }
        
        // If no errors, proceed with registration
        if (empty($errors)) {
            $hashed_password = password_hash($password, PASSWORD_DEFAULT);
            $isAvailable = 1;

            // Escape inputs
            $escaped_name = mysqli_real_escape_string($conp, $name);
            $escaped_email = mysqli_real_escape_string($conp, $email);
            $escaped_phone = mysqli_real_escape_string($conp, $phone);

            $insert_sql = "INSERT INTO user (name, email, phone, password, profile_pic, isAvailable, create_at) VALUES (?, ?, ?, ?, ?, ?, ?)";
            $stmt = mysqli_prepare($conp, $insert_sql);
            if ($stmt === false) {
                throw new Exception("Prepare failed: " . mysqli_error($conp));  
            }
            mysqli_stmt_bind_param($stmt, 'sssssis', 
                                   $escaped_name,
                                   $escaped_email,
                                   $escaped_phone,
                                   $hashed_password,
                                   $profile_pic,
                                   $isAvailable,
                                   $created_at
                                   );

            if ( mysqli_stmt_execute($stmt) ) {
                $notification = 'Registration successful! You will be redirected to login page shortly';
                $notification_type = 'success';
                $notification_icon = 'fas fa-check-circle';
                header("Refresh: 3; url=login.php");
            } else {
                throw new Exception("Execute failed: " . mysqli_stmt_error($stmt));  
            }
        }
    } catch (Exception $e) {
        error_log("Registration Error: " . $e->getMessage());  
        $errors['system'] = "An error occurred. Please try again later.";

        // Clean up uploaded file if registration failed
        if (isset($target_file) && file_exists($target_file)) {
            unlink($target_file);
        }
    }
}
?>


<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>User Registration | Freelio</title>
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
        
        .register-container {
            width: 100%;
            max-width: 500px;
            animation: fadeIn 0.6s ease-out;
        }
        
        .register-card {
            background: rgba(255, 255, 255, 0.96);
            border-radius: 18px;
            box-shadow: 0 15px 40px rgba(9, 107, 104, 0.2);
            overflow: hidden;
            transition: all 0.4s cubic-bezier(0.25, 0.8, 0.25, 1);
            backdrop-filter: blur(6px);
            border: 1px solid rgba(255, 255, 255, 0.3);
        }
        
        .register-card:hover {
            transform: translateY(-5px);
            box-shadow: 0 20px 50px rgba(9, 107, 104, 0.3);
        }
        
        .register-header {
            background: linear-gradient(135deg, var(--primary), var(--accent));
            padding: 35px 30px;
            text-align: center;
            color: white;
            position: relative;
            overflow: hidden;
        }
        
        .register-header::before {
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
        
        .register-header h1 {
            font-size: 26px;
            margin-bottom: 8px;
            position: relative;
            font-weight: 700;
            letter-spacing: 0.5px;
        }
        
        .register-header p {
            opacity: 0.9;
            font-size: 15px;
            position: relative;
            font-weight: 400;
        }
        
        .register-body {
            padding: 35px;
        }
        
        .form-group {
            margin-bottom: 22px;
            position: relative;
        }
        
        .form-label {
            display: block;
            margin-bottom: 8px;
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
        
        textarea.form-input {
            padding: 14px 18px;
            min-height: 100px;
            resize: vertical;
        }
        
        select.form-input {
            padding: 14px 18px;
            appearance: none;
            background-image: url("data:image/svg+xml,%3csvg xmlns='http://www.w3.org/2000/svg' fill='none' viewBox='0 0 20 20'%3e%3cpath stroke='%23096B68' stroke-linecap='round' stroke-linejoin='round' stroke-width='1.5' d='M6 8l4 4 4-4'/%3e%3c/svg%3e");
            background-repeat: no-repeat;
            background-position: right 1rem center;
            background-size: 1.5em;
        }
        
        .file-input-wrapper {
            position: relative;
            overflow: hidden;
            display: inline-block;
            width: 100%;
        }
        
        .file-input-button {
            width: 100%;
            padding: 14px;
            border: 2px dashed #e0e0e0;
            border-radius: 12px;
            background-color: rgba(255, 255, 255, 0.8);
            color: var(--text-light);
            text-align: center;
            cursor: pointer;
            transition: all 0.3s ease;
        }
        
        .file-input-button:hover {
            border-color: var(--accent);
            background-color: white;
            color: var(--primary);
        }
        
        .file-input {
            position: absolute;
            left: 0;
            top: 0;
            opacity: 0;
            width: 100%;
            height: 100%;
            cursor: pointer;
        }
        
        .file-input-name {
            margin-top: 8px;
            font-size: 14px;
            color: var(--primary);
            display: none;
        }
        
        .btn-register {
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
        
        .btn-register:hover {
            transform: translateY(-3px);
            box-shadow: 0 10px 30px rgba(18, 153, 144, 0.4);
        }
        
        .btn-register:active {
            transform: translateY(1px);
        }
        
        .btn-register::before {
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
        
        .btn-register:hover::before {
            left: 100%;
        }
        
        .login-link {
            text-align: center;
            margin-top: 25px;
            color: var(--text-medium);
            font-size: 15px;
        }
        
        .login-link a {
            color: var(--primary);
            font-weight: 600;
            text-decoration: none;
            transition: all 0.3s ease;
            display: inline-flex;
            align-items: center;
        }
        
        .login-link a:hover {
            color: var(--accent);
            text-decoration: underline;
        }
        
        .login-link a i {
            margin-left: 8px;
            transition: transform 0.3s ease;
        }
        
        .login-link a:hover i {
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
        
        .password-requirements {
            margin-top: 8px;
            padding: 10px;
            background-color: var(--warning-bg);
            border-radius: 8px;
            color: var(--warning-text);
            font-size: 13px;
            border-left: 3px solid var(--warning-border);
        }
        
        .password-requirements ul {
            padding-left: 0;
            margin: 5px 0 0 0;
            list-style-type: none;
        }
        
        .password-requirements li {
            margin-bottom: 6px;
            display: flex;
            align-items: center;
        }
        
        .requirement-icon {
            margin-right: 8px;
            width: 18px;
            text-align: center;
        }
        
        .requirement-met {
            color: var(--success-text);
        }
        
        .requirement-not-met {
            color: var(--danger-text);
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
            .register-header {
                padding: 30px 20px;
            }
            
            .register-body {
                padding: 30px 20px;
            }
            
            .logo {
                width: 60px;
                height: 60px;
            }
            
            .register-header h1 {
                font-size: 24px;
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
    <?php if (isset($notification)): ?>
        <div class="notification">
            <div class="custom-alert alert-<?= $notification_type ?>">
                <i class="<?= $notification_icon ?> alert-icon"></i>
                <div class="alert-content">
                    <div class="alert-title">
                        <?= $notification_type === 'success' ? 'Success!' : ($notification_type === 'danger' ? 'Oops!' : 'Warning!') ?>
                    </div>
                    <div class="alert-message"><?= $notification ?></div>
                </div>
                <button class="alert-close" aria-label="Close">×</button>
            </div>
        </div>
    <?php endif; ?>

    <?php if (!empty($errors['system'])): ?>
        <div class="notification">
            <div class="custom-alert alert-danger">
                <i class="fas fa-exclamation-triangle alert-icon"></i>
                <div class="alert-content">
                    <div class="alert-title">Oops!</div>
                    <div class="alert-message"><?= htmlspecialchars($errors['system']) ?></div>
                </div>
                <button class="alert-close" aria-label="Close">×</button>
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
            <button class="alert-close" aria-label="Close">×</button>
        </div>
    </div>

    <div class="register-container">
        <div class="register-card">
            <div class="register-header">
                <div class="logo">
                    <i class="fas fa-user-plus"></i>
                </div>
                <h1>Join Our Community</h1>
                <p>Create your user account</p>
            </div>
            
            <div class="register-body">
                <form action="" method="POST" enctype="multipart/form-data" id="registrationForm">
                    <input type="hidden" name="submit" value="1">
                    
                    <div class="form-group">
                        <label class="form-label" for="name">Full Name</label>
                        <div class="input-wrapper">
                            <i class="fas fa-user input-icon"></i>
                            <input type="text" class="form-input <?= isset($errors['name']) ? 'is-invalid' : '' ?>" 
                                   name="name" id="name" value="<?= htmlspecialchars($_POST['name'] ?? '') ?>" placeholder="Emma Rosario" required>
                        </div>
                        <?php if (isset($errors['name'])): ?>
                            <div class="error">
                                <i class="fas fa-exclamation-circle"></i>
                                <?= htmlspecialchars($errors['name']) ?>
                            </div>
                        <?php endif; ?>
                    </div>
                    
                    <div class="form-group">
                        <label class="form-label" for="email">Email Address</label>
                        <div class="input-wrapper">
                            <i class="fas fa-envelope input-icon"></i>
                            <input type="email" class="form-input <?= isset($errors['email']) ? 'is-invalid' : '' ?>" 
                                   name="email" id="email" value="<?= htmlspecialchars($_POST['email'] ?? '') ?>" placeholder="your.email@example.com" required>
                        </div>
                        <?php if (isset($errors['email'])): ?>
                            <div class="error">
                                <i class="fas fa-exclamation-circle"></i>
                                <?= htmlspecialchars($errors['email']) ?>
                            </div>
                        <?php endif; ?>
                    </div>
                    
                    <div class="form-group">
                        <label class="form-label" for="password">Password</label>
                        <div class="input-wrapper">
                            <i class="fas fa-lock input-icon"></i>
                            <input type="password" class="form-input <?= isset($errors['password']) ? 'is-invalid' : '' ?>" 
                                   name="password" id="password" placeholder="••••••••" required>
                            <button type="button" class="password-toggle" id="togglePassword">
                                <i class="fas fa-eye"></i>
                            </button>
                        </div>
                        <?php if (isset($errors['password'])): ?>
                            <div class="error">
                                <i class="fas fa-exclamation-circle"></i>
                                <?= htmlspecialchars($errors['password']) ?>
                            </div>
                        <?php endif; ?>
                        <div class="password-requirements">
                            <strong>Password must contain:</strong>
                            <ul>
                                <li id="req-length">
                                    <span class="requirement-icon" id="length-icon">✗</span>
                                    <span>At least 8 characters</span>
                                </li>
                                <li id="req-upper">
                                    <span class="requirement-icon" id="upper-icon">✗</span>
                                    <span>At least 1 uppercase letter</span>
                                </li>
                                <li id="req-lower">
                                    <span class="requirement-icon" id="lower-icon">✗</span>
                                    <span>At least 1 lowercase letter</span>
                                </li>
                                <li id="req-number">
                                    <span class="requirement-icon" id="number-icon">✗</span>
                                    <span>At least 1 number</span>
                                </li>
                                <li id="req-special">
                                    <span class="requirement-icon" id="special-icon">✗</span>
                                    <span>At least 1 special character</span>
                                </li>
                            </ul>
                        </div>
                    </div>
                    
                    <div class="form-group">
                        <label class="form-label" for="phone">Phone Number</label>
                        <div class="input-wrapper">
                            <i class="fas fa-phone input-icon"></i>
                            <input type="text" class="form-input <?= isset($errors['phone']) ? 'is-invalid' : '' ?>" 
                                   name="phone" id="phone" value="<?= htmlspecialchars($_POST['phone'] ?? '') ?>" 
                                   placeholder="+1234567890" required>
                        </div>
                        <?php if (isset($errors['phone'])): ?>
                            <div class="error">
                                <i class="fas fa-exclamation-circle"></i>
                                <?= htmlspecialchars($errors['phone']) ?>
                            </div>
                        <?php endif; ?>
                        <small id="phone-help" class="text-muted" style="display: none; color: var(--danger-text);">Phone number must be 10-15 digits and may start with +</small>
                    </div>
                    
                    <div class="form-group">
                        <label class="form-label" for="profile_pic">Profile Picture</label>
                        <div class="file-input-wrapper">
                            <div class="file-input-button" id="fileInputLabel">
                                <i class="fas fa-cloud-upload-alt"></i> Choose a Image
                            </div>
                            <input type="file" class="file-input <?= isset($errors['profile_pic']) ? 'is-invalid' : '' ?>" 
                                   name="profile_pic" id="profile_pic" accept="image/*" required>
                            <div class="file-input-name" id="fileName"></div>
                        </div>
                        <?php if (isset($errors['profile_pic'])): ?>
                            <div class="error">
                                <i class="fas fa-exclamation-circle"></i>
                                <?= htmlspecialchars($errors['profile_pic']) ?>
                            </div>
                        <?php endif; ?>
                        <small class="text-muted" style="color: var(--text-light);">Max 2MB (JPG, PNG, GIF)</small>
                    </div>
                    
                    <button type="submit" class="btn-register" id="submitBtn">
                        <i class="fas fa-user-plus"></i> Register Now
                    </button>
                    
                    <div class="login-link">
                        Already have an account? <a href="login.php">Login here <i class="fas fa-arrow-right"></i></a>
                    </div>
                </form>
            </div>
        </div>
    </div>

    <script src="https://cdn.jsdelivr.net/npm/bootstrap@5.3.0/dist/js/bootstrap.bundle.min.js"></script>
    <script>
        // Password toggle functionality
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
        
        // File input display
        document.getElementById('profile_pic').addEventListener('change', function(e) {
            const fileName = e.target.files[0]?.name || 'No file selected';
            const fileLabel = document.getElementById('fileInputLabel');
            const fileNameDisplay = document.getElementById('fileName');
            
            fileLabel.innerHTML = `<i class="fas fa-check-circle"></i> ${fileName}`;
            fileLabel.style.color = 'var(--primary)';
            fileLabel.style.borderColor = 'var(--accent)';
            
            fileNameDisplay.textContent = fileName;
            fileNameDisplay.style.display = 'block';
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
        const registerBtn = document.querySelector('.btn-register');
        registerBtn.addEventListener('mousedown', function() {
            this.style.transform = 'translateY(1px)';
            this.style.boxShadow = '0 4px 15px rgba(9, 107, 104, 0.25)';
        });
        
        registerBtn.addEventListener('mouseup', function() {
            this.style.transform = 'translateY(-3px)';
            this.style.boxShadow = '0 10px 30px rgba(18, 153, 144, 0.4)';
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
        
        // Auto-close success notification after 5 seconds
        const successAlert = document.querySelector('.alert-success');
        if (successAlert) {
            setTimeout(() => {
                successAlert.style.animation = 'slideOut 0.5s ease-out forwards';
                setTimeout(() => {
                    successAlert.remove();
                }, 500);
            }, 5000);
        }
        
        // Check if background image loads, otherwise fallback
        document.addEventListener('DOMContentLoaded', function() {
            const bgImg = new Image();
            bgImg.src = '../src/logos.png';
            bgImg.onerror = function() {
                document.body.style.background = 'linear-gradient(135deg, var(--primary), var(--accent))';
            };
        });
        
        // Password validation in real-time
        passwordInput.addEventListener('input', function() {
            const password = this.value;
            
            // Check length
            const lengthValid = password.length >= 8;
            updateRequirement('length', lengthValid);
            
            // Check uppercase
            const upperValid = /[A-Z]/.test(password);
            updateRequirement('upper', upperValid);
            
            // Check lowercase
            const lowerValid = /[a-z]/.test(password);
            updateRequirement('lower', lowerValid);
            
            // Check number
            const numberValid = /[0-9]/.test(password);
            updateRequirement('number', numberValid);
            
            // Check special character
            const specialValid = /[^A-Za-z0-9]/.test(password);
            updateRequirement('special', specialValid);
        });
        
        function updateRequirement(type, isValid) {
            const element = document.getElementById(`req-${type}`);
            const icon = document.getElementById(`${type}-icon`);
            
            if (isValid) {
                element.classList.add('requirement-met');
                element.classList.remove('requirement-not-met');
                icon.textContent = '✓';
                icon.style.color = 'var(--success-text)';
            } else {
                element.classList.add('requirement-not-met');
                element.classList.remove('requirement-met');
                icon.textContent = '✗';
                icon.style.color = 'var(--danger-text)';
            }
        }
        
        // Phone number validation
        const phoneInput = document.getElementById('phone');
        const phoneHelp = document.getElementById('phone-help');
        
        phoneInput.addEventListener('input', function() {
            const phone = this.value;
            const isValid = /^\+?\d{10,15}$/.test(phone);
            
            if (phone && !isValid) {
                phoneHelp.style.display = 'block';
                this.style.borderColor = 'var(--danger-text)';
            } else {
                phoneHelp.style.display = 'none';
                this.style.borderColor = '#e0e0e0';
                if (this === document.activeElement) {
                    this.style.borderColor = 'var(--accent)';
                }
            }
        });
        
        // Show error notification
        function showError(message) {
            const errorNotification = document.getElementById('errorNotification');
            const errorMessage = document.getElementById('errorMessage');
            
            errorMessage.innerHTML = message;
            errorNotification.style.display = 'block';
            errorNotification.style.animation = 'slideIn 0.5s ease-out';
            
            // Auto-close after 5 seconds
            setTimeout(() => {
                errorNotification.style.animation = 'slideOut 0.5s ease-out forwards';
                setTimeout(() => {
                    errorNotification.style.display = 'none';
                }, 500);
            }, 5000);
            
            // Scroll to top to show the notification
            window.scrollTo({ top: 0, behavior: 'smooth' });
        }
        
        // Form validation before submission
        document.getElementById('registrationForm').addEventListener('submit', function(e) {
            const password = passwordInput.value;
            const phone = phoneInput.value;
            
            // Check password requirements
            const lengthValid = password.length >= 8;
            const upperValid = /[A-Z]/.test(password);
            const lowerValid = /[a-z]/.test(password);
            const numberValid = /[0-9]/.test(password);
            const specialValid = /[^A-Za-z0-9]/.test(password);
            
            if (!lengthValid || !upperValid || !lowerValid || !numberValid || !specialValid) {
                e.preventDefault();
                showError('Please make sure your password meets all the requirements:<br><br>' +
                         '• At least 8 characters<br>' +
                         '• At least 1 uppercase letter<br>' +
                         '• At least 1 lowercase letter<br>' +
                         '• At least 1 number<br>' +
                         '• At least 1 special character');
                return;
            }
            
            // Check phone number
            if (!/^\+?\d{10,15}$/.test(phone)) {
                e.preventDefault();
                showError('Please enter a valid phone number (10-15 digits, may start with +)');
                return;
            }
            
            // Check file upload
            const fileInput = document.getElementById('profile_pic');
            if (fileInput.files.length === 0) {
                e.preventDefault();
                showError('Please upload a profile picture');
                return;
            }
        });
    </script>
</body>
</html>