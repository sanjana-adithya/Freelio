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
// Check database connection
if (!$conp) {
    die("Database connection failed: " . mysqli_connect_error());
}

// Handle status change
if ($_SERVER['REQUEST_METHOD'] === 'POST' && isset($_POST['change_status'])) {
    $freelancer_id = (int)$_POST['freelancer_id'];
    $new_status = trim($_POST['new_status']);
    
    // Validate status value
    $allowed_statuses = ['pending', 'active', 'inactive'];
    if (!in_array($new_status, $allowed_statuses)) {
        $_SESSION['message'] = "Invalid status value!";
        $_SESSION['message_type'] = "danger";
        header("Location: freelancersmanage.php");
        exit;
    }
    
    // Update status in database
    $stmt = mysqli_prepare($conp, "UPDATE freelancers SET status = ? WHERE freelancers_id = ?");
    if (!$stmt) {
        $_SESSION['message'] = "Error preparing statement: " . mysqli_error($conp);
        $_SESSION['message_type'] = "danger";
        header("Location: freelancersmanage.php");
        exit;
    }
    
    mysqli_stmt_bind_param($stmt, 'si', $new_status, $freelancer_id);
    
    if (mysqli_stmt_execute($stmt)) {
        $_SESSION['message'] = "Freelancer status updated successfully!";
        $_SESSION['message_type'] = "success";
    } else {
        $_SESSION['message'] = "Error updating status: " . mysqli_stmt_error($stmt);
        $_SESSION['message_type'] = "danger";
    }
    
    mysqli_stmt_close($stmt);
    header("Location: freelancersmanage.php");
    exit;
}

// Get sort parameters
$sort_column = $_GET['sort'] ?? 'status';
$sort_order = $_GET['order'] ?? 'desc';

// Validate sort parameters
$valid_columns = ['name', 'email', 'category_name', 'create_at', 'status'];
if (!in_array($sort_column, $valid_columns)) {
    $sort_column = 'status';
}

$sort_order = strtolower($sort_order) === 'asc' ? 'ASC' : 'DESC';

// Get all freelancers with sorting
$query = "SELECT f.*, c.name as category_name 
          FROM freelancers f
          LEFT JOIN categories c ON f.category_id = c.category_id
          ORDER BY 
            CASE WHEN status = 'pending' THEN 0 ELSE 1 END, 
            $sort_column $sort_order";
$result = mysqli_query($conp, $query);

if (!$result) {
    die("Database query failed: " . mysqli_error($conp));
}

// Get admin name from session
$adminName = $_SESSION['admin']['name'] ?? 'Admin';
?>
<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Admin - Manage Freelancers | Freelio</title>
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
        
        .status-inactive {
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
        
        /* FREELANCER MANAGEMENT STYLES */
        .manage-title {
            position: relative;
            font-size: 1.8rem;
            font-weight: 700;
            color: var(--primary);
            margin-bottom: 30px;
            display: inline-block;
            width: 100%;
            text-align: center;
        }
        
        .manage-title::after {
            content: '';
            position: absolute;
            width: 80px;
            height: 4px;
            background: var(--accent);
            bottom: -15px;
            left: 50%;
            transform: translateX(-50%);
            border-radius: 2px;
        }
        
        .search-container {
            max-width: 800px;
            margin: 0 auto 50px;
            position: relative;
        }
        
        .search-input-container {
            position: relative;
            width: 100%;
        }
        
        .search-input {
            width: 100%;
            padding: 15px 50px 15px 25px;
            border-radius: 50px;
            border: 2px solid var(--soft-cyan);
            font-size: 16px;
            transition: all 0.3s ease;
            box-shadow: 0 4px 15px rgba(0, 0, 0, 0.05);
        }
        
        .search-input:focus {
            outline: none;
            border-color: var(--accent);
            box-shadow: 0 4px 20px rgba(18, 153, 144, 0.2);
        }
        
        .search-icon {
            position: absolute;
            right: 20px;
            top: 50%;
            transform: translateY(-50%);
            color: var(--text-light);
            pointer-events: none;
        }
        
        .clear-search {
            position: absolute;
            right: 50px;
            top: 50%;
            transform: translateY(-50%);
            color: var(--text-light);
            cursor: pointer;
            opacity: 0;
            transition: opacity 0.3s ease;
        }
        
        .clear-search:hover {
            color: var(--primary);
        }
        
        .table-responsive {
            background: white;
            border-radius: 16px;
            box-shadow: 0 5px 15px var(--shadow-light);
            padding: 25px;
            overflow-x: auto;
        }
        
        .table {
            margin-bottom: 0;
            width: 100%;
        }
        
        .table thead th {
            background-color: var(--primary);
            color: white;
            border: none;
            padding: 15px;
            font-weight: 600;
        }
        
        .table tbody tr {
            transition: all 0.3s ease;
        }
        
        .table tbody tr:hover {
            background-color: rgba(144, 209, 202, 0.1);
        }
    
        
        .form-select {
            border-radius: 6px;
            border: 1px solid var(--soft-cyan);
            transition: all 0.3s ease;
            padding: 8px 15px;
        }
        
        .form-select:focus {
            border-color: var(--accent);
            box-shadow: 0 0 0 0.25rem rgba(18, 153, 144, 0.25);
        }
        
        .btn-view {
            background-color: var(--primary);
            border: none;
            padding: 8px 16px;
            border-radius: 6px;
            transition: all 0.3s ease;
            color: white;
            text-decoration: none;
            display: inline-flex;
            align-items: center;
            gap: 5px;
        }
        
        .btn-view:hover {
            background-color: var(--accent);
            transform: translateY(-2px);
            box-shadow: 0 8px 20px rgba(18, 153, 144, 0.4);
            color: white;
        }
        
        .profile-img {
            width: 40px;
            height: 40px;
            border-radius: 50%;
            object-fit: cover;
            margin-right: 10px;
            background-color: #f0f0f0;
            display: block;
        }
        
        .profile-img-container {
            display: flex;
            align-items: center;
        }
        
        @media (max-width: 768px) {
            .table thead {
                display: none;
            }
            
            .table, .table tbody, .table tr, .table td {
                display: block;
                width: 100%;
            }
            
            .table tr {
                margin-bottom: 20px;
                border-radius: 8px;
                box-shadow: 0 2px 4px rgba(0, 0, 0, 0.1);
                padding: 10px;
            }
            
            .table td {
                text-align: right;
                padding-left: 50%;
                position: relative;
                border-bottom: 1px solid #eee;
            }
            
            .table td::before {
                content: attr(data-label);
                position: absolute;
                left: 15px;
                width: 45%;
                padding-right: 10px;
                font-weight: 600;
                text-align: left;
                color: var(--primary);
            }
            
            .action-form {
                flex-direction: column;
                align-items: flex-end;
            }
            
            .form-select {
                width: 100%;
                margin-top: 5px;
            }
        }

        .action-form {
            display: flex;
            gap: 10px;
            align-items: center;
            flex-wrap: wrap;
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
        
        .status-dropdown option {
            padding: 8px;
        }
        
        .btn-view, .btn-save {
            background-color: var(--primary);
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
        
        .btn-save {
            background-color: var(--success);
            display: none; /* Hidden by default */
        }
        
        .btn-view:hover, .btn-save:hover {
            transform: translateY(-2px);
            box-shadow: 0 8px 20px rgba(18, 153, 144, 0.4);
        }
        
        .btn-save:hover {
            background-color: #2d8c5a;
        }
        
        .sortable-header {
            cursor: pointer;
            position: relative;
            padding-right: 25px !important;
        }
        
        .sortable-header:hover {
            background-color: rgba(9, 107, 104, 0.1);
        }
        
        .sort-icon {
            position: absolute;
            right: 8px;
            top: 50%;
            transform: translateY(-50%);
            color: var(--text-light);
            font-size: 0.8rem;
        }
        
        .row-number {
            font-weight: 600;
            color: var(--text-medium);
        }
        
        /* [Rest of the previous CSS styles remain exactly the same] */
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
            
            <h1 class="manage-title">Manage Freelancers</h1>
            
            <div class="search-container">
                <div class="search-input-container">
                    <input type="text" class="search-input" placeholder="Search freelancers...">
                    <span class="clear-search"><i class="fas fa-times"></i></span>
                    <i class="fas fa-search search-icon"></i>
                </div>
            </div>
            
            <?php if (isset($_SESSION['message'])): ?>
                <div class="alert alert-<?= $_SESSION['message_type'] ?> alert-dismissible fade show">
                    <?= $_SESSION['message'] ?>
                    <button type="button" class="btn-close" data-bs-dismiss="alert" aria-label="Close"></button>
                </div>
                <?php unset($_SESSION['message'], $_SESSION['message_type']); ?>
            <?php endif; ?>
            
            <div class="table-responsive">
                <table class="table table-hover">
                    <thead>
                        <tr>
                            <th>No</th>
                            <th>Profile</th>
                            <th class="sortable-header" onclick="sortTable('name')">
                                Name
                                <span class="sort-icon">
                                    <?php if ($sort_column === 'name'): ?>
                                        <i class="fas fa-sort-<?= $sort_order === 'ASC' ? 'up' : 'down' ?>"></i>
                                    <?php else: ?>
                                        <i class="fas fa-sort"></i>
                                    <?php endif; ?>
                                </span>
                            </th>
                            <th>Email</th>
                            <th class="sortable-header" onclick="sortTable('category_name')">
                                Category
                                <span class="sort-icon">
                                    <?php if ($sort_column === 'category_name'): ?>
                                        <i class="fas fa-sort-<?= $sort_order === 'ASC' ? 'up' : 'down' ?>"></i>
                                    <?php else: ?>
                                        <i class="fas fa-sort"></i>
                                    <?php endif; ?>
                                </span>
                            </th>
                            <th class="sortable-header" onclick="sortTable('create_at')">
                                Registered
                                <span class="sort-icon">
                                    <?php if ($sort_column === 'create_at'): ?>
                                        <i class="fas fa-sort-<?= $sort_order === 'ASC' ? 'up' : 'down' ?>"></i>
                                    <?php else: ?>
                                        <i class="fas fa-sort"></i>
                                    <?php endif; ?>
                                </span>
                            </th>
                            <th class="sortable-header" onclick="sortTable('status')">
                                Status
                                <span class="sort-icon">
                                    <?php if ($sort_column === 'status'): ?>
                                        <i class="fas fa-sort-<?= $sort_order === 'ASC' ? 'up' : 'down' ?>"></i>
                                    <?php else: ?>
                                        <i class="fas fa-sort"></i>
                                    <?php endif; ?>
                                </span>
                            </th>
                            <th>Actions</th>
                        </tr>
                    </thead>
                    <tbody>
                        <?php 
                        $counter = 1;
                        while ($freelancer = mysqli_fetch_assoc($result)): 
                            $current_status = strtolower(trim($freelancer['status']));
                            
                            // Handle profile picture with proper path and fallback
                            $profile_img_path = '';
                            $default_img = 'https://via.placeholder.com/40';
                            
                            if (!empty($freelancer['profile_pic'])) {
                                // Sanitize the filename
                                $safe_filename = htmlspecialchars(basename($freelancer['profile_pic']));
                                $profile_img_path = '../Freelancer/uploads/' . $safe_filename;
                                
                                // Verify the file exists and is readable
                                if (!file_exists($profile_img_path) || !is_readable($profile_img_path)) {
                                    $profile_img_path = $default_img;
                                }
                            } else {
                                $profile_img_path = $default_img;
                            }
                        ?>
                            <tr>
                                <td data-label="No" class="row-number"><?= str_pad($counter++, 2, '0', STR_PAD_LEFT) ?></td>
                                <td data-label="Profile">
                                    <div class="profile-img-container">
                                        <img src="<?= $profile_img_path ?>" 
                                             alt="Profile" 
                                             class="profile-img"
                                             onerror="this.src='<?= $default_img ?>'">
                                    </div>
                                </td>
                                <td data-label="Name"><?= htmlspecialchars($freelancer['name']) ?></td>
                                <td data-label="Email"><?= htmlspecialchars($freelancer['email']) ?></td>
                                <td data-label="Category"><?= htmlspecialchars($freelancer['category_name'] ?? 'N/A') ?></td>
                                <td data-label="Registered"><?= date('M d, Y', strtotime($freelancer['create_at'])) ?></td>
                                <td data-label="Status">
                                    <span class="status-badge status-<?= $current_status ?>">
                                        <?= ucfirst($current_status) ?>
                                    </span>
                                </td>
                                <td data-label="Actions">
                                    <div class="action-form">
                                        <form method="POST" class="status-form">
                                            <input type="hidden" name="freelancer_id" value="<?= $freelancer['freelancers_id'] ?>">
                                            <select name="new_status" class="status-dropdown" data-original-status="<?= $current_status ?>">
                                                <option value="pending" <?= $current_status === 'pending' ? 'selected' : '' ?>>Pending</option>
                                                <option value="active" <?= $current_status === 'active' ? 'selected' : '' ?>>Active</option>
                                                <option value="inactive" <?= $current_status === 'inactive' ? 'selected' : '' ?>>Inactive</option>
                                            </select>
                                            <input type="hidden" name="change_status" value="1">
                                            <button type="submit" class="btn-save" style="display: none;">
                                                <i class="fas fa-save"></i> Save
                                            </button>
                                        </form>
                                        <a href="fprofile.php?id=<?= $freelancer['freelancers_id'] ?>" class="btn-view">
                                            <i class="fas fa-eye"></i> View
                                        </a>
                                    </div>
                                </td>
                            </tr>
                        <?php endwhile; ?>
                    </tbody>
                </table>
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
            
            // Search functionality
            document.querySelector('.search-input').addEventListener('input', function(e) {
                const searchTerm = e.target.value.toLowerCase();
                const rows = document.querySelectorAll('tbody tr');
                
                rows.forEach(row => {
                    const text = row.textContent.toLowerCase();
                    if (text.includes(searchTerm)) {
                        row.style.display = '';
                    } else {
                        row.style.display = 'none';
                    }
                });
            });
            
            // Clear search
            document.querySelector('.clear-search').addEventListener('click', function() {
                const searchInput = document.querySelector('.search-input');
                searchInput.value = '';
                searchInput.dispatchEvent(new Event('input'));
                this.style.opacity = '0';
            });
            
            // Show/hide clear button based on input
            document.querySelector('.search-input').addEventListener('input', function() {
                const clearBtn = document.querySelector('.clear-search');
                clearBtn.style.opacity = this.value ? '1' : '0';
            });
            
            // Status dropdown change handler
            document.querySelectorAll('.status-dropdown').forEach(dropdown => {
                dropdown.addEventListener('change', function() {
                    const form = this.closest('.status-form');
                    const saveBtn = form.querySelector('.btn-save');
                    const originalStatus = this.dataset.originalStatus;
                    
                    if (this.value !== originalStatus) {
                        saveBtn.style.display = 'inline-block';
                    } else {
                        saveBtn.style.display = 'none';
                    }
                });
            });
            
            // Sort table function
            window.sortTable = function(column) {
                const url = new URL(window.location.href);
                const currentSort = url.searchParams.get('sort');
                const currentOrder = url.searchParams.get('order');
                
                let newOrder = 'asc';
                if (currentSort === column && currentOrder === 'asc') {
                    newOrder = 'desc';
                }
                
                url.searchParams.set('sort', column);
                url.searchParams.set('order', newOrder);
                window.location.href = url.toString();
            };
            
            // Animate table rows on load
            const rows = document.querySelectorAll('tbody tr');
            rows.forEach((row, index) => {
                setTimeout(() => {
                    row.style.opacity = '1';
                    row.style.transform = 'translateY(0)';
                }, index * 50);
            });
        });
    </script>
</body>
</html>
<?php
// Close database connection
mysqli_close($conp);
?>