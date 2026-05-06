<?php
session_start();

// Check if user is logged in
if (!isset($_SESSION['user']) || !$_SESSION['user']['loggedin']) {
    header('Location: login.php');
    exit();
}

// Get user data from session
$user = $_SESSION['user'];
$name = $user['userName'] ?? 'User';
$user_id = $user['user_id'] ?? '';
$profile_pic = $_SESSION['profile_pic'] ?? '../src/default-profile.png';
?>
<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Dashboard | Freelio</title>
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
            overflow-x: hidden;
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
            background-color: white;
            padding: 20px 35px;
            margin: -35px -35px 35px -35px;
            box-shadow: 0 2px 8px var(--shadow-light);
            z-index: 10;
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
            flex-wrap: wrap;
            gap: 10px;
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
            flex-grow: 1;
        }
        
        .project-actions {
            display: flex;
            justify-content: space-between;
            margin-top: 15px;
            gap: 10px;
        }
        
        /* Recommended Freelancers Section */
        .freelancer-card {
            background-color: white;
            border-radius: 12px;
            padding: 22px;
            box-shadow: 0 3px 10px var(--shadow-light);
            text-align: center;
            transition: var(--transition);
            border: 1px solid rgba(0, 0, 0, 0.05);
            position: relative;
            overflow: hidden;
            display: flex;
            flex-direction: column;
            align-items: center;
            justify-content: space-between;
        }
        
        .freelancer-card:hover {
            transform: translateY(-5px);
            box-shadow: 0 10px 25px var(--shadow-medium);
        }
        
        .freelancer-card:hover .freelancer-img {
            transform: scale(1.05);
        }
        
        .freelancer-img {
            width: 90px;
            height: 90px;
            border-radius: 50%;
            object-fit: cover;
            border: 3px solid var(--soft-cyan);
            margin: 0 auto 15px;
            transition: var(--transition);
            box-shadow: 0 5px 15px var(--shadow-light);
        }
        
        .freelancer-card h5 {
            font-weight: 600;
            margin-bottom: 5px;
            color: var(--primary);
            font-size: 1.1rem;
        }
        
        .freelancer-card .category-badge {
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
        
        .freelancer-card:hover .category-badge {
            background-color: var(--primary);
            color: white;
        }
        
        .rating {
            color: #F6A609;
            margin-bottom: 15px;
            font-size: 0.9rem;
        }
        
        .rating i {
            margin: 0 1px;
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
                grid-template-columns: 1fr;
            }

            .dashboard-header {
                padding: 20px 25px;
            }
        }
        
        @media (max-width: 768px) {
            .dashboard-sidebar {
                transform: translateX(-100%);
                width: 280px;
                padding-top: 20px;
            }
            
            .dashboard-sidebar.active {
                transform: translateX(0);
            }
            
            .dashboard-content {
                margin-left: 0;
                padding: 20px;
            }
            
            .dashboard-header {
                justify-content: space-between;
                padding: 15px 20px;
                margin: -20px -20px 20px -20px;
            }

            .dashboard-header h2 {
                font-size: 1.5rem;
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
            
            .stats-grid {
                grid-template-columns: 1fr;
            }

            .sidebar-header {
                margin-bottom: 25px;
            }

            .sidebar-menu a {
                padding: 12px 20px;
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
        
        /* Animation delays */
        .delay-1 { animation-delay: 0.1s; }
        .delay-2 { animation-delay: 0.2s; }
        .delay-3 { animation-delay: 0.3s; }
        .delay-4 { animation-delay: 0.4s; }
        .delay-5 { animation-delay: 0.5s; }
        .delay-6 { animation-delay: 0.6s; }
        .delay-7 { animation-delay: 0.7s; }
    </style>
</head>
<body>
    <div class="dashboard-container">
        <div class="sidebar-overlay"></div>
        
        <aside class="dashboard-sidebar">
            <div class="sidebar-header">
                <img src="<?= htmlspecialchars($profile_pic) ?>" alt="Client Profile" onerror="this.src='../src/default-profile.png'">
                <h4><?= htmlspecialchars($name) ?></h4>
            </div>
            
            <nav class="sidebar-menu">
                <ul>
                    <li><a href="dashboard.php" class="active"><i class="fas fa-home"></i> Dashboard</a></li>
                    <li><a href="projects.php"><i class="fas fa-briefcase"></i> My Projects</a></li>
                    <li><a href="messages.php"><i class="fas fa-envelope"></i> Messages <span class="notification-badge">3</span></a></li>
                    <li><a href="#"><i class="fas fa-users"></i> Find Freelancers</a></li>
                    <li><a href="#"><i class="fas fa-credit-card"></i> Payments</a></li>
                    <li><a href="userprofilemanage.php"><i class="fas fa-cog"></i> Settings</a></li>
                </ul>
            </nav>
            
            <div class="sidebar-footer">
                <a href="logout.php" class="btn btn-outline-primary w-100"><i class="fas fa-sign-out-alt"></i> Logout</a>
            </div>
        </aside>
        
        <main class="dashboard-content">
            <header class="dashboard-header">
                <h2>Dashboard Overview</h2>
                <div class="user-profile d-none d-md-flex">
                    <img src="<?= htmlspecialchars($profile_pic) ?>" alt="Profile" onerror="this.src='../src/default-profile.png'">
                    <span><?= htmlspecialchars($name) ?></span>
                </div>
                <div class="mobile-menu-toggle d-md-none">
                    <i class="fas fa-bars"></i>
                </div>
            </header>
            
            <section class="stats-grid">
                <div class="stat-card animate delay-2">
                    <i class="fas fa-briefcase"></i>
                    <h3>5</h3>
                    <p>Active Projects</p>
                </div>
                
                <div class="stat-card animate delay-3">
                    <i class="fas fa-check-circle"></i>
                    <h3>12</h3>
                    <p>Completed Projects</p>
                </div>
                
                <div class="stat-card animate delay-4">
                    <i class="fas fa-comments"></i>
                    <h3>12</h3>
                    <p>Unread Messages</p>
                </div>
                
                <div class="stat-card animate delay-5">
                    <i class="fas fa-star"></i>
                    <h3>4.9</h3>
                    <p>Average Rating</p>
                </div>
            </section>
            
            <section class="dashboard-section animate delay-6">
                <div class="section-title">
                    <span>Recent Projects</span>
                    <a href="#">View All <i class="fas fa-arrow-right"></i></a>
                </div>
                
                <div class="projects-grid">
                    <div class="project-card">
                        <h4>E-commerce Website Development</h4>
                        
                        <div class="project-meta">
                            <span><i class="fas fa-user-tie"></i> Sarah Johnson</span>
                            <span><i class="fas fa-tag"></i> Web Development</span>
                            <span><i class="fas fa-calendar-alt"></i> Due: 2025-07-30</span>
                        </div>
                        
                        <span class="project-status status-in-progress">
                            In Progress
                        </span>
                        
                        <div class="progress-container">
                            <div class="progress-bar" style="width: 65%"></div>
                        </div>
                        
                        <p>Building a complete e-commerce solution with custom payment gateway integration and inventory management system.</p>
                        
                        <div class="project-actions">
                            <a href="#" class="btn-custom btn-sm">View Details</a>
                            <a href="#" class="btn btn-outline-primary btn-sm">Message</a>
                        </div>
                    </div>
                    
                    <div class="project-card">
                        <h4>Mobile App UI/UX Design</h4>
                        
                        <div class="project-meta">
                            <span><i class="fas fa-user-tie"></i> Michael Chen</span>
                            <span><i class="fas fa-tag"></i> UI/UX Design</span>
                            <span><i class="fas fa-calendar-alt"></i> Completed: 2025-05-15</span>
                        </div>
                        
                        <span class="project-status status-completed">
                            Completed
                        </span>
                        
                        <div class="progress-container">
                            <div class="progress-bar" style="width: 100%"></div>
                        </div>
                        
                        <p>Redesigning the user interface and experience for our mobile banking application to improve usability and engagement.</p>
                        
                        <div class="project-actions">
                            <a href="#" class="btn-custom btn-sm">View Details</a>
                            <a href="#" class="btn btn-outline-primary btn-sm">Message</a>
                        </div>
                    </div>
                    
                    <div class="project-card">
                        <h4>Content Marketing Strategy</h4>
                        
                        <div class="project-meta">
                            <span><i class="fas fa-user-tie"></i> Emily Rodriguez</span>
                            <span><i class="fas fa-tag"></i> Digital Marketing</span>
                            <span><i class="fas fa-calendar-alt"></i> Due: 2025-08-20</span>
                        </div>
                        
                        <span class="project-status status-pending">
                            Pending
                        </span>
                        
                        <div class="progress-container">
                            <div class="progress-bar" style="width: 10%"></div>
                        </div>
                        
                        <p>Developing a comprehensive 6-month content strategy to increase brand awareness and customer engagement.</p>
                        
                        <div class="project-actions">
                            <a href="#" class="btn-custom btn-sm">View Details</a>
                            <a href="#" class="btn btn-outline-primary btn-sm">Message</a>
                        </div>
                    </div>
                </div>
            </section>           
            
            <section class="dashboard-section animate delay-7">
                <div class="section-title">
                    <span>Recommended Freelancers</span>
                    <a href="#">View All <i class="fas fa-arrow-right"></i></a>
                </div>                
                <div class="projects-grid">
                    <div class="freelancer-card">
                        <img src="https://randomuser.me/api/portraits/women/44.jpg" alt="Alexandra Parker" class="freelancer-img">
                        <h5>Alexandra Parker</h5>
                        <span class="category-badge">Full Stack Development</span>
                        <div class="rating">
                            <i class="fas fa-star"></i>
                            <i class="fas fa-star"></i>
                            <i class="fas fa-star"></i>
                            <i class="fas fa-star"></i>
                            <i class="fas fa-star-half-alt"></i>
                            <span>(28)</span>
                        </div>
                        <p>Senior full-stack developer with 8+ years experience in React, Node.js, and cloud architecture.</p>
                        <div class="d-flex justify-content-between w-100">
                            <a href="#" class="btn-custom btn-sm">View Profile</a>
                            <a href="#" class="btn btn-outline-primary btn-sm">Hire</a>
                        </div>
                    </div>                    
                    <div class="freelancer-card">
                        <img src="https://randomuser.me/api/portraits/men/22.jpg" alt="David Kim" class="freelancer-img">
                        <h5>David Kim</h5>
                        <span class="category-badge">Graphic Design</span>
                        <div class="rating">
                            <i class="fas fa-star"></i>
                            <i class="fas fa-star"></i>
                            <i class="fas fa-star"></i>
                            <i class="fas fa-star"></i>
                            <i class="fas fa-star"></i>
                            <span>(42)</span>
                        </div>
                        <p>Award-winning graphic designer specializing in branding and visual identity systems.</p>
                        <div class="d-flex justify-content-between w-100">
                            <a href="#" class="btn-custom btn-sm">View Profile</a>
                            <a href="#" class="btn btn-outline-primary btn-sm">Hire</a>
                        </div>
                    </div>                    
                    <div class="freelancer-card">
                        <img src="https://randomuser.me/api/portraits/women/33.jpg" alt="Sophia Martinez" class="freelancer-img">
                        <h5>Sophia Martinez</h5>
                        <span class="category-badge">Digital Marketing</span>
                        <div class="rating">
                            <i class="fas fa-star"></i>
                            <i class="fas fa-star"></i>
                            <i class="fas fa-star"></i>
                            <i class="fas fa-star"></i>
                            <i class="far fa-star"></i>
                            <span>(17)</span>
                        </div>
                        <p>Digital marketing expert with proven track record in SEO, PPC, and social media campaigns.</p>
                        <div class="d-flex justify-content-between w-100">
                            <a href="#" class="btn-custom btn-sm">View Profile</a>
                            <a href="#" class="btn btn-outline-primary btn-sm">Hire</a>
                        </div>
                    </div>
                </div>
            </section>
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
        });
    </script>
</body>
</html>