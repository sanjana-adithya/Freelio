<?php
require_once('../connection.php');

// Enable error reporting for debugging
error_reporting(E_ALL);
ini_set('display_errors', 1);

session_start();

// Check if admin is logged in
if (!isset($_SESSION['admin'])) {
    header('Location: login.php');
    exit();
}

// Check if freelancer ID is provided
if (!isset($_GET['id']) || !is_numeric($_GET['id'])) {
    header('Location: freelancersmanage.php');
    exit();
}

$freelancer_id = (int)$_GET['id'];

// Get freelancer details with category name
$query = "SELECT f.*, c.name as category_name 
          FROM freelancers f
          LEFT JOIN categories c ON f.category_id = c.category_id
          WHERE f.freelancers_id = ?";
$stmt = mysqli_prepare($conp, $query);
mysqli_stmt_bind_param($stmt, 'i', $freelancer_id);
mysqli_stmt_execute($stmt);
$result = mysqli_stmt_get_result($stmt);
$freelancer = mysqli_fetch_assoc($result);

if (!$freelancer) {
    $_SESSION['message'] = "Freelancer not found!";
    $_SESSION['message_type'] = "danger";
    header('Location: freelancersmanage.php');
    exit();
}

// Get freelancer's gigs
$gigs_query = "SELECT g.*, c.name as category_name 
               FROM gigs g
               LEFT JOIN categories c ON g.category_id = c.category_id
               WHERE g.freelancer_id = ?";
$gigs_stmt = mysqli_prepare($conp, $gigs_query);
mysqli_stmt_bind_param($gigs_stmt, 'i', $freelancer_id);
mysqli_stmt_execute($gigs_stmt);
$gigs_result = mysqli_stmt_get_result($gigs_stmt);
$gigs = mysqli_fetch_all($gigs_result, MYSQLI_ASSOC);

// Get admin name from session
$adminName = $_SESSION['admin']['name'] ?? 'Admin';

// Handle status change
if ($_SERVER['REQUEST_METHOD'] === 'POST' && isset($_POST['change_status'])) {
    $new_status = trim($_POST['new_status']);
    
    // Validate status value
    $allowed_statuses = ['pending', 'active', 'inactive'];
    if (!in_array($new_status, $allowed_statuses)) {
        $_SESSION['message'] = "Invalid status value!";
        $_SESSION['message_type'] = "danger";
        header("Location: fprofile.php?id=$freelancer_id");
        exit;
    }
    
    // Update status in database without changing create_at
    $stmt = mysqli_prepare($conp, "UPDATE freelancers SET status = ? WHERE freelancers_id = ?");
    if (!$stmt) {
        $_SESSION['message'] = "Error preparing statement: " . mysqli_error($conp);
        $_SESSION['message_type'] = "danger";
        header("Location: fprofile.php?id=$freelancer_id");
        exit;
    }
    
    mysqli_stmt_bind_param($stmt, 'si', $new_status, $freelancer_id);
    
    if (mysqli_stmt_execute($stmt)) {
        $_SESSION['message'] = "Freelancer status updated successfully!";
        $_SESSION['message_type'] = "success";
        $freelancer['status'] = $new_status; // Update local data
    } else {
        $_SESSION['message'] = "Error updating status: " . mysqli_stmt_error($stmt);
        $_SESSION['message_type'] = "danger";
    }
    
    mysqli_stmt_close($stmt);
    header("Location: fprofile.php?id=$freelancer_id");
    exit;
}

// Handle profile picture
$profile_img_path = '';
$default_img = 'https://via.placeholder.com/150';
if (!empty($freelancer['profile_pic'])) {
    $safe_filename = htmlspecialchars(basename($freelancer['profile_pic']));
    $profile_img_path = '../Freelancer/uploads/' . $safe_filename;
    
    if (!file_exists($profile_img_path) || !is_readable($profile_img_path)) {
        $profile_img_path = $default_img;
    }
} else {
    $profile_img_path = $default_img;
}

// Get status class
$status_class = 'status-' . strtolower($freelancer['status']);
?>
<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Admin - Freelancer Profile | Freelio</title>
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
            overflow-x: hidden;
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
        
        .admin-icon {
            width: 90px;
            height: 90px;
            border-radius: 50%;
            margin: 0 auto 15px;
            display: flex;
            align-items: center;
            justify-content: center;
            background-color: var(--primary-light);
            border: 4px solid var(--soft-cyan);
            box-shadow: 0 4px 12px var(--shadow-light);
            transition: var(--transition);
        }
        
        .admin-icon i {
            font-size: 2.5rem;
            color: var(--primary);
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
            transition: var(--transition);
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
            z-index: 10;
            position: sticky;
            top: 0;
        }
        
        .header-info {
            display: flex;
            flex-direction: column;
        }
        
        .greeting {
            font-size: 1.5rem;
            font-weight: 600;
            color: var(--primary);
            margin-bottom: 5px;
        }
        
        .admin-name {
            color: var(--accent);
            font-weight: 700;
        }
        
        .datetime-container {
            display: flex;
            flex-direction: column;
            align-items: flex-end;
        }
        
        #time {
            font-size: 1.8rem;
            font-weight: 700;
            color: var(--primary);
            font-family: 'Montserrat', sans-serif;
            letter-spacing: 1px;
        }
        
        #date {
            font-size: 1rem;
            color: var(--text-medium);
            font-weight: 500;
            margin-top: 5px;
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
        
        .user-icon {
            width: 42px;
            height: 42px;
            border-radius: 50%;
            display: flex;
            align-items: center;
            justify-content: center;
            background-color: var(--primary-light);
            border: 2px solid var(--soft-cyan);
            margin-right: 12px;
        }
        
        .user-icon i {
            font-size: 1.2rem;
            color: var(--primary);
        }
        
        .user-profile span {
            font-weight: 500;
            color: var(--text-dark);
        }
        
        .profile-container {
            background-color: white;
            border-radius: 16px;
            padding: 30px;
            box-shadow: 0 5px 15px var(--shadow-light);
            margin-bottom: 35px;
            border: 1px solid rgba(0, 0, 0, 0.03);
        }
        
        .profile-header {
            display: flex;
            align-items: center;
            margin-bottom: 30px;
            padding-bottom: 20px;
            border-bottom: 1px solid rgba(0, 0, 0, 0.05);
        }
        
        .profile-img {
            width: 120px;
            height: 120px;
            border-radius: 50%;
            object-fit: cover;
            margin-right: 30px;
            border: 5px solid var(--soft-cyan);
            box-shadow: 0 5px 15px var(--shadow-light);
        }
        
        .profile-info h2 {
            color: var(--primary);
            margin-bottom: 5px;
        }
        
        .profile-meta {
            display: flex;
            flex-wrap: wrap;
            gap: 15px;
            margin-top: 10px;
        }
        
        .profile-meta-item {
            display: flex;
            align-items: center;
            color: var(--text-medium);
        }
        
        .profile-meta-item i {
            margin-right: 8px;
            color: var(--primary);
        }
        
        .status-badge {
            padding: 6px 12px;
            border-radius: 20px;
            font-size: 0.85rem;
            font-weight: 600;
            display: inline-block;
            margin-left: 10px;
        }
        
        .status-active {
            background-color: #D4EDDA;
            color: #155724;
        }
        
        .status-inactive {
            background-color: #F8D7DA;
            color: #721C24;
        }
        
        .status-pending {
            background-color: #FFF3CD;
            color: #856404;
        }
        
        .profile-details {
            display: grid;
            grid-template-columns: repeat(auto-fit, minmax(300px, 1fr));
            gap: 25px;
        }
        
        .detail-card {
            background-color: var(--light-bg);
            border-radius: 12px;
            padding: 20px;
            box-shadow: 0 3px 10px var(--shadow-light);
            border: 1px solid rgba(0, 0, 0, 0.03);
        }
        
        .detail-card h4 {
            color: var(--primary);
            margin-bottom: 15px;
            padding-bottom: 10px;
            border-bottom: 1px solid rgba(0, 0, 0, 0.05);
        }
        
        .detail-row {
            display: flex;
            justify-content: space-between;
            margin-bottom: 10px;
        }
        
        .detail-label {
            font-weight: 500;
            color: var(--text-medium);
        }
        
        .detail-value {
            color: var(--text-dark);
            font-weight: 500;
        }
        
        .btn-custom {
            background-color: var(--primary);
            color: white;
            transition: var(--transition);
            padding: 10px 20px;
            border-radius: 8px;
            font-weight: 600;
            letter-spacing: 0.5px;
            position: relative;
            overflow: hidden;
            border: none;
            box-shadow: 0 6px 20px rgba(9, 107, 104, 0.3);
            z-index: 1;
            text-decoration: none;
            display: inline-block;
            font-size: 0.9rem;
            border: 1px solid var(--primary);
        }
        
        .btn-custom:hover {
            background-color: var(--accent);
            transform: translateY(-3px);
            box-shadow: 0 12px 25px rgba(18, 153, 144, 0.45);
            color: white;
        }
        
        .btn-custom::before {
            content: '';
            position: absolute;
            top: 0;
            left: -100%;
            width: 100%;
            height: 100%;
            background: linear-gradient(90deg, transparent, rgba(255,255,255,0.2), transparent);
            transition: 0.5s;
            z-index: -1;
        }
        
        .btn-custom:hover::before {
            left: 100%;
        }
        
        .btn-back {
            background-color: white;
            color: var(--primary);
            border: 1px solid var(--primary);
            margin-bottom: 20px;
            display: inline-flex;
            align-items: center;
            gap: 8px;
        }
        
        .btn-back:hover {
            background-color: var(--primary-light);
            color: var(--primary);
        }
        
        .status-form {
            display: flex;
            gap: 10px;
            align-items: center;
            margin-top: 20px;
        }
        
        .status-dropdown {
            min-width: 120px;
            border-radius: 6px;
            border: 1px solid var(--soft-cyan);
            padding: 8px 15px;
            background-color: white;
            color: var(--text-dark);
            cursor: pointer;
            transition: all 0.3s ease;
            appearance: none;
            background-image: url("data:image/svg+xml;charset=UTF-8,%3csvg xmlns='http://www.w3.org/2000/svg' viewBox='0 0 24 24' fill='none' stroke='currentColor' stroke-width='2' stroke-linecap='round' stroke-linejoin='round'%3e%3cpolyline points='6 9 12 15 18 9'%3e%3c/polyline%3e%3c/svg%3e");
            background-repeat: no-repeat;
            background-position: right 10px center;
            background-size: 15px;
        }
        
        .status-dropdown:focus {
            outline: none;
            border-color: var(--accent);
            box-shadow: 0 0 0 0.25rem rgba(18, 153, 144, 0.25);
        }
        
        .btn-save {
            background-color: var(--success);
            border: none;
            padding: 8px 16px;
            border-radius: 6px;
            transition: all 0.3s ease;
            color: white;
            text-decoration: none;
            display: inline-flex;
            align-items: center;
            gap: 5px;
            font-size: 0.85rem;
            cursor: pointer;
        }
        
        .btn-save:hover {
            background-color: #2d8c5a;
            transform: translateY(-2px);
            box-shadow: 0 8px 20px rgba(18, 153, 144, 0.4);
        }

        .btn-outline-primary { /* Changed from .btn-outline for Bootstrap consistency */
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
        
        /* Additional styles for freelancer profile */
        .skills-container {
            display: flex;
            flex-wrap: wrap;
            gap: 8px;
            margin-top: 10px;
        }
        
        .skill-badge {
            background-color: var(--primary-light);
            color: var(--primary);
            padding: 4px 10px;
            border-radius: 20px;
            font-size: 0.8rem;
        }
        
        /* Gigs styles */
        .gigs-container {
            display: grid;
            grid-template-columns: repeat(auto-fill, minmax(300px, 1fr));
            gap: 20px;
            margin-top: 20px;
        }
        
        .gig-card {
            background-color: white;
            border-radius: 10px;
            padding: 0;
            box-shadow: 0 3px 10px rgba(0, 0, 0, 0.08);
            transition: var(--transition);
            border: 1px solid rgba(0, 0, 0, 0.05);
            overflow: hidden;
        }
        
        .gig-card:hover {
            transform: translateY(-5px);
            box-shadow: 0 8px 20px rgba(0, 0, 0, 0.12);
        }
        
        .gig-image-container {
            height: 180px;
            overflow: hidden;
            position: relative;
        }
        
        .gig-image {
            width: 100%;
            height: 100%;
            object-fit: cover;
            transition: var(--transition);
        }
        
        .gig-card:hover .gig-image {
            transform: scale(1.05);
        }
        
        .gig-content {
            padding: 20px;
        }
        
        .gig-title {
            font-weight: 600;
            color: var(--primary);
            margin-bottom: 10px;
            font-size: 1.1rem;
        }
        
        .gig-budget {
            font-weight: 700;
            color: var(--accent);
            margin: 10px 0;
        }
        
        .gig-description {
            color: var(--text-medium);
            font-size: 0.9rem;
            margin-bottom: 15px;
            display: -webkit-box;
            -webkit-line-clamp: 3;
            -webkit-box-orient: vertical;
            overflow: hidden;
        }
        
        .gig-meta {
            display: flex;
            justify-content: space-between;
            align-items: center;
            margin-top: 15px;
            font-size: 0.85rem;
        }
        
        .gig-category {
            background-color: var(--primary-light);
            color: var(--primary);
            padding: 3px 8px;
            border-radius: 4px;
        }
        
        .gig-status {
            padding: 3px 8px;
            border-radius: 4px;
            font-size: 0.8rem;
            font-weight: 600;
        }
        
        .gig-status.active {
            background-color: #D4EDDA;
            color: #155724;
        }
        
        .gig-status.inactive {
            background-color: #F8D7DA;
            color: #721C24;
        }
        
        .gig-status.pending {
            background-color: #FFF3CD;
            color: #856404;
        }
        
        .no-gigs {
            text-align: center;
            padding: 20px;
            color: var(--text-medium);
            font-style: italic;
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
            
            .profile-header {
                flex-direction: column;
                text-align: center;
            }
            
            .profile-img {
                margin-right: 0;
                margin-bottom: 20px;
            }
            
            .profile-meta {
                justify-content: center;
            }
            
            .profile-details {
                grid-template-columns: 1fr;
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
            
            .gig-image-container {
                height: 150px;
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
    </style>
</head>
<body>
    <div class="dashboard-container">
        <div class="sidebar-overlay"></div>
        
        <aside class="dashboard-sidebar">
            <div class="sidebar-header">
                <div class="admin-icon">
                    <i class="fas fa-user-shield"></i>
                </div>
                <h4><?php echo htmlspecialchars($adminName); ?></h4>
                <p>System Administrator</p>
            </div>
            
            <nav class="sidebar-menu">
                <ul>
                    <li><a href="dashboard.php"><i class="fas fa-chart-line"></i> Dashboard</a></li>
                    <li><a href="freelancersmanage.php" class="active"><i class="fas fa-user-tie"></i> Freelancers</a></li>
                    <li><a href="usermanage.php"><i class="fas fa-users"></i> Users</a></li>
                    <li><a href="#"><i class="fas fa-money-bill-wave"></i> Transactions</a></li>
                    <li><a href="content.php"><i class="fas fa-cog"></i> Content Management</a></li>
                    <li><a href="#"><i class="fas fa-file-alt"></i> Reports</a></li>
                </ul>
            </nav>
            
            <div class="sidebar-footer">
                <a href="logout.php" class="btn btn-outline-primary w-100"><i class="fas fa-sign-out-alt"></i> Logout</a>
            </div>
        </aside>
        
        <main class="dashboard-content">
            <header class="dashboard-header">
                <div class="header-info">
                    <div class="greeting" id="greeting">Good Morning</div>
                    <div class="admin-name"><?php echo htmlspecialchars($adminName); ?></div>
                </div>
                
                <div class="datetime-container">
                    <div id="time">00:00:00</div>
                    <div id="date">January 1, 2023</div>
                </div>
                
                <div class="user-profile d-none d-md-flex">
                    <div class="user-icon">
                        <i class="fas fa-user"></i>
                    </div>
                    <span><?php echo htmlspecialchars($adminName); ?></span>
                </div>
                <div class="mobile-menu-toggle d-md-none">
                    <i class="fas fa-bars"></i>
                </div>
            </header>
            
            <a href="freelancersmanage.php" class="btn btn-back">
                <i class="fas fa-arrow-left"></i> Back to Freelancers
            </a>
            
            <?php if (isset($_SESSION['message'])): ?>
                <div class="alert alert-<?= $_SESSION['message_type'] ?> alert-dismissible fade show">
                    <?= $_SESSION['message'] ?>
                    <button type="button" class="btn-close" data-bs-dismiss="alert" aria-label="Close"></button>
                </div>
                <?php unset($_SESSION['message'], $_SESSION['message_type']); ?>
            <?php endif; ?>
            
            <div class="profile-container">
                <div class="profile-header">
                    <img src="<?= $profile_img_path ?>" 
                         alt="Profile" 
                         class="profile-img"
                         onerror="this.src='https://via.placeholder.com/150'">
                    <div class="profile-info">
                        <h2>
                            <?= htmlspecialchars($freelancer['name']) ?>
                            <span class="status-badge <?= $status_class ?>">
                                <?= ucfirst($freelancer['status']) ?>
                            </span>
                        </h2>
                        <p><?= htmlspecialchars($freelancer['email']) ?></p>
                        <div class="profile-meta">
                            <div class="profile-meta-item">
                                <i class="fas fa-phone"></i>
                                <span><?= htmlspecialchars($freelancer['phone'] ?? 'N/A') ?></span>
                            </div>
                            <div class="profile-meta-item">
                                <i class="fas fa-briefcase"></i>
                                <span><?= htmlspecialchars($freelancer['category_name'] ?? 'No Category') ?></span>
                            </div>
                            <div class="profile-meta-item">
                                <i class="fas fa-calendar-alt"></i>
                                <span>Joined <?= date('M d, Y', strtotime($freelancer['create_at'])) ?></span>
                            </div>
                        </div>
                    </div>
                </div>
                
                <form method="POST" class="status-form">
                    <input type="hidden" name="change_status" value="1">
                    <input type="hidden" name="freelancer_id" value="<?= $freelancer['freelancers_id'] ?>">
                    <select name="new_status" class="status-dropdown">
                        <option value="pending" <?= $freelancer['status'] === 'pending' ? 'selected' : '' ?>>Pending</option>
                        <option value="active" <?= $freelancer['status'] === 'active' ? 'selected' : '' ?>>Active</option>
                        <option value="inactive" <?= $freelancer['status'] === 'inactive' ? 'selected' : '' ?>>Inactive</option>
                    </select>
                    <button type="submit" class="btn-save">
                        <i class="fas fa-save"></i> Update Status
                    </button>
                </form>
                
                <div class="profile-details mt-4">
                    <div class="detail-card">
                        <h4>Basic Information</h4>
                        <div class="detail-row">
                            <span class="detail-label">Full Name:</span>
                            <span class="detail-value"><?= htmlspecialchars($freelancer['name']) ?></span>
                        </div>
                        <div class="detail-row">
                            <span class="detail-label">Email:</span>
                            <span class="detail-value"><?= htmlspecialchars($freelancer['email']) ?></span>
                        </div>
                        <div class="detail-row">
                            <span class="detail-label">Phone:</span>
                            <span class="detail-value"><?= htmlspecialchars($freelancer['phone'] ?? 'N/A') ?></span>
                        </div>
                        <div class="detail-row">
                            <span class="detail-label">Category:</span>
                            <span class="detail-value"><?= htmlspecialchars($freelancer['category_name'] ?? 'No Category') ?></span>
                        </div>
                        <div class="detail-row">
                            <span class="detail-label">Account Status:</span>
                            <span class="detail-value">
                                <span class="status-badge <?= $status_class ?>">
                                    <?= ucfirst($freelancer['status']) ?>
                                </span>
                            </span>
                        </div>
                    </div>
                    
                    <div class="detail-card">
                        <h4>Account Details</h4>
                        <div class="detail-row">
                            <span class="detail-label">Freelancer ID:</span>
                            <span class="detail-value"><?= $freelancer['freelancers_id'] ?></span>
                        </div>
                        <div class="detail-row">
                            <span class="detail-label">Registration Date:</span>
                            <span class="detail-value"><?= date('M d, Y H:i', strtotime($freelancer['create_at'])) ?></span>
                        </div>
                        <div class="detail-row">
                            <span class="detail-label">Last Updated:</span>
                            <span class="detail-value"><?= !empty($freelancer['update_at']) ? date('M d, Y H:i', strtotime($freelancer['update_at'])) : 'Never' ?></span>
                        </div>
                    </div>
                    
                    <?php if (!empty($freelancer['skills'])): ?>
                    <div class="detail-card">
                        <h4>Skills</h4>
                        <div class="skills-container">
                            <?php 
                            $skills = explode(',', $freelancer['skills']);
                            foreach ($skills as $skill): 
                                if (!empty(trim($skill))):
                            ?>
                                <span class="skill-badge"><?= htmlspecialchars(trim($skill)) ?></span>
                            <?php 
                                endif;
                            endforeach; 
                            ?>
                        </div>
                    </div>
                    <?php endif; ?>
                </div>
                
                <!-- Gigs Section -->
                <div class="detail-card">
                    <h4>Freelancer's Gigs (<?= count($gigs) ?>)</h4>
                    
                    <?php if (!empty($gigs)): ?>
                        <div class="gigs-container">
                            <?php foreach ($gigs as $gig): 
                                // Handle gig image
                                $gig_img_path = '';
                                $gig_default_img = 'https://via.placeholder.com/400x180?text=Gig+Image';
                                if (!empty($gig['image_path'])) {
                                    $safe_filename = htmlspecialchars(basename($gig['image_path']));
                                    $gig_img_path = '../Freelancer/uploads/gigs/' . $safe_filename;
                                    
                                    if (!file_exists($gig_img_path) || !is_readable($gig_img_path)) {
                                        $gig_img_path = $gig_default_img;
                                    }
                                } else {
                                    $gig_img_path = $gig_default_img;
                                }
                            ?>
                                <div class="gig-card">
                                    <div class="gig-image-container">
                                        <img src="<?= $gig_img_path ?>" 
                                             alt="<?= htmlspecialchars($gig['title']) ?>" 
                                             class="gig-image"
                                             onerror="this.src='https://via.placeholder.com/400x180?text=Gig+Image'">
                                    </div>
                                    <div class="gig-content">
                                        <h5 class="gig-title"><?= htmlspecialchars($gig['title']) ?></h5>
                                        <div class="gig-budget">$<?= number_format($gig['budget'], 2) ?></div>
                                        <p class="gig-description"><?= htmlspecialchars($gig['description']) ?></p>
                                        <div class="gig-meta">
                                            <span class="gig-category"><?= htmlspecialchars($gig['category_name'] ?? 'No Category') ?></span>
                                            <span class="gig-status <?= strtolower($gig['status']) ?>"><?= ucfirst($gig['status']) ?></span>
                                        </div>
                                    </div>
                                </div>
                            <?php endforeach; ?>
                        </div>
                    <?php else: ?>
                        <div class="no-gigs">
                            <p>This freelancer hasn't created any gigs yet.</p>
                        </div>
                    <?php endif; ?>
                </div>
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
            
            // Update greeting based on time of day
            function updateGreeting() {
                const hour = new Date().getHours();
                const greeting = document.getElementById('greeting');
                
                if (hour >= 00 && hour < 12) {
                    greeting.textContent = 'Good Morning';
                } else if (hour >= 12 && hour < 17) {
                    greeting.textContent = 'Good Afternoon';
                } else {
                    greeting.textContent = 'Good Evening';
                }
            }
            
            // Update time and date
            function updateDateTime() {
                const now = new Date();
                
                // Update time
                const timeElement = document.getElementById('time');
                const hours = String(now.getHours()).padStart(2, '0');
                const minutes = String(now.getMinutes()).padStart(2, '0');
                const seconds = String(now.getSeconds()).padStart(2, '0');
                timeElement.textContent = `${hours}:${minutes}:${seconds}`;
                
                // Update date
                const dateElement = document.getElementById('date');
                const options = { weekday: 'long', year: 'numeric', month: 'long', day: 'numeric' };
                dateElement.textContent = now.toLocaleDateString('en-US', options);
            }
            
            // Initial updates
            updateGreeting();
            updateDateTime();
            
            // Update time every second
            setInterval(updateDateTime, 1000);
            
            // Status dropdown change handler
            const statusDropdown = document.querySelector('.status-dropdown');
            const saveBtn = document.querySelector('.btn-save');
            
            if (statusDropdown && saveBtn) {
                const originalStatus = statusDropdown.value;
                
                statusDropdown.addEventListener('change', function() {
                    if (this.value !== originalStatus) {
                        saveBtn.style.display = 'inline-block';
                    } else {
                        saveBtn.style.display = 'none';
                    }
                });
            }
        });
    </script>
</body>
</html>
<?php
// Close database connection
mysqli_close($conp);
?>