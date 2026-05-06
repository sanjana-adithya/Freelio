<?php
session_start();

// Check if user is logged in
if (!isset($_SESSION['user'])) {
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
$user_id = $_SESSION['user']['user_id'];
$query = "SELECT * FROM freelancers WHERE freelancers_id = ? LIMIT 1";
$stmt = mysqli_prepare($conp, $query);
mysqli_stmt_bind_param($stmt, 'i', $user_id);
mysqli_stmt_execute($stmt);
$result = mysqli_stmt_get_result($stmt);
$user = mysqli_fetch_assoc($result);
mysqli_stmt_close($stmt);

if (!$user) {
    // user not found in database
    session_destroy();
    header('Location: login.php');
    exit();
}

// Get unread messages count
$unread_count = 0;
if ($user_id) {
    $query = "SELECT COUNT(*) as unread_count FROM messages 
              WHERE receiver_id = ? AND message_status = 'unread'";
    $stmt = mysqli_prepare($conp, $query);
    
    if ($stmt) {
        mysqli_stmt_bind_param($stmt, 'i', $user_id);
        mysqli_stmt_execute($stmt);
        $result = mysqli_stmt_get_result($stmt);
        
        if ($result && $row = mysqli_fetch_assoc($result)) {
            $unread_count = $row['unread_count'];
        }
        mysqli_stmt_close($stmt);
    }
}

// Handle form submission
$errors = [];
$success = false;

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    // Validate and sanitize input
    $name = trim($_POST['name'] ?? '');
    $email = trim($_POST['email'] ?? '');
    $phone = trim($_POST['phone'] ?? '');
    $bio = trim($_POST['bio'] ?? '');
    $isAvailable = isset($_POST['isAvailable']) ? 1 : 0;
    
    // Basic validation
    if (empty($name)) {
        $errors['name'] = 'Name is required';
    } elseif (strlen($name) > 100) {
        $errors['name'] = 'Name must be less than 100 characters';
    }
    
    if (empty($email)) {
        $errors['email'] = 'Email is required';
    } elseif (!filter_var($email, FILTER_VALIDATE_EMAIL)) {
        $errors['email'] = 'Invalid email format';
    } elseif (strlen($email) > 100) {
        $errors['email'] = 'Email must be less than 100 characters';
    } else {
        // Check if email already exists (excluding current freelancer)
        $query = "SELECT freelancers_id FROM freelancers WHERE email = ? AND freelancers_id != ? LIMIT 1";
        $stmt = mysqli_prepare($conp, $query);
        mysqli_stmt_bind_param($stmt, 'si', $email, $user_id);
        mysqli_stmt_execute($stmt);
        mysqli_stmt_store_result($stmt);
        
        if (mysqli_stmt_num_rows($stmt) > 0) {
            $errors['email'] = 'Email already exists';
        }
        mysqli_stmt_close($stmt);
    }
    
    // Phone validation
    if (!empty($phone)) {
        $phone = preg_replace('/[^0-9]/', '', $phone);
        if (strlen($phone) < 10 || strlen($phone) > 15) {
            $errors['phone'] = 'Phone number must be between 10-15 digits';
        }
    }
    
    // Bio validation
    if (strlen($bio) > 500) {
        $errors['bio'] = 'Bio must be less than 500 characters';
    }
    
    // Handle profile picture upload
    $profile_pic = $user['profile_pic']; // Keep existing if no new upload
    
    if (isset($_FILES['profile_pic']) && $_FILES['profile_pic']['error'] === UPLOAD_ERR_OK) {
        $upload_dir = 'Uploads/';
        if (!is_dir($upload_dir)) {
            mkdir($upload_dir, 0755, true);
        }
        
        $file_ext = strtolower(pathinfo($_FILES['profile_pic']['name'], PATHINFO_EXTENSION));
        $allowed_ext = ['jpg', 'jpeg', 'png', 'gif'];
        
        if (!in_array($file_ext, $allowed_ext)) {
            $errors['profile_pic'] = 'Invalid file type. Only JPG, JPEG, PNG, GIF are allowed.';
        } elseif ($_FILES['profile_pic']['size'] > 5242880 ) { // 5MB
            $errors['profile_pic'] = 'File size must be less than 5MB';
        } else {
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
        }
    } elseif (isset($_FILES['profile_pic']) && $_FILES['profile_pic']['error'] !== UPLOAD_ERR_NO_FILE) {
        $errors['profile_pic'] = 'Error uploading file';
    }
    
    // Handle password change if provided
    $password = null;
    if (!empty($_POST['new_password'])) {
        if (strlen($_POST['new_password']) < 8) {
            $errors['new_password'] = 'Password must be at least 8 characters';
        } elseif (!preg_match('/[A-Z]/', $_POST['new_password'])) {
            $errors['new_password'] = 'Password must contain at least one uppercase letter';
        } elseif (!preg_match('/[a-z]/', $_POST['new_password'])) {
            $errors['new_password'] = 'Password must contain at least one lowercase letter';
        } elseif (!preg_match('/[0-9]/', $_POST['new_password'])) {
            $errors['new_password'] = 'Password must contain at least one number';
        } elseif (!preg_match('/[^A-Za-z0-9]/', $_POST['new_password'])) {
            $errors['new_password'] = 'Password must contain at least one special character';
        } elseif ($_POST['new_password'] !== $_POST['confirm_password']) {
            $errors['confirm_password'] = 'Passwords do not match';
        } else {
            $password = password_hash($_POST['new_password'], PASSWORD_DEFAULT);
        }
    }
    
    // Update database if no errors
    if (empty($errors)) {
        if ($password) {
            $query = "UPDATE freelancers SET name = ?, email = ?, phone = ?, profile_pic = ?, bio = ?, isAvailable = ?, password = ? WHERE freelancers_id = ?";
            $stmt = mysqli_prepare($conp, $query);
            mysqli_stmt_bind_param($stmt, 'sssssisi', $name, $email, $phone, $profile_pic, $bio, $isAvailable, $password, $user_id);
        } else {
            $query = "UPDATE freelancers SET name = ?, email = ?, phone = ?, profile_pic = ?, bio = ?, isAvailable = ? WHERE freelancers_id = ?";
            $stmt = mysqli_prepare($conp, $query);
            mysqli_stmt_bind_param($stmt, 'sssssii', $name, $email, $phone, $profile_pic, $bio, $isAvailable, $user_id);
        }
        
        if (mysqli_stmt_execute($stmt)) {
            // Update session data
            $_SESSION['user']['name'] = $name;
            $_SESSION['user']['email'] = $email;
            $_SESSION['user']['profile_pic'] = $profile_pic;
            $_SESSION['user']['phone'] = $phone;
            $_SESSION['user']['bio'] = $bio;
            $_SESSION['user']['isAvailable'] = $isAvailable;
            
            $success = true;
            $user = array_merge($user, [
                'name' => $name,
                'email' => $email,
                'phone' => $phone,
                'profile_pic' => $profile_pic,
                'bio' => $bio,
                'isAvailable' => $isAvailable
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
        /* Reuse the same CSS variables from dashboard */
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
        }
        
        .profile-picture {
            width: 150px;
            height: 150px;
            border-radius: 50%;
            object-fit: cover;
            border: 5px solid var(--soft-cyan);
            box-shadow: 0 8px 25px var(--shadow-medium);
            margin-bottom: 15px;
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
        }
        
        .form-control {
            border: 1px solid rgba(0, 0, 0, 0.1);
            border-radius: 8px;
            padding: 12px 15px;
            transition: var(--transition);
        }
        
        .form-control:focus {
            border-color: var(--primary);
            box-shadow: 0 0 0 0.25rem rgba(9, 107, 104, 0.25);
        }
        
        .form-textarea {
            min-height: 120px;
            resize: vertical;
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
            box-shadow: 0 6px 20px rgba(9, 107, 104, 0.3);
        }
        
        .btn-custom:hover {
            background-color: var(--accent);
            transform: translateY(-3px);
            box-shadow: 0 12px 25px rgba(18, 153, 144, 0.45);
            color: white;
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
        }
        
        .alert {
            border-radius: 8px;
            padding: 15px 20px;
            margin-bottom: 25px;
        }
        
        .alert-success {
            background-color: rgba(56, 161, 105, 0.15);
            border-color: rgba(56, 161, 105, 0.3);
            color: var(--success);
        }
        
        .alert-danger {
            background-color: rgba(229, 62, 62, 0.15);
            border-color: rgba(229, 62, 62, 0.3);
            color: var(--danger);
        }
        
        .password-toggle {
            position: relative;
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
            animation: pulse 2s infinite;
        }
        
        .password-toggle .toggle-icon {
            position: absolute;
            right: 15px;
            top: 50%;
            transform: translateY(-50%);
            cursor: pointer;
            color: var(--text-light);
        }
        
        /* Phone number input notification */
        .phone-notification {
            position: fixed;
            top: 20px;
            right: 20px;
            background-color: var(--danger);
            color: white;
            padding: 10px 20px;
            border-radius: 8px;
            box-shadow: 0 4px 12px rgba(0, 0, 0, 0.15);
            z-index: 1050;
            display: none;
            animation: slideIn 0.3s ease-out;
        }
        
        /* Availability Toggle */
        .availability-toggle {
            display: flex;
            align-items: center;
            gap: 10px;
            margin-top: 10px;
        }
        
        .toggle-switch {
            position: relative;
            display: inline-block;
            width: 50px;
            height: 24px;
        }
        
        .toggle-switch input {
            opacity: 0;
            width: 0;
            height: 0;
        }
        
        .toggle-slider {
            position: absolute;
            cursor: pointer;
            top: 0;
            left: 0;
            right: 0;
            bottom: 0;
            background-color: #ccc;
            transition: .4s;
            border-radius: 24px;
        }
        
        .toggle-slider:before {
            position: absolute;
            content: "";
            height: 16px;
            width: 16px;
            left: 4px;
            bottom: 4px;
            background-color: white;
            transition: .4s;
            border-radius: 50%;
        }
        
        input:checked + .toggle-slider {
            background-color: var(--success);
        }
        
        input:checked + .toggle-slider:before {
            transform: translateX(26px);
        }
        
        .availability-label {
            font-size: 0.9rem;
            color: var(--text-medium);
            font-weight: 500;
        }
        
        .availability-status {
            font-size: 0.85rem;
            padding: 4px 10px;
            border-radius: 20px;
            font-weight: 600;
        }
        
        .status-available {
            background-color: #D4EDDA;
            color: #155724;
        }
        
        .status-unavailable {
            background-color: #FFF3CD;
            color: #856404;
        }
        
        @keyframes slideIn {
            from { transform: translateX(100%); opacity: 0; }
            to { transform: translateX(0); opacity: 1; }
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
            
            .phone-notification {
                top: 10px;
                right: 10px;
                max-width: 80%;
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
        
        /* Password strength indicator */
        .password-strength {
            margin-top: 5px;
            height: 5px;
            background-color: #e9ecef;
            border-radius: 3px;
            overflow: hidden;
        }
        
        .password-strength-bar {
            height: 100%;
            width: 0;
            transition: width 0.3s ease;
        }
        
        .password-requirements {
            margin-top: 5px;
            font-size: 0.8rem;
            color: var(--text-light);
        }
        
        .password-requirements ul {
            padding-left: 20px;
            margin-bottom: 0;
        }
        
        .password-requirements li {
            margin-bottom: 3px;
        }
        
        .password-requirements .valid {
            color: var(--success);
        }
        
        .password-requirements .invalid {
            color: var(--danger);
        }
        
        @keyframes pulse {
            0% { transform: scale(1); }
            50% { transform: scale(1.1); }
            100% { transform: scale(1); }
        }
    </style>
</head>
<body>
    <div class="dashboard-container">
        <div class="sidebar-overlay"></div>
        
        <aside class="dashboard-sidebar">
            <div class="sidebar-header">
                <img src="<?= htmlspecialchars($profile_pic) ?>" alt="user Profile" onerror="this.src='../src/default-profile.png'">
                <h4><?= htmlspecialchars($user['name']) ?></h4>
                <div class="availability-toggle">
                    <div class="availability-status status-<?= $user['isAvailable'] ? 'available' : 'unavailable' ?>">
                        <?= $user['isAvailable'] ? 'Available' : 'Unavailable' ?>
                    </div>
                </div>
            </div>
            
            <nav class="sidebar-menu">
                <ul>
                    <li><a href="dashboard.php"><i class="fas fa-home"></i> Dashboard</a></li>
                    <li><a href="projects.php"><i class="fas fa-briefcase"></i> My Projects</a></li>
                    <li><a href="messages.php"><i class="fas fa-envelope"></i> Messages 
                        <?php if ($unread_count > 0): ?>
                            <span class="notification-badge"><?= $unread_count ?></span>
                        <?php endif; ?>
                    </a></li>
                    <li><a href="#"><i class="fas fa-chart-line"></i> Earnings</a></li>
                    <li><a href="#"><i class="fas fa-file-invoice-dollar"></i> Invoices</a></li>
                    <li><a href="fprofilemanage.php" class="active"><i class="fas fa-cog"></i> Settings</a></li>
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
                <div class="alert alert-success">
                    <i class="fas fa-check-circle me-2"></i> Your profile has been updated successfully!
                </div>
            <?php endif; ?>
            <?php if (isset($errors['database'])): ?>
                <div class="alert alert-danger">
                    <i class="fas fa-exclamation-circle me-2"></i> <?= htmlspecialchars($errors['database']) ?>
                </div>
            <?php endif; ?>
            
            <div class="profile-settings-card">
                <form method="POST" enctype="multipart/form-data">
                    <div class="profile-picture-container">
                        <img src="<?= htmlspecialchars($profile_pic) ?>" alt="Profile Picture" class="profile-picture" onerror="this.src='../src/default-profile.png'">
                        
                        <div class="profile-picture-upload">
                            <label for="profile-pic-upload">
                                <i class="fas fa-camera me-2"></i>Change Photo
                            </label>
                            <input type="file" id="profile-pic-upload" name="profile_pic" accept="image/*">
                            <small class="text-muted">JPG, PNG or GIF (Max 5MB)</small>
                            <?php if (isset($errors['profile_pic'])): ?>
                                <div class="invalid-feedback d-block"><?= htmlspecialchars($errors['profile_pic']) ?></div>
                            <?php endif; ?>
                        </div>
                    </div>
                    
                    <div class="row mb-4">
                        <div class="col-md-6 mb-3">
                            <label for="name" class="form-label">Full Name</label>
                            <input type="text" class="form-control <?= isset($errors['name']) ? 'is-invalid' : '' ?>" id="name" name="name" value="<?= htmlspecialchars($user['name']) ?>">
                            <?php if (isset($errors['name'])): ?>
                                <div class="invalid-feedback"><?= htmlspecialchars($errors['name']) ?></div>
                            <?php endif; ?>
                        </div>
                        
                        <div class="col-md-6 mb-3">
                            <label for="email" class="form-label">Email Address</label>
                            <input type="email" class="form-control <?= isset($errors['email']) ? 'is-invalid' : '' ?>" id="email" name="email" value="<?= htmlspecialchars($user['email']) ?>" readonly>
                            <?php if (isset($errors['email'])): ?>
                                <div class="invalid-feedback"><?= htmlspecialchars($errors['email']) ?></div>
                            <?php endif; ?>
                        </div>
                    </div>
                    
                    <div class="row mb-4">
                        <div class="col-md-6 mb-3">
                            <label for="phone" class="form-label">Phone Number</label>
                            <input type="tel" class="form-control <?= isset($errors['phone']) ? 'is-invalid' : '' ?>" id="phone" name="phone" value="<?= htmlspecialchars($user['phone'] ?? '') ?>" oninput="validatePhoneNumber(this)">
                            <?php if (isset($errors['phone'])): ?>
                                <div class="invalid-feedback"><?= htmlspecialchars($errors['phone']) ?></div>
                            <?php endif; ?>
                            <small class="text-muted">Format: 10-15 digits (numbers only)</small>
                        </div>
                        
                        <div class="col-md-6 mb-3">
                            <label class="form-label">Availability</label>
                            <div class="availability-toggle">
                                <label class="toggle-switch">
                                    <input type="checkbox" name="isAvailable" <?= $user['isAvailable'] ? 'checked' : '' ?>>
                                    <span class="toggle-slider"></span>
                                </label>
                                <span class="availability-label">Available for new projects</span>
                            </div>
                        </div>
                    </div>
                    
                    <div class="mb-4">
                        <label for="bio" class="form-label">Bio</label>
                        <textarea class="form-control form-textarea <?= isset($errors['bio']) ? 'is-invalid' : '' ?>" id="bio" name="bio"><?= htmlspecialchars($user['bio'] ?? '') ?></textarea>
                        <?php if (isset($errors['bio'])): ?>
                            <div class="invalid-feedback"><?= htmlspecialchars($errors['bio']) ?></div>
                        <?php endif; ?>
                        <small class="text-muted">Tell clients about yourself (max 500 characters)</small>
                    </div>
                    
                    <hr class="my-4">
                    
                    <h5 class="mb-4">Change Password</h5>
                    
                    <div class="row mb-4">
                        <div class="col-md-6 mb-3">
                            <label for="new_password" class="form-label">New Password</label>
                            <div class="password-toggle">
                                <input type="password" class="form-control <?= isset($errors['new_password']) ? 'is-invalid' : '' ?>" id="new_password" name="new_password">
                                <i class="fas fa-eye toggle-icon" onclick="togglePassword('new_password')"></i>
                                <?php if (isset($errors['new_password'])): ?>
                                    <div class="invalid-feedback"><?= htmlspecialchars($errors['new_password']) ?></div>
                                <?php endif; ?>
                            </div>
                            <div class="password-strength mt-2">
                                <div class="password-strength-bar" id="password-strength-bar"></div>
                            </div>
                            <div class="password-requirements" id="password-requirements">
                                <ul>
                                    <li id="req-length" class="invalid">At least 8 characters</li>
                                    <li id="req-upper" class="invalid">At least one uppercase letter</li>
                                    <li id="req-lower" class="invalid">At least one lowercase letter</li>
                                    <li id="req-number" class="invalid">At least one number</li>
                                    <li id="req-special" class="invalid">At least one special character</li>
                                </ul>
                            </div>
                            <small class="text-muted">Leave blank to keep current password</small>
                        </div>
                        
                        <div class="col-md-6 mb-3">
                            <label for="confirm_password" class="form-label">Confirm Password</label>
                            <div class="password-toggle">
                                <input type="password" class="form-control <?= isset($errors['confirm_password']) ? 'is-invalid' : '' ?>" id="confirm_password" name="confirm_password">
                                <i class="fas fa-eye toggle-icon" onclick="togglePassword('confirm_password')"></i>
                                <?php if (isset($errors['confirm_password'])): ?>
                                    <div class="invalid-feedback"><?= htmlspecialchars($errors['confirm_password']) ?></div>
                                <?php endif; ?>
                            </div>
                            <div id="password-match" class="mt-2 small"></div>
                        </div>
                    </div>
                    
                    <div class="d-flex justify-content-end">
                        <button type="submit" class="btn btn-custom">
                            <i class="fas fa-save me-2"></i> Save Changes
                        </button>
                    </div>
                </form>
            </div>
        </main>
    </div>

    <!-- Phone number notification -->
    <div class="phone-notification" id="phoneNotification">
        <i class="fas fa-exclamation-circle me-2"></i> Only numbers are allowed for phone number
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
            
            if (profilePicInput && profilePic) {
                profilePicInput.addEventListener('change', function(e) {
                    const file = e.target.files[0];
                    if (file) {
                        const reader = new FileReader();
                        reader.onload = function(event) {
                            profilePic.src = event.target.result;
                        }
                        reader.readAsDataURL(file);
                    }
                });
            }
            
            // Password strength checker
            const passwordInput = document.getElementById('new_password');
            const confirmPasswordInput = document.getElementById('confirm_password');
            const passwordMatch = document.getElementById('password-match');
            
            if (passwordInput && confirmPasswordInput) {
                passwordInput.addEventListener('input', checkPasswordStrength);
                confirmPasswordInput.addEventListener('input', checkPasswordMatch);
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
        
        function checkPasswordStrength() {
            const password = document.getElementById('new_password').value;
            const strengthBar = document.getElementById('password-strength-bar');
            let strength = 0;
            
            // Check password requirements
            const hasLength = password.length >= 8;
            const hasUpper = /[A-Z]/.test(password);
            const hasLower = /[a-z]/.test(password);
            const hasNumber = /[0-9]/.test(password);
            const hasSpecial = /[^A-Za-z0-9]/.test(password);
            
            // Update requirement indicators
            document.getElementById('req-length').className = hasLength ? 'valid' : 'invalid';
            document.getElementById('req-upper').className = hasUpper ? 'valid' : 'invalid';
            document.getElementById('req-lower').className = hasLower ? 'valid' : 'invalid';
            document.getElementById('req-number').className = hasNumber ? 'valid' : 'invalid';
            document.getElementById('req-special').className = hasSpecial ? 'valid' : 'invalid';
            
            // Calculate strength
            if (hasLength) strength += 20;
            if (hasUpper) strength += 20;
            if (hasLower) strength += 20;
            if (hasNumber) strength += 20;
            if (hasSpecial) strength += 20;
            
            // Update strength bar
            strengthBar.style.width = strength + '%';
            
            // Change color based on strength
            if (strength < 40) {
                strengthBar.style.backgroundColor = '#e53e3e'; // red
            } else if (strength < 80) {
                strengthBar.style.backgroundColor = '#dd6b20'; // orange
            } else {
                strengthBar.style.backgroundColor = '#38a169'; // green
            }
        }
        
        function checkPasswordMatch() {
            const password = document.getElementById('new_password').value;
            const confirmPassword = document.getElementById('confirm_password').value;
            const matchElement = document.getElementById('password-match');
            
            if (confirmPassword.length === 0) {
                matchElement.textContent = '';
                matchElement.style.color = '';
            } else if (password === confirmPassword) {
                matchElement.textContent = 'Passwords match!';
                matchElement.style.color = '#38a169'; // green
            } else {
                matchElement.textContent = 'Passwords do not match!';
                matchElement.style.color = '#e53e3e'; // red
            }
        }
        
        function validatePhoneNumber(input) {
            // Remove any non-digit characters
            let phoneNumber = input.value.replace(/\D/g, '');
            
            // Check if the input contains non-digit characters
            if (input.value !== phoneNumber) {
                // Show notification
                const notification = document.getElementById('phoneNotification');
                notification.style.display = 'block';
                
                // Hide notification after 3 seconds
                setTimeout(() => {
                    notification.style.display = 'none';
                }, 3000);
            }
            
            // Update the input value with only digits
            input.value = phoneNumber;
        }
    </script>
</body>
</html>