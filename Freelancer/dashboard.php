<?php
session_start();
require_once('../connection.php');

// Check if user is logged in
if (!isset($_SESSION['user']) || !$_SESSION['user']['loggedin']) {
    header("Location: login.php");
    exit();
}

// Get user data from session
$user = $_SESSION['user'];
$name = $user['name'] ?? 'User';
$profilePic = $user['profile_pic'] ?? 'https://randomuser.me/api/portraits/men/32.jpg';
$freelancer_id = $user['user_id'] ?? null;

// Get unread message count
$unread_count = 0;
if ($freelancer_id) {
    $query = "SELECT COUNT(*) as unread_count FROM messages 
              WHERE receiver_id = ? AND message_status = 'unread'";
    $stmt = mysqli_prepare($conp, $query);
    
    if ($stmt) {
        mysqli_stmt_bind_param($stmt, 'i', $freelancer_id);
        mysqli_stmt_execute($stmt);
        $result = mysqli_stmt_get_result($stmt);
        
        if ($result && $row = mysqli_fetch_assoc($result)) {
            $unread_count = $row['unread_count'];
        }
        mysqli_stmt_close($stmt);
    }
}

// Fetch active projects for the freelancer
$active_projects = [];
if ($freelancer_id) {
    $query = "SELECT p.*, g.title, g.description as gig_description, g.category_id, 
                     u.name as client_name, u.profile_pic as client_pic,
                     c.name as category_name
              FROM project p
              JOIN gigs g ON p.gig_id = g.gig_id
              JOIN user u ON p.user_id = u.user_id
              JOIN categories c ON g.category_id = c.category_id
              WHERE p.freelancers_id = ? AND p.status NOT IN ('Completed', 'Cancelled')
              ORDER BY p.start_date DESC
              LIMIT 2";
    
    $stmt = mysqli_prepare($conp, $query);
    
    if ($stmt) {
        mysqli_stmt_bind_param($stmt, "i", $freelancer_id);
        mysqli_stmt_execute($stmt);
        $result = mysqli_stmt_get_result($stmt);
        
        while ($row = mysqli_fetch_assoc($result)) {
            // Calculate progress percentage based on status
            $progress = 0;
            switch($row['status']) {
                case 'Not Started': $progress = 0; break;
                case 'In Progress (25%)': $progress = 25; break;
                case 'In Progress (50%)': $progress = 50; break;
                case 'In Progress (75%)': $progress = 75; break;
                default: $progress = 0;
            }
            
            $row['progress'] = $progress;
            $active_projects[] = $row;
        }
        
        mysqli_stmt_close($stmt);
    }
}

// Close the database connection at the end of the file
mysqli_close($conp);
?>
<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Freelancer Dashboard | Freelio</title>
    <link rel="icon" type="image/png" sizes="720*720" href="../src/logoo.png" />
    <link href="https://cdn.jsdelivr.net/npm/bootstrap@5.3.0/dist/css/bootstrap.min.css" rel="stylesheet">
    <link rel="stylesheet" href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/6.4.0/css/all.min.css">
    <link href="https://fonts.googleapis.com/css2?family=Poppins:wght@300;400;500;600;700&display=swap" rel="stylesheet">
    <link href="https://fonts.googleapis.com/css2?family=Montserrat:wght@400;500;600;700&display=swap" rel="stylesheet">
    <style>
        /* CSS Variables for consistent theming */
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
        
        /* Base Body Styles */
        body {
            font-family: 'Poppins', sans-serif;
            background-color: var(--light-bg);
            color: var(--text-dark);
            line-height: 1.6;
            overflow-x: hidden; /* Prevent horizontal scroll */
        }
        
        /* Headings Font */
        h1, h2, h3, h4, h5, h6 {
            font-family: 'Montserrat', sans-serif;
            font-weight: 600;
            color: var(--text-dark);
        }
        
        /* Dashboard Layout Structure */
        .dashboard-container {
            display: flex;
            min-height: 100vh;
        }
        
        /* Sidebar Styles */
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
            flex-grow: 1; /* Allows menu to take available space */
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
        
        /* ADDED: To explicitly remove any potential list-style or pseudo-element dots */
        .sidebar-menu ul {
            list-style: none;
            padding: 0;
            margin: 0;
        }

        .sidebar-menu ul li {
            list-style: none;
        }

        .sidebar-menu ul li a {
            position: relative;
        }

        .sidebar-menu ul li a::before {
            content: none !important; /* This explicitly removes any ::before content */
        }
        /* END ADDED */

        .sidebar-footer {
            padding: 0 25px;
            margin-top: 30px;
        }
        
        /* Main Content Area */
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
            background-color: white; /* Added for visual separation */
            padding: 20px 35px;
            margin: -35px -35px 35px -35px; /* Adjust to extend to edges */
            box-shadow: 0 2px 8px var(--shadow-light);
            z-index: 10;
            position: sticky; /* Make header sticky */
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
            background-color: var(--light-bg); /* Lighter background for distinction */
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
        
        /* Stats Cards Section */
        .stats-grid {
            display: grid;
            grid-template-columns: repeat(auto-fit, minmax(240px, 1fr));
            gap: 25px;
            margin-bottom: 40px;
        }
        
        .stat-card {
            background-color: white;
            border-radius: 12px;
            padding: 25px;
            box-shadow: 0 5px 15px var(--shadow-light);
            transition: var(--transition);
            position: relative;
            overflow: hidden;
            border: 1px solid rgba(0, 0, 0, 0.03);
            display: flex;
            flex-direction: column;
            justify-content: space-between;
        }
        
        .stat-card:hover {
            transform: translateY(-5px);
            box-shadow: 0 12px 25px var(--shadow-medium);
        }
        
        .stat-card::after {
            content: '';
            position: absolute;
            top: 0;
            left: 0;
            width: 5px;
            height: 100%;
            background: linear-gradient(to bottom, var(--primary), var(--accent));
        }
        
        .stat-card h3 {
            font-size: 2.3rem;
            font-weight: 700;
            color: var(--primary);
            margin-bottom: 5px;
            transition: var(--transition);
        }
        
        .stat-card:hover h3 {
            color: var(--accent);
        }
        
        .stat-card p {
            color: var(--text-light);
            margin-bottom: 0;
            font-size: 0.95rem;
        }
        
        .stat-card i {
            position: absolute;
            top: 25px;
            right: 25px;
            font-size: 2.8rem;
            color: var(--soft-cyan);
            opacity: 0.2;
            transition: var(--transition);
        }
        
        .stat-card:hover i {
            opacity: 0.3;
            transform: scale(1.1);
        }
        
        /* General Section Styles */
        .dashboard-section {
            background-color: white;
            border-radius: 16px;
            padding: 30px;
            box-shadow: 0 5px 15px var(--shadow-light);
            margin-bottom: 35px;
            border: 1px solid rgba(0, 0, 0, 0.03);
        }
        
        .section-title {
            font-size: 1.4rem;
            font-weight: 700;
            color: var(--primary);
            margin-bottom: 25px;
            display: flex;
            justify-content: space-between;
            align-items: center;
        }
        
        .section-title a {
            font-size: 0.9rem;
            color: var(--primary);
            text-decoration: none;
            font-weight: 600;
            display: flex;
            align-items: center;
            transition: var(--transition);
        }
        
        .section-title a:hover {
            color: var(--accent);
            transform: translateX(3px);
        }
        
        .section-title a i {
            margin-left: 5px;
            font-size: 0.8rem;
        }
        
        /* Projects Grid */
        .projects-grid {
            display: grid;
            grid-template-columns: repeat(auto-fit, minmax(300px, 1fr));
            gap: 25px;
        }
        
        .project-card {
            background-color: white;
            border-radius: 12px;
            padding: 22px;
            box-shadow: 0 3px 10px var(--shadow-light);
            border: 1px solid rgba(0, 0, 0, 0.05);
            transition: var(--transition);
            position: relative;
            overflow: hidden;
            display: flex;
            flex-direction: column;
            justify-content: space-between;
        }
        
        .project-card:hover {
            transform: translateY(-5px);
            box-shadow: 0 10px 25px var(--shadow-medium);
            border-color: var(--soft-cyan);
        }
        
        .project-card h4 {
            font-weight: 600;
            color: var(--primary);
            margin-bottom: 12px;
            font-size: 1.1rem;
        }
        
        .project-meta {
            display: flex;
            flex-wrap: wrap; /* Allow meta items to wrap */
            gap: 10px; /* Space between meta items */
            margin-bottom: 15px;
            font-size: 0.9rem;
        }
        
        .project-meta span {
            display: flex;
            align-items: center;
            color: var(--text-light);
        }
        
        .project-meta span i {
            margin-right: 6px;
            color: var(--primary);
            font-size: 0.9rem;
        }
        
        .project-status {
            display: inline-block;
            padding: 6px 14px;
            border-radius: 20px;
            font-size: 0.8rem;
            font-weight: 600;
            margin-bottom: 15px;
            transition: var(--transition);
        }
        
        .status-pending {
            background-color: #FFF3CD;
            color: #856404;
        }
        
        .status-in-progress {
            background-color: #D1ECF1;
            color: #0C5460;
        }
        
        .status-completed {
            background-color: #D4EDDA;
            color: #155724;
        }
        
        .progress-container {
            width: 100%;
            background-color: #EDF2F7;
            border-radius: 10px;
            margin-bottom: 18px;
            height: 10px;
            overflow: hidden;
        }
        
        .progress-bar {
            height: 100%;
            border-radius: 10px;
            background: linear-gradient(to right, var(--primary), var(--accent));
            transition: width 0.6s ease;
            position: relative;
        }
        
        .progress-bar::after {
            content: '';
            position: absolute;
            top: 0;
            left: 0;
            right: 0;
            bottom: 0;
            background: linear-gradient(90deg, rgba(255,255,255,0.1) 0%, rgba(255,255,255,0.4) 50%, rgba(255,255,255,0.1) 100%);
            background-size: 200% 100%;
            animation: shimmer 2s infinite;
        }
        
        @keyframes shimmer {
            0% { background-position: 200% 0; }
            100% { background-position: -200% 0; }
        }
        
        .project-card p {
            color: var(--text-medium);
            font-size: 0.9rem;
            line-height: 1.5;
            margin-bottom: 20px;
            flex-grow: 1; /* Allow description to take space */
        }
        
        .project-actions {
            display: flex;
            justify-content: space-between;
            margin-top: 15px;
            gap: 10px; /* Space between buttons */
        }
        
        /* Job Cards Section */
        .job-card {
            background-color: white;
            border-radius: 12px;
            padding: 22px;
            box-shadow: 0 3px 10px var(--shadow-light);
            transition: var(--transition);
            border: 1px solid rgba(0, 0, 0, 0.05);
            position: relative;
            overflow: hidden;
            display: flex;
            flex-direction: column;
            justify-content: space-between;
        }
        
        .job-card:hover {
            transform: translateY(-5px);
            box-shadow: 0 10px 25px var(--shadow-medium);
        }
        
        .job-card h5 {
            font-weight: 600;
            margin-bottom: 5px;
            color: var(--primary);
            font-size: 1.1rem;
        }
        
        .job-card .category-badge {
            background-color: var(--primary-light);
            color: var(--primary);
            padding: 5px 15px;
            border-radius: 20px;
            font-size: 0.8rem;
            font-weight: 600;
            display: inline-block;
            margin-bottom: 15px;
            transition: var(--transition);
        }
        
        .job-card:hover .category-badge {
            background-color: var(--primary);
            color: white;
        }
        
        /* Buttons */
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
        
        .btn-sm {
            padding: 8px 16px;
            font-size: 0.85rem;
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
        
        @keyframes pulse {
            0% { transform: scale(1); }
            50% { transform: scale(1.1); }
            100% { transform: scale(1); }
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
            .stats-grid {
                grid-template-columns: repeat(2, 1fr);
            }
            
            .projects-grid {
                grid-template-columns: 1fr; /* Stack projects on smaller screens */
            }

            .dashboard-header {
                padding: 20px 25px; /* Adjust header padding */
            }
        }
        
        @media (max-width: 768px) {
            .dashboard-sidebar {
                transform: translateX(-100%);
                width: 280px;
                padding-top: 20px; /* Adjust padding for mobile */
            }
            
            .dashboard-sidebar.active {
                transform: translateX(0);
            }
            
            .dashboard-content {
                margin-left: 0;
                padding: 20px; /* More padding for mobile content */
            }
            
            .dashboard-header {
                justify-content: space-between; /* Ensure space between elements */
                padding: 15px 20px;
                margin: -20px -20px 20px -20px; /* Adjust for mobile content padding */
            }

            .dashboard-header h2 {
                font-size: 1.5rem; /* Smaller heading on mobile */
            }

            .user-profile {
                display: none; /* Hide full user profile on small screens, use toggle */
            }

            .mobile-menu-toggle {
                display: flex !important; /* Always show toggle on mobile */
                align-items: center;
                justify-content: center;
                width: 45px; /* Larger touch target */
                height: 45px;
                border-radius: 50%;
                background-color: white;
                box-shadow: 0 3px 10px var(--shadow-light);
                font-size: 1.3rem; /* Larger icon */
                color: var(--primary);
                cursor: pointer;
                transition: var(--transition);
            }
            
            .mobile-menu-toggle:hover {
                background-color: var(--primary);
                color: white;
            }
            
            .stats-grid {
                grid-template-columns: 1fr; /* Stack stats on mobile */
            }

            .sidebar-header {
                margin-bottom: 25px; /* Adjust spacing */
            }

            .sidebar-menu a {
                padding: 12px 20px; /* Adjust menu item padding */
                margin: 0 5px;
            }

            .sidebar-footer {
                padding: 0 20px;
            }
        }
        
        /* Overlay for mobile menu */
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
        
        /* Empty State */
        .empty-state {
            text-align: center;
            padding: 40px 20px;
            background-color: white;
            border-radius: 12px;
            box-shadow: 0 5px 15px var(--shadow-light);
        }
        
        .empty-state i {
            font-size: 3rem;
            color: var(--soft-cyan);
            margin-bottom: 20px;
        }
        
        .empty-state h4 {
            color: var(--text-medium);
            margin-bottom: 15px;
        }
        
        .empty-state p {
            color: var(--text-light);
            margin-bottom: 25px;
            max-width: 400px;
            margin-left: auto;
            margin-right: auto;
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
        
        /* Animation delays (can be applied to individual elements) */
        .delay-1 { animation-delay: 0.1s; }
        .delay-2 { animation-delay: 0.2s; }
        .delay-3 { animation-delay: 0.3s; }
        .delay-4 { animation-delay: 0.4s; }
        .delay-5 { animation-delay: 0.5s; }
        .delay-6 { animation-delay: 0.6s; }
        .delay-7 { animation-delay: 0.7s; }
        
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
    </style>
</head>
<body>
    <div class="dashboard-container">
        <div class="sidebar-overlay"></div>
        
        <aside class="dashboard-sidebar">
            <div class="sidebar-header">
                <img src="<?= htmlspecialchars($profilePic) ?>" alt="Freelancer Profile">
                <h4><?= htmlspecialchars($name) ?></h4>
                <div class="availability-toggle">
                    <div class="availability-status status-available">Available</div>
                </div>
            </div>
            
            <nav class="sidebar-menu">
                <ul>
                    <li><a href="dashboard.php" class="active"><i class="fas fa-home"></i> Dashboard</a></li>
                    <li><a href="projects.php"><i class="fas fa-briefcase"></i> My Projects</a></li>
                    <li><a href="messages.php"><i class="fas fa-envelope"></i> Messages 
                        <?php if ($unread_count > 0): ?>
                            <span class="notification-badge"><?= $unread_count ?></span>
                        <?php endif; ?>
                    </a></li>
                    <li><a href="#"><i class="fas fa-chart-line"></i> Earnings</a></li>
                    <li><a href="#"><i class="fas fa-file-invoice-dollar"></i> Invoices</a></li>
                    <li><a href="fprofilemanage.php"><i class="fas fa-cog"></i> Settings</a></li>
                </ul>
            </nav>
            
            <div class="sidebar-footer">
                <a href="logout.php" class="btn btn-outline-primary w-100"><i class="fas fa-sign-out-alt"></i> Logout</a>
            </div>
        </aside>
        
        <main class="dashboard-content">
            <header class="dashboard-header">
                <h2>Freelancer Dashboard</h2>
                <div class="user-profile d-none d-md-flex">
                    <img src="<?= htmlspecialchars($profilePic) ?>" alt="Profile">
                    <span><?= htmlspecialchars($name) ?></span>
                </div>
                <div class="mobile-menu-toggle d-md-none">
                    <i class="fas fa-bars"></i>
                </div>
            </header>
            
            <section class="stats-grid">
                <div class="stat-card animate delay-2">
                    <i class="fas fa-dollar-sign"></i>
                    <h3>$3,850</h3>
                    <p>Earnings This Month</p>
                </div>
                
                <div class="stat-card animate delay-3">
                    <i class="fas fa-briefcase"></i>
                    <h3><?= count($active_projects) ?></h3>
                    <p>Active Projects</p>
                </div>
                
                <div class="stat-card animate delay-4">
                    <i class="fas fa-star"></i>
                    <h3>4.9</h3>
                    <p>Client Rating</p>
                </div>
                
                <div class="stat-card animate delay-5">
                    <i class="fas fa-check-circle"></i>
                    <h3>87%</h3>
                    <p>Job Success Score</p>
                </div>
            </section>
            
            <div class="row">
                <div class="col-lg-8">
                    <section class="dashboard-section animate delay-6">
                        <div class="section-title">
                            <span>Active Projects</span>
                            <a href="projects.php">View All <i class="fas fa-arrow-right"></i></a>
                        </div>
                        
                        <div class="projects-grid">
                            <?php if (!empty($active_projects)): ?>
                                <?php foreach ($active_projects as $project): ?>
                                    <div class="project-card">
                                        <h4><?= htmlspecialchars($project['title']) ?></h4>
                                        
                                        <div class="project-meta">
                                            <span><i class="fas fa-user-tie"></i> <?= htmlspecialchars($project['client_name']) ?></span>
                                            <span><i class="fas fa-tag"></i> <?= htmlspecialchars($project['category_name']) ?></span>
                                            <?php if (!empty($project['end_date'])): ?>
                                                <span><i class="fas fa-calendar-alt"></i> Due: <?= date('Y-m-d', strtotime($project['end_date'])) ?></span>
                                            <?php endif; ?>
                                        </div>
                                        
                                        <span class="project-status status-in-progress">
                                            <?= htmlspecialchars($project['status']) ?>
                                        </span>
                                        
                                        <div class="progress-container">
                                            <div class="progress-bar" style="width: <?= $project['progress'] ?>%"></div>
                                        </div>
                                        
                                        <p><?= htmlspecialchars($project['description']) ?></p>
                                        
                                        <div class="project-actions">
                                            <a href="projects.php" class="btn-custom btn-sm">Project Details</a>
                                            <a href="messages.php" class="btn btn-outline-primary btn-sm">Message Client</a>
                                        </div>
                                    </div>
                                <?php endforeach; ?>
                            <?php else: ?>
                                <div class="empty-state">
                                    <i class="fas fa-box-open"></i>
                                    <h4>No Active Projects</h4>
                                    <p>You don't have any active projects at the moment. Check your messages or browse available jobs.</p>
                                    <a href="#" class="btn-custom">Browse Jobs</a>
                                </div>
                            <?php endif; ?>
                        </div>
                    </section>
                    
                    <section class="dashboard-section animate delay-7">
                        <div class="section-title">
                            <span>Job Recommendations</span>
                            <a href="#">View All <i class="fas fa-arrow-right"></i></a>
                        </div>
                        
                        <div class="projects-grid">
                            <div class="job-card">
                                <h5>React Native Developer Needed</h5>
                                <span class="category-badge">Mobile Development</span>
                                
                                <div class="project-meta">
                                    <span><i class="fas fa-dollar-sign"></i> $1,200 - $2,500</span>
                                    <span><i class="fas fa-clock"></i> 3-6 weeks</span>
                                    <span><i class="fas fa-history"></i> Posted 2 days ago</span>
                                </div>
                                
                                <p>Looking for an experienced React Native developer to build a fitness tracking application with social features.</p>
                                
                                <div class="d-flex justify-content-between w-100">
                                    <a href="#" class="btn-custom btn-sm">View Details</a>
                                    <a href="#" class="btn btn-outline-primary btn-sm">Apply Now</a>
                                </div>
                            </div>
                            
                            <div class="job-card">
                                <h5>WordPress E-commerce Site</h5>
                                <span class="category-badge">Web Development</span>
                                
                                <div class="project-meta">
                                    <span><i class="fas fa-dollar-sign"></i> $800 - $1,500</span>
                                    <span><i class="fas fa-clock"></i> 2-4 weeks</span>
                                    <span><i class="fas fa-history"></i> Posted 1 day ago</span>
                                </div>
                                
                                <p>Need a WordPress developer to set up an e-commerce site with WooCommerce and custom product filters.</p>
                                
                                <div class="d-flex justify-content-between w-100">
                                    <a href="#" class="btn-custom btn-sm">View Details</a>
                                    <a href="#" class="btn btn-outline-primary btn-sm">Apply Now</a>
                                </div>
                            </div>
                        </div>
                    </section>
                </div>
                
                <div class="col-lg-4">
                    <section class="dashboard-section animate delay-6">
                        <div class="section-title">
                            <span>Earnings Summary</span>
                        </div>
                        
                        <div class="mb-4">
                            <div class="d-flex justify-content-between mb-2">
                                <span>Completed Projects:</span>
                                <strong>3</strong>
                            </div>
                            <div class="d-flex justify-content-between mb-2">
                                <span>Active Projects:</span>
                                <strong><?= count($active_projects) ?></strong>
                            </div>
                            <div class="d-flex justify-content-between mb-2">
                                <span>Pending Payments:</span>
                                <strong>$1,250</strong>
                            </div>
                            <div class="d-flex justify-content-between mb-2">
                                <span>Available Balance:</span>
                                <strong>$2,600</strong>
                            </div>
                            <hr>
                            <div class="d-flex justify-content-between fw-bold">
                                <span>Total Earnings:</span>
                                <strong class="text-success">$8,450</strong>
                            </div>
                        </div>
                        
                        <a href="#" class="btn-custom w-100 text-center">
                            <i class="fas fa-download me-2"></i>Withdraw Funds
                        </a>
                    </section>
                    
                    <section class="dashboard-section animate delay-7">
                        <div class="section-title">
                            <span>Availability</span>
                        </div>
                        
                        <div class="availability-toggle">
                            <label class="toggle-switch">
                                <input type="checkbox" checked>
                                <span class="toggle-slider"></span>
                            </label>
                            <span class="availability-label">Available for new projects</span>
                        </div>
                        
                        <div class="mt-4">
                            <p class="mb-2"><strong>Specializations:</strong></p>
                            <div class="d-flex flex-wrap gap-2">
                                <span class="category-badge">Web Development</span>
                                <span class="category-badge">React</span>
                                <span class="category-badge">Node.js</span>
                                <span class="category-badge">UI/UX Design</span>
                            </div>
                        </div>
                        
                        <div class="mt-4">
                            <p class="mb-2"><strong>Profile Completeness:</strong></p>
                            <div class="progress mb-3" style="height: 10px;">
                                <div class="progress-bar" role="progressbar" style="width: 85%;" aria-valuenow="85" aria-valuemin="0" aria-valuemax="100"></div>
                            </div>
                            <a href="#" class="btn btn-outline-primary w-100">Complete Profile</a>
                        </div>
                    </section>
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
            
            // Animate elements on scroll
            const animateOnScroll = function() {
                const elements = document.querySelectorAll('.animate');
                
                elements.forEach(element => {
                    // Get the position of the element relative to the viewport
                    const elementPosition = element.getBoundingClientRect().top;
                    // Get the height of the browser window
                    const windowHeight = window.innerHeight;
                    
                    // If the element is within 100px from the bottom of the viewport
                    if (elementPosition < windowHeight - 100) {
                        element.style.opacity = '1';
                        element.style.transform = 'translateY(0)';
                    }
                });
            };
            
            // Run once on page load to animate elements already in view
            animateOnScroll();
            
            // Run on scroll
            window.addEventListener('scroll', animateOnScroll);
            
            // Availability toggle
            const availabilityToggle = document.querySelector('.availability-toggle input');
            const availabilityStatus = document.querySelector('.availability-status');
            
            if (availabilityToggle) {
                availabilityToggle.addEventListener('change', function() {
                    if (this.checked) {
                        availabilityStatus.textContent = 'Available';
                        availabilityStatus.className = 'availability-status status-available';
                    } else {
                        availabilityStatus.textContent = 'Unavailable';
                        availabilityStatus.className = 'availability-status status-unavailable';
                    }
                });
            }
        });
    </script>
</body>
</html>