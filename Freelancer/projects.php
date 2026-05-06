<?php
session_start();

// Check if user is logged in
if (!isset($_SESSION['user'])) {
    header('Location: login.php');
    exit();
}

// Include database connection
require_once '../connection.php';

// Get user data from session
$user = $_SESSION['user'];
$freelancer_id = $user['user_id'] ?? null;
$name = $user['name'] ?? 'User';
$profilePic = $user['profile_pic'] ?? 'https://randomuser.me/api/portraits/men/32.jpg';

// Fetch user's projects from database
$projects = [];
$error_message = null;
$success_message = null;

if ($freelancer_id) {
    $query = "SELECT p.*, g.title, g.description as gig_description, g.category_id, 
                     u.name as client_name, u.profile_pic as client_pic,
                     c.name as category_name
              FROM project p
              JOIN gigs g ON p.gig_id = g.gig_id
              JOIN user u ON p.user_id = u.user_id
              JOIN categories c ON g.category_id = c.category_id
              WHERE p.freelancers_id = ?
              ORDER BY p.start_date DESC";
    
    $stmt = mysqli_prepare($conp, $query);
    
    if ($stmt) {
        mysqli_stmt_bind_param($stmt, "i", $freelancer_id);
        mysqli_stmt_execute($stmt);
        $result = mysqli_stmt_get_result($stmt);
        
        while ($row = mysqli_fetch_assoc($result)) {
            // Calculate days remaining
            $end_date = new DateTime($row['end_date']);
            $today = new DateTime();
            $interval = $today->diff($end_date);
            $days_remaining = $interval->format('%r%a');
            
            $row['days_remaining'] = $days_remaining;
            $projects[] = $row;
        }
        
        mysqli_stmt_close($stmt);
    } else {
        $error_message = "Database error: " . htmlspecialchars(mysqli_error($conp));
    }
}

// Handle status update
if ($_SERVER['REQUEST_METHOD'] === 'POST' && isset($_POST['update_status'])) {
    $project_id = $_POST['project_id'];
    $new_status = $_POST['new_status'];
    
    $update_query = "UPDATE project SET status = ? WHERE project_id = ? AND freelancers_id = ?";
    $stmt = mysqli_prepare($conp, $update_query);
    
    if ($stmt) {
        mysqli_stmt_bind_param($stmt, "sii", $new_status, $project_id, $freelancer_id);
        if (mysqli_stmt_execute($stmt)) {
            // Refresh the page to show updated status
            header("Location: projects.php");
            exit();
        } else {
            $error_message = "Failed to update status: " . htmlspecialchars(mysqli_stmt_error($stmt));
        }
        mysqli_stmt_close($stmt);
    } else {
        $error_message = "Database error: " . htmlspecialchars(mysqli_error($conp));
    }
}

// Handle project submission
if ($_SERVER['REQUEST_METHOD'] === 'POST' && isset($_POST['project_id']) && isset($_FILES['project_file'])) {
    $project_id = $_POST['project_id'];
    $gig_id = $_POST['gig_id'];
    $user_id = $_POST['user_id'];
    $submission_message = $_POST['submission_message'] ?? '';
    
    // Define upload directory and allowed file types
    $upload_dir = '../Uploads/project_submissions/';
    $allowed_extensions = ['zip', 'rar', 'pdf', 'doc', 'docx', 'jpg', 'jpeg', 'png', 'txt', 'xlsx', 'pptx'];
    $max_file_size = 100 * 1024 * 1024; // 100MB
    
    // Create upload directory if it doesn't exist
    if (!file_exists($upload_dir)) {
        mkdir($upload_dir, 0755, true);
    }
    
    // Process file upload
    $file_name = $_FILES['project_file']['name'];
    $file_tmp_name = $_FILES['project_file']['tmp_name'];
    $file_size = $_FILES['project_file']['size'];
    $file_error = $_FILES['project_file']['error'];
    $file_ext = strtolower(pathinfo($file_name, PATHINFO_EXTENSION));
    
    // Validate file
    if ($file_error !== UPLOAD_ERR_OK) {
        $error_message = "File upload error: " . getUploadError($file_error);
    } elseif (!in_array($file_ext, $allowed_extensions)) {
        $error_message = "Invalid file type. Allowed types: " . implode(', ', $allowed_extensions);
    } elseif ($file_size > $max_file_size) {
        $error_message = "File size too large. Maximum allowed is 100MB.";
    } else {
        // Generate unique filename
        $new_file_name = uniqid('submission_', true) . '.' . $file_ext;
        $file_destination = $upload_dir . $new_file_name;
        
        // Move uploaded file
        if (move_uploaded_file($file_tmp_name, $file_destination)) {
            // Insert into database
            $insert_query = "INSERT INTO project_submissions (freelancer_id, user_id, submission_file_path, submission_message, submitted_at) 
                             VALUES (?, ?, ?, ?, NOW())";
            $stmt = mysqli_prepare($conp, $insert_query);
            
            if ($stmt) {
                mysqli_stmt_bind_param($stmt, "iiss", $freelancer_id, $user_id, $new_file_name, $submission_message);
                if (mysqli_stmt_execute($stmt)) {
                    $success_message = "Project submitted successfully!";
                    // Update project status to completed if not already
                    $update_query = "UPDATE project SET status = 'Completed' WHERE project_id = ?";
                    $stmt_update = mysqli_prepare($conp, $update_query);
                    mysqli_stmt_bind_param($stmt_update, "i", $project_id);
                    mysqli_stmt_execute($stmt_update);
                    mysqli_stmt_close($stmt_update);
                    
                    // Refresh to show updated data
                    header("Location: projects.php");
                    exit();
                } else {
                    $error_message = "Database error: " . htmlspecialchars(mysqli_stmt_error($stmt));
                    // Remove uploaded file if database insert failed
                    unlink($file_destination);
                }
                mysqli_stmt_close($stmt);
            } else {
                $error_message = "Database error: " . htmlspecialchars(mysqli_error($conp));
                unlink($file_destination);
            }
        } else {
            $error_message = "Failed to move uploaded file. Please try again.";
        }
    }
}

// Function to get upload error messages
function getUploadError($error_code) {
    switch ($error_code) {
        case UPLOAD_ERR_INI_SIZE:
        case UPLOAD_ERR_FORM_SIZE:
            return "File is too large.";
        case UPLOAD_ERR_PARTIAL:
            return "File was only partially uploaded.";
        case UPLOAD_ERR_NO_FILE:
            return "No file was uploaded.";
        case UPLOAD_ERR_NO_TMP_DIR:
            return "Missing temporary folder.";
        case UPLOAD_ERR_CANT_WRITE:
            return "Failed to write file to disk.";
        case UPLOAD_ERR_EXTENSION:
            return "File upload stopped by extension.";
        default:
            return "Unknown upload error.";
    }
}

// Get unread message count for notification badge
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

// Function to get client profile picture path
function getClientProfilePicPath($profile_pic_path) {
    $default_profile_pic = '../src/profile_placeholder.png';

    if (empty($profile_pic_path)) {
        return $default_profile_pic;
    }
    
    $profile_pic_path = ltrim($profile_pic_path, '/');

    $possible_full_paths = [
        $profile_pic_path,
        '../uploads/' . $profile_pic_path,
        '../user/uploads/' . basename($profile_pic_path),
        '../uploads/profile_pics/' . basename($profile_pic_path),
    ];
    
    foreach ($possible_full_paths as $path) {
        $path_cleaned = str_replace('//', '/', $path);
        if (file_exists($path_cleaned) && is_readable($path_cleaned)) {
            return $path_cleaned;
        }
    }
    
    return $default_profile_pic;
}
?>

<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>My Projects | Freelio</title>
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
        
        /* Stats Cards */
        .stats-grid {
            display: grid;
            grid-template-columns: repeat(auto-fit, minmax(240px, 1fr));
            gap: 25px;
            margin-bottom: 35px;
        }
        
        .stat-card {
            background-color: white;
            border-radius: 12px;
            padding: 25px;
            box-shadow: 0 5px 15px var(--shadow-light);
            transition: var(--transition);
            position: relative;
            overflow: hidden;
            border: 1px solid rgba(0, 0, 0, 0.05);
        }
        
        .stat-card:hover {
            transform: translateY(-5px);
            box-shadow: 0 10px 25px var(--shadow-medium);
        }
        
        .stat-card h3 {
            font-size: 2.2rem;
            font-weight: 700;
            color: var(--primary);
            margin-bottom: 5px;
        }
        
        .stat-card p {
            color: var(--text-light);
            font-size: 0.95rem;
        }
        
        .stat-card i {
            position: absolute;
            top: 25px;
            right: 25px;
            font-size: 2.5rem;
            color: var(--soft-cyan);
            opacity: 0.2;
        }
        
        /* Project Cards */
        .project-card {
            background-color: white;
            border-radius: 12px;
            padding: 25px;
            box-shadow: 0 5px 15px var(--shadow-light);
            transition: var(--transition);
            position: relative;
            overflow: hidden;
            border: 1px solid rgba(0, 0, 0, 0.05);
            margin-bottom: 25px;
        }
        
        .project-card:hover {
            transform: translateY(-5px);
            box-shadow: 0 10px 25px var(--shadow-medium);
        }
        
        .project-header {
            display: flex;
            justify-content: space-between;
            align-items: flex-start;
            margin-bottom: 15px;
        }
        
        .project-title {
            font-weight: 700;
            color: var(--primary);
            font-size: 1.2em;
            margin-bottom: 5px;
        }
        
        .project-client {
            display: flex;
            align-items: center;
            margin-bottom: 15px;
        }
        
        .client-pic-container {
            width: 50px;
            height: 50px;
            border-radius: 50%;
            overflow: hidden;
            margin-right: 15px;
            border: 2px solid var(--soft-cyan);
            box-shadow: 0 0 0 3px rgba(18, 153, 144, 0.1);
        }
        
        .client-pic-container img {
            width: 100%;
            height: 100%;
            object-fit: cover;
            display: block;
        }
        
        .client-info h5 {
            margin: 0;
            font-weight: 600;
            color: var(--text-dark);
        }
        
        .client-info small {
            color: var(--text-light);
            font-size: 0.85em;
        }
        
        .project-meta {
            display: flex;
            flex-wrap: wrap;
            gap: 15px;
            margin-bottom: 15px;
        }
        
        .project-meta-item {
            display: flex;
            align-items: center;
            color: var(--text-medium);
            font-size: 0.9rem;
        }
        
        .project-meta-item i {
            margin-right: 8px;
            color: var(--primary);
        }
        
        .project-status {
            display: inline-block;
            padding: 6px 12px;
            border-radius: 20px;
            font-size: 0.85rem;
            font-weight: 600;
            margin-bottom: 15px;
        }
        
        .status-not-started {
            background-color: #E2E8F0;
            color: #2D3748;
        }
        
        .status-in-progress-25 {
            background-color: #BEE3F8;
            color: #2B6CB0;
        }
        
        .status-in-progress-50 {
            background-color: #63B3ED;
            color: #1A365D;
        }
        
        .status-in-progress-75 {
            background-color: #3182CE;
            color: white;
        }
        
        .status-completed {
            background-color: #C6F6D5;
            color: #22543D;
        }
        
        .status-cancelled {
            background-color: #FED7D7;
            color: #822727;
        }
        
        .project-description {
            color: var(--text-medium);
            margin-bottom: 20px;
            line-height: 1.6;
        }
        
        .project-dates {
            display: flex;
            gap: 20px;
            margin-bottom: 20px;
        }
        
        .date-item {
            flex: 1;
        }
        
        .date-label {
            font-size: 0.85rem;
            color: var(--text-light);
            margin-bottom: 5px;
        }
        
        .date-value {
            font-weight: 500;
            color: var(--text-dark);
            padding: 8px 12px;
            background-color: var(--primary-light);
            border-radius: 6px;
            border-left: 3px solid var(--accent);
        }
        
        .project-actions {
            display: flex;
            justify-content: space-between;
            gap: 10px;
            margin-top: 20px;
        }
        
        .status-update-form {
            display: flex;
            align-items: center;
            gap: 10px;
        }
        
        .status-select {
            padding: 8px 12px;
            border-radius: 6px;
            border: 1px solid #ddd;
            background-color: white;
            font-size: 0.9rem;
        }
        
        .no-projects {
            text-align: center;
            padding: 50px 20px;
            background-color: white;
            border-radius: 12px;
            color: var(--text-light);
            font-size: 1.1em;
            margin-top: 30px;
            box-shadow: 0 5px 15px var(--shadow-light);
        }
        
        .no-projects i {
            color: var(--soft-cyan);
            margin-bottom: 15px;
            font-size: 3rem;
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
        
        /* Status Filter */
        .status-filter {
            display: flex;
            gap: 10px;
            margin-bottom: 25px;
            flex-wrap: wrap;
        }
        
        .status-filter-btn {
            padding: 8px 16px;
            border-radius: 20px;
            font-size: 0.85rem;
            font-weight: 500;
            cursor: pointer;
            transition: var(--transition);
            border: 1px solid rgba(0, 0, 0, 0.1);
            background-color: white;
        }
        
        .status-filter-btn:hover, .status-filter-btn.active {
            transform: translateY(-2px);
            box-shadow: 0 4px 10px var(--shadow-light);
        }
        
        .status-filter-btn.active {
            background-color: var(--primary);
            color: white;
            border-color: var(--primary);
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
        
        /* Days Remaining Badge */
        .days-remaining {
            display: inline-block;
            padding: 4px 10px;
            border-radius: 20px;
            font-size: 0.8rem;
            font-weight: 600;
            margin-left: 10px;
        }
        
        .days-positive {
            background-color: #D4EDDA;
            color: #155724;
        }
        
        .days-negative {
            background-color: #F8D7DA;
            color: #721C24;
        }
        
        .days-zero {
            background-color: #FFF3CD;
            color: #856404;
        }
        
        /* Modal Styles */
        .modal-content {
            border-radius: 12px;
            border: none;
            box-shadow: 0 10px 30px rgba(0, 0, 0, 0.2);
        }
        
        .modal-header {
            background-color: var(--primary);
            color: white;
            border-radius: 12px 12px 0 0;
            border-bottom: none;
        }
        
        .modal-header .btn-close {
            filter: invert(1);
        }
        
                /* Availability Toggle */
        .availability-toggle {
            display: flex;
            align-items: center;
            gap: 10px;
            margin-top: 10px;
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

        /* Responsive Adjustments */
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
            
            .project-dates {
                flex-direction: column;
                gap: 10px;
            }
            
            .project-actions {
                flex-direction: column;
            }
            
            .status-update-form {
                flex-direction: column;
                align-items: flex-start;
                width: 100%;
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
        
        /* Modal Styles */
        .modal-content {
            border-radius: 12px;
            border: none;
            box-shadow: 0 10px 30px rgba(0, 0, 0, 0.2);
            background-color: var(--light-bg);
            border: 1px solid var(--soft-cyan);
        }
        
        .modal-header {
            background-color: var(--primary);
            color: white;
            border-radius: 12px 12px 0 0;
            border-bottom: none;
            padding: 20px;
        }
        
        .modal-header .btn-close {
            filter: invert(1);
            opacity: 0.8;
            transition: var(--transition);
        }
        
        .modal-header .btn-close:hover {
            opacity: 1;
        }
        
        .modal-title {
            font-weight: 600;
            font-family: 'Montserrat', sans-serif;
        }
        
        .modal-body {
            padding: 25px;
        }
        
        .modal-footer {
            border-top: 1px solid rgba(0, 0, 0, 0.05);
            padding: 20px;
            background-color: var(--primary-light);
            border-radius: 0 0 12px 12px;
        }
        
        .form-label {
            font-weight: 500;
            color: var(--text-dark);
            margin-bottom: 8px;
        }
        
        .form-control, .form-control-file {
            border: 1px solid var(--soft-cyan);
            border-radius: 8px;
            padding: 10px 15px;
            transition: var(--transition);
        }
        
        .form-control:focus, .form-control-file:focus {
            border-color: var(--accent);
            box-shadow: 0 0 0 0.25rem rgba(18, 153, 144, 0.25);
        }
        
        .form-text {
            color: var(--text-light);
            font-size: 0.85rem;
        }
        
        .btn-modal-primary {
            background-color: var(--primary);
            color: white;
            border: none;
            padding: 10px 20px;
            border-radius: 8px;
            transition: var(--transition);
        }
        
        .btn-modal-primary:hover {
            background-color: var(--accent);
            transform: translateY(-2px);
            box-shadow: 0 4px 10px rgba(18, 153, 144, 0.3);
        }
        
        .btn-modal-secondary {
            background-color: white;
            color: var(--primary);
            border: 1px solid var(--primary);
            padding: 10px 20px;
            border-radius: 8px;
            transition: var(--transition);
        }
        
        .btn-modal-secondary:hover {
            background-color: var(--primary-light);
            color: var(--primary);
            transform: translateY(-2px);
        }
        
        /* Submission Card */
        .submission-card {
            background-color: white;
            border-radius: 12px;
            padding: 20px;
            margin-top: 20px;
            box-shadow: 0 5px 15px var(--shadow-light);
            border: 1px solid var(--soft-cyan);
        }
        
        .submission-card h5 {
            color: var(--primary);
            margin-bottom: 15px;
        }
        
        .submission-meta {
            display: flex;
            gap: 15px;
            margin-bottom: 15px;
            flex-wrap: wrap;
        }
        
        .submission-meta-item {
            display: flex;
            align-items: center;
            color: var(--text-medium);
            font-size: 0.9rem;
        }
        
        .submission-meta-item i {
            margin-right: 8px;
            color: var(--primary);
        }
        
        .submission-message {
            color: var(--text-medium);
            margin-bottom: 15px;
            padding: 15px;
            background-color: var(--primary-light);
            border-radius: 8px;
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
                    <li><a href="dashboard.php"><i class="fas fa-home"></i> Dashboard</a></li>
                    <li><a href="projects.php" class="active"><i class="fas fa-briefcase"></i> My Projects</a></li>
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
                <h2>My Projects</h2>
                <div class="user-profile d-none d-md-flex">
                    <img src="<?= htmlspecialchars($profilePic) ?>" alt="Profile">
                    <span><?= htmlspecialchars($name) ?></span>
                </div>
                <div class="mobile-menu-toggle d-md-none">
                    <i class="fas fa-bars"></i>
                </div>
            </header>
            
            <?php if (!empty($error_message)): ?>
                <div class="alert alert-danger" role="alert">
                    <i class="fas fa-exclamation-circle me-2"></i><?= htmlspecialchars($error_message) ?>
                </div>
            <?php endif; ?>
            
            <?php if (!empty($success_message)): ?>
                <div class="alert alert-success" role="alert">
                    <i class="fas fa-check-circle me-2"></i><?= htmlspecialchars($success_message) ?>
                </div>
            <?php endif; ?>
            
            <!-- Stats Cards -->
            <div class="stats-grid">
                <?php
                // Calculate stats
                $total_projects = count($projects);
                $in_progress = 0;
                $completed = 0;
                $not_started = 0;
                
                foreach ($projects as $project) {
                    if (strpos($project['status'], 'In Progress') !== false) {
                        $in_progress++;
                    } elseif ($project['status'] === 'Completed') {
                        $completed++;
                    } elseif ($project['status'] === 'Not Started') {
                        $not_started++;
                    }
                }
                ?>
                
                <div class="stat-card">
                    <i class="fas fa-briefcase"></i>
                    <h3><?= $total_projects ?></h3>
                    <p>Total Projects</p>
                </div>
                
                <div class="stat-card">
                    <i class="fas fa-spinner"></i>
                    <h3><?= $in_progress ?></h3>
                    <p>In Progress</p>
                </div>
                
                <div class="stat-card">
                    <i class="fas fa-check-circle"></i>
                    <h3><?= $completed ?></h3>
                    <p>Completed</p>
                </div>
                
                <div class="stat-card">
                    <i class="fas fa-clock"></i>
                    <h3><?= $not_started ?></h3>
                    <p>Not Started</p>
                </div>
            </div>
            
            <!-- Status Filter -->
            <div class="status-filter">
                <div class="status-filter-btn active" data-status="all">All</div>
                <div class="status-filter-btn" data-status="Not Started">Not Started</div>
                <div class="status-filter-btn" data-status="In Progress">In Progress</div>
                <div class="status-filter-btn" data-status="Completed">Completed</div>
            </div>
            
            <?php if (!empty($projects)): ?>
                <?php foreach ($projects as $project): ?>
                    <div class="project-card" data-status="<?= htmlspecialchars($project['status']) ?>">
                        <div class="project-header">
                            <h3 class="project-title"><?= htmlspecialchars($project['title']) ?></h3>
                            <span class="project-status 
                                <?php 
                                switch($project['status']) {
                                    case 'Not Started': echo 'status-not-started'; break;
                                    case 'In Progress (25%)': echo 'status-in-progress-25'; break;
                                    case 'In Progress (50%)': echo 'status-in-progress-50'; break;
                                    case 'In Progress (75%)': echo 'status-in-progress-75'; break;
                                    case 'Completed': echo 'status-completed'; break;
                                    case 'Cancelled': echo 'status-cancelled'; break;
                                    default: echo 'status-not-started';
                                }
                                ?>">
                                <?= htmlspecialchars($project['status']) ?>
                            </span>
                        </div>
                        
                        <div class="project-client">
                            <div class="client-pic-container">
                                <img src="<?= getClientProfilePicPath($project['client_pic']) ?>" 
                                     alt="Client Profile Picture" 
                                     onerror="this.src='../src/profile_placeholder.png'">
                            </div>
                            <div class="client-info">
                                <h5><?= htmlspecialchars($project['client_name']) ?></h5>
                            </div>
                        </div>
                        
                        <div class="project-meta">
                            <div class="project-meta-item">
                                <i class="fas fa-tag"></i>
                                <?= htmlspecialchars($project['category_name']) ?>
                            </div>
                            <?php if (!empty($project['start_date'])): ?>
                                <div class="project-meta-item">
                                    <i class="fas fa-calendar-alt"></i>
                                    Started: <?= date('Y-m-d', strtotime($project['start_date'])) ?>
                                </div>
                            <?php endif; ?>
                            <?php if (!empty($project['end_date'])): ?>
                                <div class="project-meta-item">
                                    <i class="fas fa-flag-checkered"></i>
                                    Due: <?= date('Y-m-d', strtotime($project['end_date'])) ?>
                                    <?php if ($project['days_remaining'] !== false): ?>
                                        <span class="days-remaining 
                                            <?= $project['days_remaining'] > 0 ? 'days-positive' : 
                                               ($project['days_remaining'] < 0 ? 'days-negative' : 'days-zero') ?>">
                                            <?= abs($project['days_remaining']) ?> days <?= $project['days_remaining'] >= 0 ? 'left' : 'overdue' ?>
                                        </span>
                                    <?php endif; ?>
                                </div>
                            <?php endif; ?>
                        </div>
                        
                        <p class="project-description"><?= htmlspecialchars($project['description']) ?></p>
                        
                        <div class="project-actions">
                            <form class="status-update-form" method="POST">
                                <input type="hidden" name="project_id" value="<?= $project['project_id'] ?>">
                                <select name="new_status" class="status-select" required>
                                    <option value="Not Started" <?= $project['status'] === 'Not Started' ? 'selected' : '' ?>>Not Started</option>
                                    <option value="In Progress (25%)" <?= $project['status'] === 'In Progress (25%)' ? 'selected' : '' ?>>In Progress (25%)</option>
                                    <option value="In Progress (50%)" <?= $project['status'] === 'In Progress (50%)' ? 'selected' : '' ?>>In Progress (50%)</option>
                                    <option value="In Progress (75%)" <?= $project['status'] === 'In Progress (75%)' ? 'selected' : '' ?>>In Progress (75%)</option>
                                    <option value="Completed" <?= $project['status'] === 'Completed' ? 'selected' : '' ?>>Completed</option>
                                </select>
                                <button type="submit" name="update_status" class="btn btn-outline-primary">Update Status</button>
                            </form>
                            
                            <?php if ($project['status'] === 'In Progress (75%)' || $project['status'] === 'Completed'): ?>
                                <button type="button" class="btn-custom" data-bs-toggle="modal" data-bs-target="#submitProjectModal" 
                                    data-project-id="<?= $project['project_id'] ?>" 
                                    data-gig-id="<?= $project['gig_id'] ?>" 
                                    data-user-id="<?= $project['user_id'] ?>"
                                    data-gig-title="<?= htmlspecialchars($project['title']) ?>">
                                    <i class="fas fa-paper-plane"></i> Submit Project
                                </button>
                            <?php endif; ?>
                        </div>
                        
                        <?php
                        // Show submission card if project is completed
                        if ($project['status'] === 'Completed') {
                            // Fetch submission data for this project
                            $submission_query = "SELECT * FROM project_submissions 
                                               WHERE freelancer_id = ? AND user_id = ? 
                                               ORDER BY submitted_at DESC LIMIT 1";
                            $stmt = mysqli_prepare($conp, $submission_query);
                            mysqli_stmt_bind_param($stmt, "ii", $freelancer_id, $project['user_id']);
                            mysqli_stmt_execute($stmt);
                            $submission_result = mysqli_stmt_get_result($stmt);
                            $submission = mysqli_fetch_assoc($submission_result);
                            mysqli_stmt_close($stmt);
                            
                            if ($submission): ?>
                                <div class="submission-card">
                                    <h5><i class="fas fa-file-upload me-2"></i>Project Submission</h5>
                                    <div class="submission-meta">
                                        <div class="submission-meta-item">
                                            <i class="fas fa-calendar-alt"></i>
                                            Submitted: <?= date('Y-m-d H:i', strtotime($submission['submitted_at'])) ?>
                                        </div>
                                        <div class="submission-meta-item">
                                            <i class="fas fa-file"></i>
                                            File: <?= htmlspecialchars($submission['submission_file_path']) ?>
                                        </div>
                                    </div>
                                    <?php if (!empty($submission['submission_message'])): ?>
                                        <div class="submission-message">
                                            <strong>Message:</strong> <?= htmlspecialchars($submission['submission_message']) ?>
                                        </div>
                                    <?php endif; ?>
                                    <a href="../uploads/project_submissions/<?= htmlspecialchars($submission['submission_file_path']) ?>" 
                                       class="btn-custom" download>
                                        <i class="fas fa-download"></i> Download Submission
                                    </a>
                                </div>
                            <?php endif;
                        }
                        ?>
                    </div>
                <?php endforeach; ?>
            <?php else: ?>
                <div class="no-projects">
                    <p><i class="fas fa-box-open"></i></p>
                    <p>No projects found.</p>
                    <p class="mt-3">You don't have any active projects yet.</p>
                </div>
            <?php endif; ?>
        </main>     
    </div>  

    <!-- Submit Project Modal -->
    <div class="modal fade" id="submitProjectModal" tabindex="-1" aria-labelledby="submitProjectModalLabel" aria-hidden="true">
        <div class="modal-dialog">
            <div class="modal-content">
                <div class="modal-header">
                    <h5 class="modal-title" id="submitProjectModalLabel"><i class="fas fa-file-upload me-2"></i>Submit Project</h5>
                    <button type="button" class="btn-close" data-bs-dismiss="modal" aria-label="Close"></button>
                </div>
                <div class="modal-body">
                    <form id="projectSubmissionForm" action="projects.php" method="POST" enctype="multipart/form-data">
                        <input type="hidden" name="project_id" id="modalProjectId">
                        <input type="hidden" name="gig_id" id="modalGigId">
                        <input type="hidden" name="user_id" id="modalUserId">
                        
                        <div class="mb-3">
                            <label for="gigTitle" class="form-label">Gig Title</label>
                            <input type="text" class="form-control" id="gigTitle" readonly>
                        </div>
                        
                        <div class="mb-3">
                            <label for="projectFile" class="form-label">Project File (Max 100MB)</label>
                            <input type="file" class="form-control" id="projectFile" name="project_file" required>
                            <div class="form-text">Allowed types: .zip, .rar, .pdf, .doc, .docx, .jpg, .jpeg, .png, .txt, .xlsx, .pptx</div>
                        </div>
                        
                        <div class="mb-3">
                            <label for="submissionMessage" class="form-label">Message to Client (optional)</label>
                            <textarea class="form-control" id="submissionMessage" name="submission_message" rows="3" placeholder="Add any notes or instructions for the client..."></textarea>
                        </div>
                    </form>
                </div>
                <div class="modal-footer">
                    <button type="button" class="btn btn-modal-secondary" data-bs-dismiss="modal">Close</button>
                    <button type="submit" form="projectSubmissionForm" class="btn btn-modal-primary">
                        <i class="fas fa-paper-plane me-2"></i>Submit Project
                    </button>
                </div>
            </div>
        </div>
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
            
            // Status Filter Functionality
            const filterButtons = document.querySelectorAll('.status-filter-btn');
            const projectCards = document.querySelectorAll('.project-card');
            
            filterButtons.forEach(button => {
                button.addEventListener('click', function() {
                    // Remove active class from all buttons
                    filterButtons.forEach(btn => btn.classList.remove('active'));
                    
                    // Add active class to clicked button
                    this.classList.add('active');
                    
                    const status = this.getAttribute('data-status');
                    
                    // Show/hide projects based on status
                    projectCards.forEach(card => {
                        if (status === 'all' || card.getAttribute('data-status').includes(status)) {
                            card.style.display = 'block';
                        } else {
                            card.style.display = 'none';
                        }
                    });
                });
            });
            
            // Submit Project Modal
            const submitProjectModal = document.getElementById('submitProjectModal');
            if (submitProjectModal) {
                submitProjectModal.addEventListener('show.bs.modal', function(event) {
                    const button = event.relatedTarget;
                    const projectId = button.getAttribute('data-project-id');
                    const gigId = button.getAttribute('data-gig-id');
                    const userId = button.getAttribute('data-user-id');
                    const gigTitle = button.getAttribute('data-gig-title');
                    
                    document.getElementById('modalProjectId').value = projectId;
                    document.getElementById('modalGigId').value = gigId;
                    document.getElementById('modalUserId').value = userId;
                    document.getElementById('gigTitle').value = gigTitle;
                });
            }
            
            // File size validation
            const fileInput = document.getElementById('projectFile');
            if (fileInput) {
                fileInput.addEventListener('change', function() {
                    const maxSize = 100 * 1024 * 1024; // 100MB
                    if (this.files[0] && this.files[0].size > maxSize) {
                        alert('File size exceeds 100MB limit');
                        this.value = '';
                    }
                });
            }
        });
    </script>
</body>
</html>

<?php
// Close connection at the very end of the file
if (isset($conp) && $conp instanceof mysqli && !$conp->connect_error) {
    mysqli_close($conp);
}
?>