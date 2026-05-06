<?php
session_start();

// Check if user is logged in
if (!isset($_SESSION['user']['id'])) {
    header('Location: login.php');
    exit();
}

// Database connection
require_once '../connection.php';

// Check database connection
if (!$conp) {
    die("Database connection failed: " . mysqli_connect_error());
}

// Get user data from database
$user_id = $_SESSION['user']['id'];
$query = "SELECT * FROM user WHERE user_id = ? LIMIT 1";
$stmt = mysqli_prepare($conp, $query);
mysqli_stmt_bind_param($stmt, 'i', $user_id);
mysqli_stmt_execute($stmt);
$result = mysqli_stmt_get_result($stmt);
$user = mysqli_fetch_assoc($result);
mysqli_stmt_close($stmt);

if (!$user) {
    // User not found in database
    session_destroy();
    header('Location: login.php');
    exit();
}

// Handle form submission
$errors = [];
$success = false;

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    // Validate and sanitize input
    $name = trim($_POST['name'] ?? '');
    $email = trim($_POST['email'] ?? '');
    $phone = trim($_POST['phone'] ?? '');
    
    // Basic validation
    if (empty($name)) {
        $errors['name'] = 'Name is required';
    }
    
    if (empty($email)) {
        $errors['email'] = 'Email is required';
    } elseif (!filter_var($email, FILTER_VALIDATE_EMAIL)) {
        $errors['email'] = 'Invalid email format';
    }
    
    // Handle profile picture upload
    $profile_pic = $user['profile_pic']; // Keep existing if no new upload
    
    if (isset($_FILES['profile_pic']) && $_FILES['profile_pic']['error'] === UPLOAD_ERR_OK) {
        $upload_dir = '../Uploads/profile_pics/';
        if (!is_dir($upload_dir)) {
            mkdir($upload_dir, 0755, true);
        }
        
        $file_ext = pathinfo($_FILES['profile_pic']['name'], PATHINFO_EXTENSION);
        $allowed_ext = ['jpg', 'jpeg', 'png', 'gif'];
        $max_file_size = 2 * 1024 * 1024; // 2MB
        
        if ($_FILES['profile_pic']['size'] > $max_file_size) {
            $errors['profile_pic'] = 'File size exceeds 2MB limit';
        } elseif (in_array(strtolower($file_ext), $allowed_ext)) {
            $file_name = uniqid('profile_', true) . '.' . $file_ext;
            $file_path = $upload_dir . $file_name;
            
            if (move_uploaded_file($_FILES['profile_pic']['tmp_name'], $file_path)) {
                // Delete old profile picture if it's not the default
                if ($user['profile_pic'] && $user['profile_pic'] !== '../src/default-profile.png') {
                    @unlink($user['profile_pic']);
                }
                $profile_pic = $file_path;
            } else {
                $errors['profile_pic'] = 'Failed to upload profile picture';
            }
        } else {
            $errors['profile_pic'] = 'Only JPG, JPEG, PNG, GIF files are allowed';
        }
    }
    
    // Handle password change if provided
    $password = null;
    if (!empty($_POST['new_password'])) {
        if (strlen($_POST['new_password']) < 8) {
            $errors['new_password'] = 'Password must be at least 8 characters';
        } elseif ($_POST['new_password'] !== $_POST['confirm_password']) {
            $errors['confirm_password'] = 'Passwords do not match';
        } else {
            $password = password_hash($_POST['new_password'], PASSWORD_DEFAULT);
        }
    }
    
    // Update database if no errors
    if (empty($errors)) {
        if ($password) {
            $query = "UPDATE user SET name = ?, email = ?, phone = ?, profile_pic = ?, password = ? WHERE user_id = ?";
            $stmt = mysqli_prepare($conp, $query);
            mysqli_stmt_bind_param($stmt, 'sssssi', $name, $email, $phone, $profile_pic, $password, $user_id);
        } else {
            $query = "UPDATE user SET name = ?, email = ?, phone = ?, profile_pic = ? WHERE user_id = ?";
            $stmt = mysqli_prepare($conp, $query);
            mysqli_stmt_bind_param($stmt, 'ssssi', $name, $email, $phone, $profile_pic, $user_id);
        }
        
        if (mysqli_stmt_execute($stmt)) {
            // Update session data
            $_SESSION['name'] = $name;
            $_SESSION['profile_pic'] = $profile_pic;
            $_SESSION['user']['email'] = $email;
            $_SESSION['phone'] = $phone;
            
            $success = true;
            $user = array_merge($user, [
                'name' => $name,
                'email' => $email,
                'phone' => $phone,
                'profile_pic' => $profile_pic
            ]);
        } else {
            $errors['database'] = 'Failed to update profile. Please try again.';
        }
        mysqli_stmt_close($stmt);
    }
}

// Set default profile picture if empty
$profile_pic = $user['profile_pic'] ?? '';
if (empty($profile_pic)) {
    $profile_pic = '../src/default-profile.png';
}
?>
<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Profile Settings | Freelio</title>
    <link rel="icon" type="image/png" sizes="720*720" href="../src/logoo.png" />
    <link href="https://cdn.jsdelivr.net/npm/bootstrap@5.3.0/dist/css/bootstrap.min.css" rel="stylesheet">
    <link rel="stylesheet" href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/6.4.0/css/all.min.css">
    <link href="https://fonts.googleapis.com/css2?family=Poppins:wght@300;400;500;600;700&display=swap" rel="stylesheet">
    <link href="https://fonts.googleapis.com/css2?family=Montserrat:wght@400;500;600;700&display=swap" rel="stylesheet">
    <style>
        :root {
            --primary: #096B68;
            --primary-light: #E0F2F1;
            --accent: #129990;
            --accent-light: #B2DFDB;
            --light-bg: #F8FBFB;
            --soft-cyan: #90D1CA;
            --glow: #129990;
            --text-dark: #2D3748;
            --text-medium: #4A5568;
            --text-light: #718096;
            --shadow-light: rgba(9, 107, 104, 0.08);
            --shadow-medium: rgba(9, 107, 104, 0.12);
            --shadow-strong: rgba(9, 107, 104, 0.2);
            --success: #38A169;
            --warning: #DD6B20;
            --danger: #E53E3E;
            --info: #3182CE;
            --transition: all 0.3s cubic-bezier(0.25, 0.8, 0.25, 1);
        }
        
        body {
            font-family: 'Poppins', sans-serif;
            background-color: var(--light-bg);
            color: var(--text-dark);
            line-height: 1.6;
        }
        
        h1, h2, h3, h4, h5, h6 {
            font-family: 'Montserrat', sans-serif;
            font-weight: 600;
            color: var(--text-dark);
        }
        
        .dashboard-container {
            display: flex;
            min-height: 100vh;
        }
        
        .dashboard-sidebar {
            width: 280px;
            background-color: white;
            box-shadow: 4px 0 15px var(--shadow-light);
            padding: 30px 0;
            position: fixed;
            height: 100vh;
            z-index: 100;
            transition: var(--transition);
            border-right: 1px solid rgba(0, 0, 0, 0.03);
            display: flex;
            flex-direction: column;
        }
        
        .sidebar-header {
            text-align: center;
            margin-bottom: 40px;
            padding: 0 20px;
            transition: var(--transition);
        }
        
        .sidebar-header img {
            width: 90px;
            height: 90px;
            border-radius: 50%;
            object-fit: cover;
            border: 4px solid var(--soft-cyan);
            margin-bottom: 15px;
            transition: var(--transition);
            box-shadow: 0 4px 12px var(--shadow-light);
        }
        
        .sidebar-header h4 {
            font-weight: 700;
            color: var(--primary);
            margin-bottom: 5px;
            font-size: 1.2rem;
        }
        
        .sidebar-header p {
            color: var(--text-light);
            font-size: 0.85rem;
            font-weight: 500;
        }
        
        .sidebar-menu {
            list-style: none;
            padding: 0;
            margin: 0;
            flex-grow: 1;
        }
        
        .sidebar-menu li {
            margin-bottom: 5px;
        }
        
        .sidebar-menu a {
            display: flex;
            align-items: center;
            padding: 14px 25px;
            color: var(--text-medium);
            text-decoration: none;
            transition: var(--transition);
            font-weight: 500;
            font-size: 0.95rem;
            position: relative;
            border-radius: 0 8px 8px 0;
            margin: 0 10px;
        }
        
        .sidebar-menu a:hover {
            background-color: var(--primary-light);
            color: var(--primary);
            transform: translateX(5px);
        }
        
        .sidebar-menu a.active {
            background-color: var(--primary-light);
            color: var(--primary);
            font-weight: 600;
        }
        
        .sidebar-menu a i {
            margin-right: 12px;
            font-size: 1.1rem;
            width: 24px;
            text-align: center;
        }
        
        .sidebar-menu ul {
            list-style: none;
            padding: 0;
            margin: 0;
        }

        .sidebar-menu ul li {
            list-style: none;
        }

        .sidebar-menu ul li a::before {
            content: none !important;
        }
        
        .sidebar-footer {
            padding: 0 25px;
            margin-top: 30px;
        }
        
        .dashboard-content {
            flex: 1;
            margin-left: 280px;
            padding: 35px;
            background-color: var(--light-bg);
            min-height: 100vh;
        }
        
        .dashboard-header {
            display: flex;
            justify-content: space-between;
            align-items: center;
            margin-bottom: 35px;
            padding-bottom: 20px;
            border-bottom: 1px solid rgba(0, 0, 0, 0.05);
            background-color: white;
            padding: 20px 35px;
            margin: -35px -35px 35px -35px;
            box-shadow: 0 2px 8px var(--shadow-light);
            position: sticky;
            top: 0;
            z-index: 10;
        }
        
        .dashboard-header h2 {
            font-weight: 700;
            color: var(--primary);
            margin: 0;
            font-size: 1.8rem;
            position: relative;
            display: inline-block;
        }
        
        .dashboard-header h2::after {
            content: '';
            position: absolute;
            bottom: -10px;
            left: 0;
            width: 50px;
            height: 3px;
            background-color: var(--accent);
            border-radius: 3px;
        }
        
        .user-profile {
            display: flex;
            align-items: center;
            background-color: var(--light-bg);
            padding: 8px 15px;
            border-radius: 30px;
            box-shadow: 0 3px 10px var(--shadow-light);
            transition: var(--transition);
            cursor: pointer;
        }
        
        .user-profile:hover {
            transform: translateY(-2px);
            box-shadow: 0 5px 15px var(--shadow-medium);
        }
        
        .user-profile img {
            width: 42px;
            height: 42px;
            border-radius: 50%;
            object-fit: cover;
            margin-right: 12px;
            border: 2px solid var(--soft-cyan);
        }
        
        .user-profile span {
            font-weight: 500;
            color: var(--text-dark);
        }
        
        /* Profile Settings Specific Styles */
        .profile-settings-card {
            background-color: white;
            border-radius: 16px;
            padding: 30px;
            box-shadow: 0 5px 15px var(--shadow-light);
            margin-bottom: 35px;
            border: 1px solid rgba(0, 0, 0, 0.03);
        }
        
        .profile-picture-container {
            text-align: center;
            margin-bottom: 30px;
            position: relative;
        }
        
        .profile-picture {
            width: 150px;
            height: 150px;
            border-radius: 50%;
            object-fit: cover;
            border: 5px solid var(--soft-cyan);
            box-shadow: 0 8px 25px var(--shadow-medium);
            margin-bottom: 15px;
            transition: all 0.3s ease;
        }
        
        .profile-picture:hover {
            transform: scale(1.05);
            box-shadow: 0 12px 30px rgba(18, 153, 144, 0.3);
        }
        
        .profile-picture-upload {
            display: flex;
            flex-direction: column;
            align-items: center;
        }
        
        .profile-picture-upload label {
            cursor: pointer;
            background-color: var(--primary);
            color: white;
            padding: 10px 20px;
            border-radius: 8px;
            font-weight: 600;
            transition: var(--transition);
            margin-bottom: 10px;
            display: inline-flex;
            align-items: center;
        }
        
        .profile-picture-upload label:hover {
            background-color: var(--accent);
            transform: translateY(-2px);
        }
        
        .profile-picture-upload input[type="file"] {
            display: none;
        }
        
        .form-label {
            font-weight: 600;
            color: var(--text-dark);
            margin-bottom: 8px;
            display: flex;
            align-items: center;
        }
        
        .form-label .info-icon {
            margin-left: 8px;
            color: var(--text-light);
            cursor: help;
            font-size: 0.9rem;
        }
        
        .form-control {
            border: 1px solid rgba(0, 0, 0, 0.1);
            border-radius: 8px;
            padding: 12px 15px;
            transition: var(--transition);
        }
        
        .form-control:focus {
            border-color: var(--primary);
            box-shadow: 0 0 0 0.25rem rgba(9, 107, 104, 0.15);
        }
        
        .btn-custom {
            background-color: var(--primary);
            color: white;
            transition: var(--transition);
            padding: 12px 25px;
            border-radius: 8px;
            font-weight: 600;
            letter-spacing: 0.5px;
            border: none;
            box-shadow: 0 4px 15px rgba(9, 107, 104, 0.2);
        }
        
        .btn-custom:hover {
            background-color: var(--accent);
            transform: translateY(-3px);
            box-shadow: 0 8px 20px rgba(18, 153, 144, 0.3);
            color: white;
        }
        
        .btn-custom:active {
            transform: translateY(1px);
        }
        
        .btn-outline-primary {
            border: 1px solid var(--primary);
            color: var(--primary);
            background: transparent;
            transition: var(--transition);
            font-weight: 500;
        }
        
        .btn-outline-primary:hover {
            background-color: var(--primary);
            color: white;
            transform: translateY(-3px);
            box-shadow: 0 6px 15px rgba(9, 107, 104, 0.2);
        }
        
        .is-invalid {
            border-color: var(--danger);
        }
        
        .invalid-feedback {
            color: var(--danger);
            font-size: 0.85rem;
            margin-top: 5px;
            display: flex;
            align-items: center;
        }
        
        .invalid-feedback i {
            margin-right: 5px;
        }
        
        .alert {
            border-radius: 8px;
            padding: 15px 20px;
            margin-bottom: 25px;
            display: flex;
            align-items: center;
        }
        
        .alert i {
            margin-right: 10px;
            font-size: 1.2rem;
        }
        
        .alert-success {
            background-color: rgba(56, 161, 105, 0.1);
            border-color: rgba(56, 161, 105, 0.2);
            color: var(--success);
        }
        
        .alert-danger {
            background-color: rgba(229, 62, 62, 0.1);
            border-color: rgba(229, 62, 62, 0.2);
            color: var(--danger);
        }
        
        .password-toggle {
            position: relative;
        }

        .password-toggle .toggle-icon {
            position: absolute;
            right: 15px;
            top: 50%;
            transform: translateY(-50%);
            cursor: pointer;
            color: var(--text-light);
            transition: color 0.2s ease;
        }
        
        .password-toggle .toggle-icon:hover {
            color: var(--primary);
        }
        
        .password-strength {
            margin-top: 5px;
            height: 4px;
            background-color: #e9ecef;
            border-radius: 2px;
            overflow: hidden;
        }
        
        .password-strength-bar {
            height: 100%;
            width: 0;
            transition: width 0.3s ease;
        }
        
        .password-hint {
            font-size: 0.8rem;
            color: var(--text-light);
            margin-top: 5px;
        }
        
        /* Notification Badge */
        .notification-badge {
            position: absolute;
            top: -5px;
            right: -5px;
            background-color: var(--danger);
            color: white;
            border-radius: 50%;
            width: 20px;
            height: 20px;
            display: flex;
            align-items: center;
            justify-content: center;
            font-size: 0.7rem;
            font-weight: bold;
        }
        
        /* Responsive Adjustments */
        @media (max-width: 1200px) {
            .dashboard-sidebar {
                width: 250px;
            }
            
            .dashboard-content {
                margin-left: 250px;
                padding: 30px;
            }
        }
        
        @media (max-width: 992px) {
            .dashboard-header {
                padding: 20px 25px;
            }
            
            .profile-settings-card {
                padding: 25px;
            }
        }
        
        @media (max-width: 768px) {
            .dashboard-sidebar {
                transform: translateX(-100%);
                width: 280px;
            }
            
            .dashboard-sidebar.active {
                transform: translateX(0);
            }
            
            .dashboard-content {
                margin-left: 0;
                padding: 20px;
            }
            
            .dashboard-header {
                padding: 15px 20px;
                margin: -20px -20px 20px -20px;
            }
            
            .user-profile {
                display: none;
            }
            
            .mobile-menu-toggle {
                display: flex !important;
                align-items: center;
                justify-content: center;
                width: 45px;
                height: 45px;
                border-radius: 50%;
                background-color: white;
                box-shadow: 0 3px 10px var(--shadow-light);
                font-size: 1.3rem;
                color: var(--primary);
                cursor: pointer;
                transition: var(--transition);
            }
            
            .mobile-menu-toggle:hover {
                background-color: var(--primary);
                color: white;
            }
            
            .profile-settings-card {
                padding: 20px;
            }
            
            .profile-picture {
                width: 120px;
                height: 120px;
            }
        }
        
        .sidebar-overlay {
            position: fixed;
            top: 0;
            left: 0;
            width: 100%;
            height: 100%;
            background-color: rgba(0, 0, 0, 0.5);
            z-index: 99;
            display: none;
            backdrop-filter: blur(3px);
        }
        
        .sidebar-overlay.active {
            display: block;
            animation: fadeIn 0.3s ease;
        }
        
        @keyframes fadeIn {
            from { opacity: 0; }
            to { opacity: 1; }
        }
        
        /* Tooltip styles */
        .tooltip-container {
            position: relative;
            display: inline-block;
        }
        
        .tooltip {
            visibility: hidden;
            width: 200px;
            background-color: var(--text-dark);
            color: white;
            text-align: center;
            border-radius: 6px;
            padding: 8px;
            position: absolute;
            z-index: 1;
            bottom: 125%;
            left: 50%;
            transform: translateX(-50%);
            opacity: 0;
            transition: opacity 0.3s;
            font-size: 0.85rem;
            font-weight: normal;
        }
        
        .tooltip::after {
            content: "";
            position: absolute;
            top: 100%;
            left: 50%;
            margin-left: -5px;
            border-width: 5px;
            border-style: solid;
            border-color: var(--text-dark) transparent transparent transparent;
        }
        
        .tooltip-container:hover .tooltip {
            visibility: visible;
            opacity: 1;
        }
        
        /* Loading indicator */
        .loading-indicator {
            display: none;
            margin-left: 10px;
        }
        
        .btn-loading .loading-indicator {
            display: inline-block;
            animation: spin 1s linear infinite;
        }
        
        @keyframes spin {
            0% { transform: rotate(0deg); }
            100% { transform: rotate(360deg); }
        }
        
        /* Animations */
        .animate {
            opacity: 0;
            transform: translateY(20px);
            animation: fadeInUp 0.6s ease forwards;
        }
        
        @keyframes fadeInUp {
            from {
                opacity: 0;
                transform: translateY(20px);
            }
            to {
                opacity: 1;
                transform: translateY(0);
            }
        }
        
        /* File upload preview */
        .file-upload-preview {
            margin-top: 10px;
            font-size: 0.85rem;
            color: var(--text-light);
            display: flex;
            align-items: center;
        }
        
        .file-upload-preview i {
            margin-right: 5px;
        }
    </style>
</head>
<body>
    <div class="dashboard-container">
        <div class="sidebar-overlay"></div>
        
        <aside class="dashboard-sidebar">
            <div class="sidebar-header">
                <img src="<?= htmlspecialchars($profile_pic) ?>" alt="Client Profile" onerror="this.src='../src/default-profile.png'">
                <h4><?= htmlspecialchars($user['name']) ?></h4>
                <p><?= htmlspecialchars($user['email']) ?></p>
            </div>
            
            <nav class="sidebar-menu">
                <ul>
                    <li><a href="dashboard.php"><i class="fas fa-home"></i> Dashboard</a></li>
                    <li><a href="#"><i class="fas fa-briefcase"></i> My Projects</a></li>
                    <li><a href="#"><i class="fas fa-envelope"></i> Messages <span class="notification-badge">3</span></a></li>
                    <li><a href="#"><i class="fas fa-users"></i> Find Freelancers</a></li>
                    <li><a href="#"><i class="fas fa-credit-card"></i> Payments</a></li>
                    <li><a href="userprofilemanage.php" class="active"><i class="fas fa-cog"></i> Settings</a></li>
                </ul>
            </nav>
            
            <div class="sidebar-footer">
                <a href="logout.php" class="btn btn-outline-primary w-100"><i class="fas fa-sign-out-alt"></i> Logout</a>
            </div>
        </aside>
        
        <main class="dashboard-content">
            <header class="dashboard-header">
                <h2>Profile Settings</h2>
                <div class="user-profile d-none d-md-flex">
                    <img src="<?= htmlspecialchars($profile_pic) ?>" alt="Profile" onerror="this.src='../src/default-profile.png'">
                    <span><?= htmlspecialchars($user['name']) ?></span>
                </div>
                <div class="mobile-menu-toggle d-md-none">
                    <i class="fas fa-bars"></i>
                </div>
            </header>
            
            <?php if ($success): ?>
                <div class="alert alert-success animate">
                    <i class="fas fa-check-circle"></i> Your profile has been updated successfully!
                </div>
            <?php endif; ?>
            <?php if (isset($errors['database'])): ?>
                <div class="alert alert-danger animate">
                    <i class="fas fa-exclamation-circle"></i> <?= htmlspecialchars($errors['database']) ?>
                </div>
            <?php endif; ?>
            
            <div class="profile-settings-card animate" style="animation-delay: 0.1s">
                <form method="POST" enctype="multipart/form-data" id="profileForm">
                    <div class="profile-picture-container">
                        <img src="<?= htmlspecialchars($profile_pic) ?>" alt="Profile Picture" class="profile-picture" onerror="this.src='../src/default-profile.png'">
                        
                        <div class="profile-picture-upload">
                            <label for="profile-pic-upload">
                                <i class="fas fa-camera me-2"></i>Change Photo
                            </label>
                            <input type="file" id="profile-pic-upload" name="profile_pic" accept="image/*">
                            <div id="file-upload-preview" class="file-upload-preview" style="display: none;">
                                <i class="fas fa-file-image"></i>
                                <span></span>
                            </div>
                            <small class="text-muted">JPG, PNG or GIF (Max 2MB)</small>
                            <?php if (isset($errors['profile_pic'])): ?>
                                <div class="invalid-feedback d-block">
                                    <i class="fas fa-exclamation-circle"></i> <?= htmlspecialchars($errors['profile_pic']) ?>
                                </div>
                            <?php endif; ?>
                        </div>
                    </div>
                    
                    <div class="row mb-4">
                        <div class="col-md-6 mb-3">
                            <label for="name" class="form-label">
                                Full Name
                                <div class="tooltip-container">
                                    <i class="fas fa-info-circle info-icon"></i>
                                    <span class="tooltip">Your full name as you want it displayed to others</span>
                                </div>
                            </label>
                            <input type="text" class="form-control <?= isset($errors['name']) ? 'is-invalid' : '' ?>" id="name" name="name" value="<?= htmlspecialchars($user['name']) ?>" required>
                            <?php if (isset($errors['name'])): ?>
                                <div class="invalid-feedback">
                                    <i class="fas fa-exclamation-circle"></i> <?= htmlspecialchars($errors['name']) ?>
                                </div>
                            <?php endif; ?>
                        </div>
                        
                        <div class="col-md-6 mb-3">
                            <label for="email" class="form-label">
                                Email Address
                                <div class="tooltip-container">
                                    <i class="fas fa-info-circle info-icon"></i>
                                    <span class="tooltip">This will be used for account notifications</span>
                                </div>
                            </label>
                            <input type="email" class="form-control <?= isset($errors['email']) ? 'is-invalid' : '' ?>" id="email" name="email" value="<?= htmlspecialchars($user['email']) ?>" required>
                            <?php if (isset($errors['email'])): ?>
                                <div class="invalid-feedback">
                                    <i class="fas fa-exclamation-circle"></i> <?= htmlspecialchars($errors['email']) ?>
                                </div>
                            <?php endif; ?>
                        </div>
                    </div>
                    
                    <div class="row mb-4">
                        <div class="col-md-6 mb-3">
                            <label for="phone" class="form-label">
                                Phone Number
                                <div class="tooltip-container">
                                    <i class="fas fa-info-circle info-icon"></i>
                                    <span class="tooltip">Optional - used for important notifications</span>
                                </div>
                            </label>
                            <input type="tel" class="form-control" id="phone" name="phone" value="<?= htmlspecialchars($user['phone'] ?? '') ?>">
                        </div>
                    </div>
                    
                    <hr class="my-4">
                    
                    <h5 class="mb-4">Change Password</h5>
                    
                    <div class="row mb-4">
                        <div class="col-md-6 mb-3">
                            <label for="new_password" class="form-label">New Password</label>
                            <div class="password-toggle">
                                <input type="password" class="form-control <?= isset($errors['new_password']) ? 'is-invalid' : '' ?>" id="new_password" name="new_password" oninput="checkPasswordStrength(this.value)">
                                <i class="fas fa-eye toggle-icon" onclick="togglePassword('new_password')"></i>
                                <?php if (isset($errors['new_password'])): ?>
                                    <div class="invalid-feedback">
                                        <i class="fas fa-exclamation-circle"></i> <?= htmlspecialchars($errors['new_password']) ?>
                                    </div>
                                <?php endif; ?>
                            </div>
                            <div class="password-strength mt-2">
                                <div class="password-strength-bar" id="password-strength-bar"></div>
                            </div>
                            <div class="password-hint">
                                <small>Use at least 8 characters with a mix of letters, numbers & symbols</small>
                            </div>
                        </div>
                        
                        <div class="col-md-6 mb-3">
                            <label for="confirm_password" class="form-label">Confirm Password</label>
                            <div class="password-toggle">
                                <input type="password" class="form-control <?= isset($errors['confirm_password']) ? 'is-invalid' : '' ?>" id="confirm_password" name="confirm_password">
                                <i class="fas fa-eye toggle-icon" onclick="togglePassword('confirm_password')"></i>
                                <?php if (isset($errors['confirm_password'])): ?>
                                    <div class="invalid-feedback">
                                        <i class="fas fa-exclamation-circle"></i> <?= htmlspecialchars($errors['confirm_password']) ?>
                                    </div>
                                <?php endif; ?>
                            </div>
                        </div>
                    </div>
                    
                    <div class="d-flex justify-content-end">
                        <button type="submit" class="btn btn-custom" id="submitBtn">
                            <i class="fas fa-save me-2"></i> Save Changes
                            <i class="fas fa-spinner loading-indicator"></i>
                        </button>
                    </div>
                </form>
            </div>
        </main>
    </div>

    <script src="https://cdn.jsdelivr.net/npm/bootstrap@5.3.0/dist/js/bootstrap.bundle.min.js"></script>
    <script>
        document.addEventListener('DOMContentLoaded', function() {
            // Mobile Menu Toggle
            const menuToggle = document.querySelector('.mobile-menu-toggle');
            const sidebar = document.querySelector('.dashboard-sidebar');
            const overlay = document.querySelector('.sidebar-overlay');
            
            if (menuToggle && sidebar && overlay) {
                menuToggle.addEventListener('click', function() {
                    sidebar.classList.toggle('active');
                    overlay.classList.toggle('active');
                });
                
                overlay.addEventListener('click', function() {
                    sidebar.classList.remove('active');
                    overlay.classList.remove('active');
                });
            }
            
            // Preview profile picture when selected
            const profilePicInput = document.getElementById('profile-pic-upload');
            const profilePic = document.querySelector('.profile-picture');
            const fileUploadPreview = document.getElementById('file-upload-preview');
            
            if (profilePicInput && profilePic) {
                profilePicInput.addEventListener('change', function(e) {
                    const file = e.target.files[0];
                    if (file) {
                        // Show file name
                        fileUploadPreview.style.display = 'flex';
                        fileUploadPreview.querySelector('span').textContent = file.name;
                        
                        // Preview image
                        const reader = new FileReader();
                        reader.onload = function(event) {
                            profilePic.src = event.target.result;
                        }
                        reader.readAsDataURL(file);
                    } else {
                        fileUploadPreview.style.display = 'none';
                    }
                });
            }
            
            // Form submission loading state
            const form = document.getElementById('profileForm');
            const submitBtn = document.getElementById('submitBtn');
            
            if (form && submitBtn) {
                form.addEventListener('submit', function() {
                    submitBtn.classList.add('btn-loading');
                    submitBtn.disabled = true;
                });
            }
        });
        
        function togglePassword(fieldId) {
            const field = document.getElementById(fieldId);
            const icon = field.nextElementSibling;
            
            if (field.type === 'password') {
                field.type = 'text';
                icon.classList.remove('fa-eye');
                icon.classList.add('fa-eye-slash');
            } else {
                field.type = 'password';
                icon.classList.remove('fa-eye-slash');
                icon.classList.add('fa-eye');
            }
        }
        
        function checkPasswordStrength(password) {
            const strengthBar = document.getElementById('password-strength-bar');
            let strength = 0;
            
            // Check length
            if (password.length >= 8) strength += 1;
            if (password.length >= 12) strength += 1;
            
            // Check for mixed case
            if (password.match(/([a-z].*[A-Z])|([A-Z].*[a-z])/)) strength += 1;
            
            // Check for numbers
            if (password.match(/[0-9]/)) strength += 1;
            
            // Check for special chars
            if (password.match(/[^a-zA-Z0-9]/)) strength += 1;
            
            // Update strength bar
            switch(strength) {
                case 0:
                    strengthBar.style.width = '0%';
                    strengthBar.style.backgroundColor = '#e9ecef';
                    break;
                case 1:
                    strengthBar.style.width = '20%';
                    strengthBar.style.backgroundColor = '#E53E3E'; // red
                    break;
                case 2:
                    strengthBar.style.width = '40%';
                    strengthBar.style.backgroundColor = '#DD6B20'; // orange
                    break;
                case 3:
                    strengthBar.style.width = '60%';
                    strengthBar.style.backgroundColor = '#3182CE'; // blue
                    break;
                case 4:
                    strengthBar.style.width = '80%';
                    strengthBar.style.backgroundColor = '#38A169'; // green
                    break;
                case 5:
                    strengthBar.style.width = '100%';
                    strengthBar.style.backgroundColor = '#096B68'; // primary
                    break;
            }
        }
        
        // Show tooltips on mobile by adding a click event
        document.querySelectorAll('.tooltip-container').forEach(container => {
            container.addEventListener('click', function(e) {
                if (window.innerWidth <= 768) {
                    const tooltip = this.querySelector('.tooltip');
                    tooltip.style.visibility = tooltip.style.visibility === 'visible' ? 'hidden' : 'visible';
                    tooltip.style.opacity = tooltip.style.opacity === '1' ? '0' : '1';
                }
            });
        });
    </script>
</body>
</html>