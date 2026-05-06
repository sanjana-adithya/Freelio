<?php
session_start();

// Check if admin is logged in
if (!isset($_SESSION['admin'])) {
    header('Location: login.php');
    exit();
}

// Get admin name from session
$adminName = $_SESSION['admin']['name'] ?? 'Admin';

// Include database connection
require_once '../connection.php';

// Initialize counts
$totalUsers = 0;
$freelancerCount = 0;
$clientCount = 0;
$totalRevenue = 0;

// Get freelancer count
$freelancerQuery = "SELECT COUNT(*) AS count FROM freelancers";
$freelancerResult = mysqli_query($conp, $freelancerQuery);
if ($freelancerResult) {
    $freelancerData = mysqli_fetch_assoc($freelancerResult);
    $freelancerCount = $freelancerData['count'];
}

// Get client count
$clientQuery = "SELECT COUNT(*) AS count FROM user";
$clientResult = mysqli_query($conp, $clientQuery);
if ($clientResult) {
    $clientData = mysqli_fetch_assoc($clientResult);
    $clientCount = $clientData['count'];
}

// Calculate total users
$totalUsers = $freelancerCount + $clientCount;

// Get total revenue (if transactions table exists)
// $revenueQuery = "SELECT SUM(amount) AS total FROM transactions";
// $revenueResult = mysqli_query($conp, $revenueQuery);
// if ($revenueResult) {
//     $revenueData = mysqli_fetch_assoc($revenueResult);
//     $totalRevenue = $revenueData['total'] ?? 0;
// }
?>
<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Admin Dashboard | Freelio</title>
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
        
        /* Table Styles */
        .admin-table {
            width: 100%;
            border-collapse: collapse;
        }
        
        .admin-table th {
            background-color: var(--primary-light);
            color: var(--primary);
            font-weight: 600;
            text-align: left;
            padding: 12px 15px;
            border-bottom: 2px solid var(--primary);
        }
        
        .admin-table td {
            padding: 12px 15px;
            border-bottom: 1px solid rgba(0, 0, 0, 0.05);
        }
        
        .admin-table tr:last-child td {
            border-bottom: none;
        }
        
        .admin-table tr:hover {
            background-color: rgba(9, 107, 104, 0.03);
        }
        
        .status-badge {
            padding: 6px 12px;
            border-radius: 20px;
            font-size: 0.85rem;
            font-weight: 600;
        }
        
        .status-active {
            background-color: #D4EDDA;
            color: #155724;
        }
        
        .status-pending {
            background-color: #FFF3CD;
            color: #856404;
        }
        
        .status-suspended {
            background-color: #F8D7DA;
            color: #721C24;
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
            
            .header-info {
                flex: 1;
            }
            
            .greeting {
                font-size: 1.2rem;
            }
            
            #time {
                font-size: 1.4rem;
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
        
        /* System Overview Cards */
        .system-card {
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
            margin-bottom: 25px;
        }
        
        .system-card:hover {
            transform: translateY(-5px);
            box-shadow: 0 10px 25px var(--shadow-medium);
            border-color: var(--soft-cyan);
        }
        
        .system-card h5 {
            font-weight: 600;
            margin-bottom: 15px;
            color: var(--primary);
            font-size: 1.1rem;
        }
        
        .system-card .progress-container {
            width: 100%;
            background-color: #EDF2F7;
            border-radius: 10px;
            margin-bottom: 18px;
            height: 10px;
            overflow: hidden;
        }
        
        .system-card .progress-bar {
            height: 100%;
            border-radius: 10px;
            background: linear-gradient(to right, var(--primary), var(--accent));
            transition: width 0.6s ease;
            position: relative;
        }
        
        .system-card .progress-bar::after {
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
        
        .system-meta {
            display: flex;
            justify-content: space-between;
            font-size: 0.9rem;
            color: var(--text-light);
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
                    <li><a href="dashboard.php" class="active"><i class="fas fa-chart-line"></i> Dashboard</a></li>
                    <li><a href="freelancersmanage.php"><i class="fas fa-user-tie"></i> Freelancers</a></li>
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
            
            <section class="stats-grid">
                <div class="stat-card animate delay-2">
                    <i class="fas fa-users"></i>
                    <h3><?php echo $totalUsers; ?></h3>
                    <p>Total Users</p>
                </div>
                
                <div class="stat-card animate delay-3">
                    <i class="fas fa-user-tie"></i>
                    <h3><?php echo $freelancerCount; ?></h3>
                    <p>Freelancers</p>
                </div>
                
                <div class="stat-card animate delay-4">
                    <i class="fas fa-building"></i>
                    <h3><?php echo $clientCount; ?></h3>
                    <p>Clients</p>
                </div>
                
                <div class="stat-card animate delay-5">
                    <i class="fas fa-money-bill-wave"></i>
                    <h3>$<?php echo number_format($totalRevenue, 2); ?></h3>
                    <p>Total Revenue</p>
                </div>
            </section>
            
            <div class="row">
                <div class="col-lg-7">
                    <section class="dashboard-section animate delay-6">
                        <div class="section-title">
                            <span>Recent Activities</span>
                            <a href="#">View All <i class="fas fa-arrow-right"></i></a>
                        </div>
                        
                        <div class="table-responsive">
                            <table class="admin-table">
                                <thead>
                                    <tr>
                                        <th>User</th>
                                        <th>Activity</th>
                                        <th>Time</th>
                                        <th>Status</th>
                                    </tr>
                                </thead>
                                <tbody>
                                    <tr>
                                        <td>Alex Johnson</td>
                                        <td>Completed project "E-commerce Website"</td>
                                        <td>2 hours ago</td>
                                        <td><span class="status-badge status-active">Completed</span></td>
                                    </tr>
                                    <tr>
                                        <td>Sarah Williams</td>
                                        <td>New project posted</td>
                                        <td>3 hours ago</td>
                                        <td><span class="status-badge status-pending">Pending</span></td>
                                    </tr>
                                    <tr>
                                        <td>Michael Chen</td>
                                        <td>Updated profile information</td>
                                        <td>5 hours ago</td>
                                        <td><span class="status-badge status-active">Updated</span></td>
                                    </tr>
                                    <tr>
                                        <td>TechCorp Inc.</td>
                                        <td>Posted a new job</td>
                                        <td>7 hours ago</td>
                                        <td><span class="status-badge status-active">Live</span></td>
                                    </tr>
                                    <tr>
                                        <td>Emma Rodriguez</td>
                                        <td>Withdrew $1,200</td>
                                        <td>9 hours ago</td>
                                        <td><span class="status-badge status-active">Processed</span></td>
                                    </tr>
                                </tbody>
                            </table>
                        </div>
                    </section>
                    
                    <section class="dashboard-section animate delay-7">
                        <div class="section-title">
                            <span>Pending Approvals</span>
                            <a href="#">View All <i class="fas fa-arrow-right"></i></a>
                        </div>
                        
                        <div class="table-responsive">
                            <table class="admin-table">
                                <thead>
                                    <tr>
                                        <th>Name</th>
                                        <th>Type</th>
                                        <th>Request Date</th>
                                        <th>Action</th>
                                    </tr>
                                </thead>
                                <tbody>
                                    <tr>
                                        <td>John Smith</td>
                                        <td>Freelancer Registration</td>
                                        <td>Today</td>
                                        <td>
                                            <button class="btn btn-outline-primary btn-sm">Review</button>
                                        </td>
                                    </tr>
                                    <tr>
                                        <td>Innovate Solutions</td>
                                        <td>Client Registration</td>
                                        <td>Yesterday</td>
                                        <td>
                                            <button class="btn btn-outline-primary btn-sm">Review</button>
                                        </td>
                                    </tr>
                                    <tr>
                                        <td>Digital Design Pro</td>
                                        <td>Project Submission</td>
                                        <td>Yesterday</td>
                                        <td>
                                            <button class="btn btn-outline-primary btn-sm">Review</button>
                                        </td>
                                    </tr>
                                    <tr>
                                        <td>Lisa Anderson</td>
                                        <td>Withdrawal Request</td>
                                        <td>2 days ago</td>
                                        <td>
                                            <button class="btn btn-outline-primary btn-sm">Approve</button>
                                        </td>
                                    </tr>
                                </tbody>
                            </table>
                        </div>
                    </section>
                </div>
                
                <div class="col-lg-5">
                    <section class="dashboard-section animate delay-6">
                        <div class="section-title">
                            <span>System Overview</span>
                        </div>
                        
                        <div class="system-card">
                            <h5>Server Utilization</h5>
                            <div class="progress-container">
                                <div class="progress-bar" style="width: 65%"></div>
                            </div>
                            <div class="system-meta">
                                <span>Current Usage</span>
                                <span>65%</span>
                            </div>
                        </div>
                        
                        <div class="system-card">
                            <h5>Database Performance</h5>
                            <div class="progress-container">
                                <div class="progress-bar" style="width: 42%"></div>
                            </div>
                            <div class="system-meta">
                                <span>Load</span>
                                <span>42%</span>
                            </div>
                        </div>
                        
                        <div class="system-card">
                            <h5>Storage Capacity</h5>
                            <div class="progress-container">
                                <div class="progress-bar" style="width: 78%"></div>
                            </div>
                            <div class="system-meta">
                                <span>Used: 1.2TB/1.5TB</span>
                                <span>78%</span>
                            </div>
                        </div>
                    </section>
                    
                    <section class="dashboard-section animate delay-7">
                        <div class="section-title">
                            <span>Recent Transactions</span>
                        </div>
                        
                        <div class="table-responsive">
                            <table class="admin-table">
                                <thead>
                                    <tr>
                                        <th>User</th>
                                        <th>Amount</th>
                                        <th>Type</th>
                                        <th>Date</th>
                                    </tr>
                                </thead>
                                <tbody>
                                    <tr>
                                        <td>David Wilson</td>
                                        <td>$1,200</td>
                                        <td>Withdrawal</td>
                                        <td>Today</td>
                                    </tr>
                                    <tr>
                                        <td>TechCorp Inc.</td>
                                        <td>$3,500</td>
                                        <td>Deposit</td>
                                        <td>Today</td>
                                    </tr>
                                    <tr>
                                        <td>Sarah Johnson</td>
                                        <td>$850</td>
                                        <td>Withdrawal</td>
                                        <td>Yesterday</td>
                                    </tr>
                                    <tr>
                                        <td>DesignHub LLC</td>
                                        <td>$2,100</td>
                                        <td>Deposit</td>
                                        <td>Yesterday</td>
                                    </tr>
                                </tbody>
                            </table>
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
                    const elementPosition = element.getBoundingClientRect().top;
                    const windowHeight = window.innerHeight;
                    
                    if (elementPosition < windowHeight - 100) {
                        element.style.opacity = '1';
                        element.style.transform = 'translateY(0)';
                    }
                });
            };
            
            animateOnScroll();
            window.addEventListener('scroll', animateOnScroll);
            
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
        });
    </script>
</body>
</html>
