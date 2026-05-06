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
$freelancer_id = $user['user_id'] ?? null;
$name = $user['name'] ?? 'User';
$profilePic = $user['profile_pic'] ?? 'https://randomuser.me/api/portraits/men/32.jpg';

// Initialize variables
$messages = [];
$error_message = null;
$unread_count = 0;

// Handle project creation via AJAX
if ($_SERVER['REQUEST_METHOD'] === 'POST' && isset($_POST['create_project'])) {
    $gig_id = $_POST['gig_id'];
    $user_id = $_POST['user_id'];
    $description = substr($_POST['description'], 0, 100); // Limit to 100 characters
    $start_date = $_POST['start_date'];
    $end_date = $_POST['end_date'];
    
    // Validate dates
    if (strtotime($end_date) < strtotime($start_date)) {
        echo json_encode(['success' => false, 'error' => 'Completion date must be after start date']);
        exit();
    }
    
    // Insert into projects table
    $insert_query = "INSERT INTO project (gig_id, freelancers_id, user_id, description, status, start_date, end_date) 
                     VALUES (?, ?, ?, ?, 'Not Started', ?, ?)";
    $stmt = mysqli_prepare($conp, $insert_query);
    
    if ($stmt) {
        mysqli_stmt_bind_param($stmt, 'iissss', $gig_id, $freelancer_id, $user_id, $description, $start_date, $end_date);
        if (mysqli_stmt_execute($stmt)) {
            $project_id = mysqli_insert_id($conp);
            
            // Update the message action to accepted
            $message_id = $_POST['message_id'] ?? null;
            if ($message_id) {
                $update_query = "UPDATE messages SET action = 1, message_status = 'read' WHERE message_id = ? AND receiver_id = ?";
                $stmt2 = mysqli_prepare($conp, $update_query);
                if ($stmt2) {
                    mysqli_stmt_bind_param($stmt2, 'ii', $message_id, $freelancer_id);
                    mysqli_stmt_execute($stmt2);
                    mysqli_stmt_close($stmt2);
                }
            }
            
            echo json_encode(['success' => true, 'project_id' => $project_id]);
        } else {
            echo json_encode(['success' => false, 'error' => mysqli_error($conp)]);
        }
        mysqli_stmt_close($stmt);
    } else {
        echo json_encode(['success' => false, 'error' => 'Database error: ' . mysqli_error($conp)]);
    }
    exit();
}

// Handle message actions (accept/decline) via AJAX
if ($_SERVER['REQUEST_METHOD'] === 'POST' && isset($_POST['message_id_action'])) {
    $message_id = $_POST['message_id_action'];
    $action_value = $_POST['action_value']; // 'accept' or 'decline'

    // Determine the integer value for the 'action' column
    $action_db_value = ($action_value === 'accept') ? 1 : 0;

    // Update the message in the database
    $update_query = "UPDATE messages SET action = ?, message_status = 'read' WHERE message_id = ? AND receiver_id = ?";
    $stmt = mysqli_prepare($conp, $update_query);

    if ($stmt) {
        mysqli_stmt_bind_param($stmt, 'iii', $action_db_value, $message_id, $freelancer_id);
        if (mysqli_stmt_execute($stmt)) {
            echo json_encode(['success' => true]);
        } else {
            echo json_encode(['success' => false, 'error' => mysqli_error($conp)]);
        }
        mysqli_stmt_close($stmt);
    } else {
        echo json_encode(['success' => false, 'error' => 'Database error: ' . mysqli_error($conp)]);
    }
    exit();
}

// Handle marking messages as read via AJAX
if ($_SERVER['REQUEST_METHOD'] === 'POST' && isset($_POST['mark_as_read_id'])) {
    $message_id = $_POST['mark_as_read_id'];

    $update_query = "UPDATE messages SET message_status = 'read' WHERE message_id = ? AND receiver_id = ? AND message_status = 'unread'";
    $stmt = mysqli_prepare($conp, $update_query);

    if ($stmt) {
        mysqli_stmt_bind_param($stmt, 'ii', $message_id, $freelancer_id);
        if (mysqli_stmt_execute($stmt)) {
            echo json_encode(['success' => true]);
        } else {
            echo json_encode(['success' => false, 'error' => mysqli_error($conp)]);
        }
        mysqli_stmt_close($stmt);
    } else {
        echo json_encode(['success' => false, 'error' => 'Database error: ' . mysqli_error($conp)]);
    }
    exit();
}

// Fetch messages from database for this freelancer with additional gig details
$query = "SELECT m.*, u.name AS sender_name, u.profile_pic AS sender_profile_pic, u.user_id AS sender_id,
                 g.title AS gig_title, g.description AS gig_description
          FROM messages m
          LEFT JOIN user u ON m.sender_id = u.user_id
          LEFT JOIN gigs g ON m.gig_id = g.gig_id
          WHERE m.receiver_id = ?
          ORDER BY m.timestamp DESC";

$stmt = mysqli_prepare($conp, $query);

if ($stmt) {
    mysqli_stmt_bind_param($stmt, 'i', $freelancer_id);
    mysqli_stmt_execute($stmt);
    $result = mysqli_stmt_get_result($stmt);

    if ($result) {
        while ($row = mysqli_fetch_assoc($result)) {
            $messages[] = $row;
            if ($row['message_status'] == 'unread') {
                $unread_count++;
            }
        }
    } else {
        $error_message = "Failed to retrieve messages: " . htmlspecialchars(mysqli_error($conp));
    }
    mysqli_stmt_close($stmt);
} else {
    $error_message = "Database error: " . htmlspecialchars(mysqli_error($conp));
}

// Close connection
if (isset($conp) && $conp instanceof mysqli && !$conp->connect_error) {
    mysqli_close($conp);
}

// Function to get sender profile picture path
function getSenderProfilePicPath($profile_pic_path) {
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
    <title>My Messages | Freelio</title>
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
        
        .message-card {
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
        
        .message-card.unread {
            background-color: var(--primary-light);
            border-left: 4px solid var(--accent);
        }
        
        .message-card:hover {
            transform: translateY(-5px);
            box-shadow: 0 10px 25px var(--shadow-medium);
        }
        
        .message-header {
            display: flex;
            justify-content: space-between;
            align-items: center;
            margin-bottom: 15px;
            flex-wrap: wrap;
        }
        
        .message-sender {
            font-weight: 700;
            color: var(--primary);
            font-size: 1.1em;
        }
        
        .message-timestamp {
            font-size: 0.85em;
            color: var(--text-light);
        }
        
        .profile-pic-container {
            width: 60px;
            height: 60px;
            border-radius: 50%;
            overflow: hidden;
            margin-right: 20px;
            border: 2px solid var(--soft-cyan);
            box-shadow: 0 0 0 3px rgba(18, 153, 144, 0.1);
        }
        
        .profile-pic-container img {
            width: 100%;
            height: 100%;
            object-fit: cover;
            display: block;
        }
        
        .message-content p {
            margin-bottom: 5px;
            color: var(--text-medium);
        }
        
        .message-content small {
            font-style: italic;
            color: var(--text-light);
        }
        
        .no-messages {
            text-align: center;
            padding: 50px 20px;
            background-color: white;
            border-radius: 12px;
            color: var(--text-light);
            font-size: 1.1em;
            margin-top: 30px;
            box-shadow: 0 5px 15px var(--shadow-light);
        }
        
        .no-messages i {
            color: var(--soft-cyan);
            margin-bottom: 15px;
            font-size: 3rem;
        }
        
        .message-actions {
            display: flex;
            justify-content: flex-end;
            gap: 10px;
            margin-top: 15px;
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
        
        .btn-success {
            background-color: var(--success);
            border-color: var(--success);
        }
        
        .btn-danger {
            background-color: var(--danger);
            border-color: var(--danger);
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

        .availability-label {
            font-size: 0.9rem;
            color: var(--text-medium);
            font-weight: 500;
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

        /* Enhanced Project Modal Styles */
        .project-modal .modal-content {
            border-radius: 16px;
            border: none;
            box-shadow: 0 15px 40px rgba(9, 107, 104, 0.2);
            overflow: hidden;
            border: 1px solid rgba(9, 107, 104, 0.1);
        }
        
        .project-modal .modal-header {
            background: linear-gradient(135deg, var(--primary), var(--accent));
            color: white;
            border-bottom: none;
            padding: 25px;
            position: relative;
        }
        
        .project-modal .modal-header::after {
            content: '';
            position: absolute;
            bottom: 0;
            left: 25px;
            width: 60px;
            height: 4px;
            background-color: var(--accent-light);
            border-radius: 4px;
        }
        
        .project-modal .modal-title {
            font-weight: 700;
            font-family: 'Montserrat', sans-serif;
            color: white;
            font-size: 1.5rem;
        }
        
        .project-modal .modal-body {
            padding: 30px;
            background-color: var(--light-bg);
        }
        
        .project-modal .modal-footer {
            border-top: 1px solid rgba(0, 0, 0, 0.05);
            background-color: white;
            padding: 20px 30px;
        }
        
        .project-detail-card {
            background-color: white;
            border-radius: 12px;
            padding: 25px;
            margin-bottom: 25px;
            box-shadow: 0 3px 15px rgba(9, 107, 104, 0.08);
            border: 1px solid rgba(9, 107, 104, 0.05);
        }
        
        .project-detail-item {
            margin-bottom: 20px;
        }
        
        .project-detail-item:last-child {
            margin-bottom: 0;
        }
        
        .project-detail-label {
            font-weight: 600;
            color: var(--text-medium);
            font-size: 0.9rem;
            margin-bottom: 8px;
            display: block;
            letter-spacing: 0.5px;
        }
        
        .project-detail-value {
            font-weight: 500;
            color: var(--text-dark);
            padding: 12px 15px;
            background-color: var(--primary-light);
            border-radius: 8px;
            border-left: 4px solid var(--accent);
            font-size: 1rem;
        }
        
        .project-form-group {
            margin-bottom: 25px;
        }
        
        .project-form-group label {
            font-weight: 600;
            color: var(--text-dark);
            margin-bottom: 10px;
            display: block;
            font-size: 0.95rem;
        }
        
        .project-form-group input,
        .project-form-group textarea,
        .project-form-group select {
            border-radius: 10px;
            border: 1px solid rgba(0, 0, 0, 0.1);
            padding: 12px 18px;
            width: 100%;
            transition: var(--transition);
            background-color: white;
            font-size: 0.95rem;
        }
        
        .project-form-group input:focus,
        .project-form-group textarea:focus,
        .project-form-group select:focus {
            border-color: var(--accent);
            box-shadow: 0 0 0 0.25rem rgba(18, 153, 144, 0.2);
            outline: none;
        }
        
        .project-form-group textarea {
            min-height: 120px;
            resize: vertical;
        }
        
        .btn-modal-primary {
            background: linear-gradient(135deg, var(--primary), var(--accent));
            color: white;
            border: none;
            padding: 12px 25px;
            border-radius: 10px;
            font-weight: 600;
            transition: var(--transition);
            letter-spacing: 0.5px;
            font-size: 1rem;
            box-shadow: 0 4px 15px rgba(9, 107, 104, 0.2);
        }
        
        .btn-modal-primary:hover {
            transform: translateY(-3px);
            box-shadow: 0 8px 25px rgba(18, 153, 144, 0.3);
        }
        
        .btn-modal-outline {
            background-color: transparent;
            color: var(--primary);
            border: 2px solid var(--primary);
            padding: 12px 25px;
            border-radius: 10px;
            font-weight: 600;
            transition: var(--transition);
            letter-spacing: 0.5px;
            font-size: 1rem;
        }
        
        .btn-modal-outline:hover {
            background-color: var(--primary-light);
            transform: translateY(-3px);
            box-shadow: 0 4px 15px rgba(9, 107, 104, 0.1);
        }
        
        .date-input-group {
            display: flex;
            gap: 20px;
        }
        
        .date-input-group .project-form-group {
            flex: 1;
        }
        
        .char-counter {
            font-size: 0.85rem;
            color: var(--text-light);
            text-align: right;
            margin-top: 5px;
        }
        
        .char-counter.warning {
            color: var(--danger);
        }
        
        @keyframes pulse {
            0% { transform: scale(1); }
            50% { transform: scale(1.1); }
            100% { transform: scale(1); }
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
            
            .date-input-group {
                flex-direction: column;
                gap: 15px;
            }
            
            .project-modal .modal-dialog {
                margin: 1rem;
            }
            
            .project-modal .modal-body {
                padding: 20px;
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
                <img src="<?= htmlspecialchars($profilePic) ?>" alt="Freelancer Profile">
                <h4><?= htmlspecialchars($name) ?></h4>
                <div class="availability-toggle">
                    <div class="availability-status status-available">Available</div>
                </div>
            </div>
            
            <nav class="sidebar-menu">
                <ul>
                    <li><a href="dashboard.php"><i class="fas fa-home"></i> Dashboard</a></li>
                    <li><a href="projects.php"><i class="fas fa-briefcase"></i> My Projects</a></li>
                    <li><a href="messages.php" class="active"><i class="fas fa-envelope"></i> Messages 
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
                <h2>My Messages</h2>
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
                    <?= htmlspecialchars($error_message) ?>
                </div>
            <?php endif; ?>

            <?php if (!empty($messages)): ?>
                <?php foreach ($messages as $message): ?>
                    <div class="message-card <?= ($message['message_status'] == 'unread') ? 'unread' : '' ?>" data-message-id="<?= $message['message_id'] ?>">
                        <div class="d-flex align-items-start">
                            <div class="profile-pic-container">
                                <img src="<?= getSenderProfilePicPath($message['sender_profile_pic']) ?>" 
                                     alt="Sender Profile Picture" 
                                     onerror="this.src='../src/profile_placeholder.png'">
                            </div>
                            <div style="flex-grow: 1;">
                                <div class="message-header">
                                    <span class="message-sender">From: <?= htmlspecialchars($message['sender_name'] ?? 'Unknown Sender') ?></span>
                                    <span class="message-timestamp"><?= date("Y-m-d H:i", strtotime($message['timestamp'])) ?></span>
                                </div>
                                <div class="message-content">
                                    <p><strong><?= nl2br(htmlspecialchars($message['subject'])) ?></strong></p>
                                    <p><?= nl2br(htmlspecialchars($message['message_text'])) ?></p>
                                    <?php if (!empty($message['gig_id']) && $message['gig_id'] != 0): ?>
                                        <small class="text-muted">Related to Gig: <?= htmlspecialchars($message['gig_title'] ?? 'Unknown Gig') ?></small>
                                    <?php endif; ?>
                                </div>
                                
                                <?php if (isset($message['gig_id']) && $message['gig_id'] != 0 && $message['action'] === null): ?>
                                    <div class="message-actions">
                                        <button type="button" class="btn btn-success btn-sm action-button" data-message-id="<?= $message['message_id'] ?>" data-action="accept" data-gig-id="<?= $message['gig_id'] ?>" data-user-id="<?= $message['sender_id'] ?>" data-gig-title="<?= htmlspecialchars($message['gig_title']) ?>" data-gig-description="<?= htmlspecialchars($message['gig_description']) ?>">
                                            <i class="fas fa-check"></i> Accept
                                        </button>
                                        <button type="button" class="btn btn-danger btn-sm action-button" data-message-id="<?= $message['message_id'] ?>" data-action="decline">
                                            <i class="fas fa-times"></i> Decline
                                        </button>
                                    </div>
                                <?php elseif (isset($message['action'])): ?>
                                    <div class="message-actions">
                                        <span class="badge bg-<?= $message['action'] == 1 ? 'success' : 'danger' ?>">
                                            <?= $message['action'] == 1 ? 'Accepted' : 'Declined' ?>
                                        </span>
                                    </div>
                                <?php endif; ?>
                            </div>
                        </div>
                    </div>
                <?php endforeach; ?>
            <?php else: ?>
                <div class="no-messages">
                    <p><i class="fas fa-box-open"></i></p>
                    <p>No messages received yet.</p>
                </div>
            <?php endif; ?>
        </main>     
    </div>  

    <!-- Project Modal -->
    <div class="modal fade project-modal" id="projectModal" tabindex="-1" aria-labelledby="projectModalLabel" aria-hidden="true">
        <div class="modal-dialog modal-lg">
            <div class="modal-content">
                <div class="modal-header">
                    <h5 class="modal-title" id="projectModalLabel">Create New Project</h5>
                    <button type="button" class="btn-close btn-close-white" data-bs-dismiss="modal" aria-label="Close"></button>
                </div>
                <div class="modal-body">
                    <form id="projectForm">
                        <input type="hidden" id="modalGigId" name="gig_id">
                        <input type="hidden" id="modalUserId" name="user_id">
                        <input type="hidden" id="modalMessageId" name="message_id">
                        
                        <div class="project-detail-card">
                            <div class="project-detail-item">
                                <span class="project-detail-label">Client</span>
                                <div class="project-detail-value" id="clientName"></div>
                            </div>
                            
                            <div class="project-detail-item">
                                <span class="project-detail-label">Project Title</span>
                                <div class="project-detail-value" id="projectTitle"></div>
                            </div>
                        </div>
                        
                        <div class="project-form-group">
                            <label for="projectDescription">Project Description (max 100 characters)</label>
                            <textarea class="form-control" id="projectDescription" name="description" maxlength="100" required></textarea>
                            <div class="char-counter"><span id="charCount">100</span> characters remaining</div>
                        </div>
                        
                        <div class="date-input-group">
                            <div class="project-form-group">
                                <label for="startDate">Project Start Date</label>
                                <input type="date" class="form-control" id="startDate" name="start_date" required>
                            </div>
                            
                            <div class="project-form-group">
                                <label for="endDate">Estimated Completion Date</label>
                                <input type="date" class="form-control" id="endDate" name="end_date" required>
                            </div>
                        </div>
                    </form>
                </div>
                <div class="modal-footer">
                    <button type="button" class="btn btn-modal-outline" data-bs-dismiss="modal">Cancel</button>
                    <button type="button" class="btn btn-modal-primary" id="startProjectBtn">Create Project</button>
                </div>
            </div>
        </div>
    </div>

    <script src="https://cdn.jsdelivr.net/npm/bootstrap@5.3.0/dist/js/bootstrap.bundle.min.js"></script>
    <script src="https://cdn.jsdelivr.net/npm/sweetalert2@11"></script>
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
            
            // Initialize Bootstrap modal
            const projectModal = new bootstrap.Modal(document.getElementById('projectModal'));
            const projectForm = document.getElementById('projectForm');
            const startProjectBtn = document.getElementById('startProjectBtn');
            const projectDescription = document.getElementById('projectDescription');
            const charCount = document.getElementById('charCount');
            
            // Character counter for description
            projectDescription.addEventListener('input', function() {
                const remaining = 100 - this.value.length;
                charCount.textContent = remaining;
                const counterElement = charCount.parentElement;
                if (remaining < 10) {
                    counterElement.classList.add('warning');
                } else {
                    counterElement.classList.remove('warning');
                }
            });
            
            // Date validation and handling
            const startDateInput = document.getElementById('startDate');
            const endDateInput = document.getElementById('endDate');
            
            // Set default dates when modal opens
            document.getElementById('projectModal').addEventListener('show.bs.modal', function() {
                const today = new Date();
                const nextWeek = new Date(today);
                nextWeek.setDate(today.getDate() + 7);
                
                // Format dates as YYYY-MM-DD
                const formatDate = (date) => {
                    const year = date.getFullYear();
                    const month = String(date.getMonth() + 1).padStart(2, '0');
                    const day = String(date.getDate()).padStart(2, '0');
                    return `${year}-${month}-${day}`;
                };
                
                startDateInput.value = formatDate(today);
                endDateInput.value = formatDate(nextWeek);
                
                // Set min dates
                startDateInput.min = formatDate(today);
                endDateInput.min = formatDate(nextWeek);
            });
            
            // Update end date minimum when start date changes
            startDateInput.addEventListener('change', function() {
                if (this.value) {
                    const startDate = new Date(this.value);
                    const minEndDate = new Date(startDate);
                    minEndDate.setDate(startDate.getDate() + 1);
                    
                    // Format min date
                    const year = minEndDate.getFullYear();
                    const month = String(minEndDate.getMonth() + 1).padStart(2, '0');
                    const day = String(minEndDate.getDate()).padStart(2, '0');
                    const minDateStr = `${year}-${month}-${day}`;
                    
                    endDateInput.min = minDateStr;
                    
                    // If current end date is before new min date, update it
                    if (endDateInput.value && new Date(endDateInput.value) < minEndDate) {
                        const defaultEndDate = new Date(minEndDate);
                        defaultEndDate.setDate(minEndDate.getDate() + 6); // One week from start date
                        endDateInput.value = `${defaultEndDate.getFullYear()}-${String(defaultEndDate.getMonth() + 1).padStart(2, '0')}-${String(defaultEndDate.getDate()).padStart(2, '0')}`;
                    }
                }
            });
            
            // Validate end date
            endDateInput.addEventListener('change', function() {
                if (startDateInput.value && this.value) {
                    const startDate = new Date(startDateInput.value);
                    const endDate = new Date(this.value);
                    
                    if (endDate <= startDate) {
                        Swal.fire({
                            icon: 'error',
                            title: 'Invalid Date',
                            text: 'Completion date must be after start date',
                            timer: 2000,
                            showConfirmButton: false,
                            background: 'var(--light-bg)',
                            color: 'var(--text-dark)'
                        });
                        
                        // Reset to valid date (one week after start)
                        const defaultEndDate = new Date(startDate);
                        defaultEndDate.setDate(startDate.getDate() + 7);
                        this.value = defaultEndDate.toISOString().split('T')[0];
                    }
                }
            });

            // Handle Accept button clicks
            document.querySelectorAll('.action-button[data-action="accept"]').forEach(button => {
                button.addEventListener('click', function() {
                    const messageId = this.dataset.messageId;
                    const gigId = this.dataset.gigId;
                    const userId = this.dataset.userId;
                    const gigTitle = this.dataset.gigTitle;
                    const gigDescription = this.dataset.gigDescription;
                    const senderName = this.closest('.message-card').querySelector('.message-sender').innerText.replace('From: ', '');
                    
                    // Set modal data
                    document.getElementById('modalGigId').value = gigId;
                    document.getElementById('modalUserId').value = userId;
                    document.getElementById('modalMessageId').value = messageId;
                    document.getElementById('clientName').textContent = senderName;
                    document.getElementById('projectTitle').textContent = gigTitle;
                    
                    // Set description (first 100 chars of gig description)
                    const description = gigDescription.substring(0, 100);
                    projectDescription.value = description;
                    charCount.textContent = 100 - description.length;
                    
                    // Show modal
                    projectModal.show();
                });
            });

            // Handle Decline button clicks
            document.querySelectorAll('.action-button[data-action="decline"]').forEach(button => {
                button.addEventListener('click', function() {
                    const messageId = this.dataset.messageId;
                    
                    Swal.fire({
                        title: 'Decline Project?',
                        text: 'Are you sure you want to decline this project?',
                        icon: 'warning',
                        showCancelButton: true,
                        confirmButtonColor: 'var(--danger)',
                        cancelButtonColor: 'var(--text-light)',
                        confirmButtonText: 'Yes, Decline',
                        cancelButtonText: 'Cancel',
                        background: 'var(--light-bg)',
                        color: 'var(--text-dark)'
                    }).then((result) => {
                        if (result.isConfirmed) {
                            const formData = new FormData();
                            formData.append('message_id_action', messageId);
                            formData.append('action_value', 'decline');

                            fetch('messages.php', {
                                method: 'POST',
                                body: formData
                            })
                            .then(response => response.json())
                            .then(data => {
                                if (data.success) {
                                    Swal.fire({
                                        icon: 'success',
                                        title: 'Project Declined',
                                        text: 'The project has been declined',
                                        timer: 1500,
                                        showConfirmButton: false,
                                        background: 'var(--light-bg)',
                                        color: 'var(--text-dark)'
                                    });
                                    
                                    // Update the UI
                                    const messageCard = this.closest('.message-card');
                                    if (messageCard) {
                                        messageCard.classList.remove('unread');
                                        const actionsDiv = messageCard.querySelector('.message-actions');
                                        if (actionsDiv) {
                                            actionsDiv.innerHTML = `<span class="badge bg-danger">Declined</span>`;
                                        }
                                        updateUnreadCount();
                                    }
                                } else {
                                    Swal.fire({
                                        icon: 'error',
                                        title: 'Error',
                                        text: 'Failed to decline the project: ' + (data.error || 'Unknown error'),
                                        background: 'var(--light-bg)',
                                        color: 'var(--text-dark)'
                                    });
                                }
                            })
                            .catch(error => {
                                Swal.fire({
                                    icon: 'error',
                                    title: 'Error',
                                    text: 'An error occurred while processing your request.',
                                    background: 'var(--light-bg)',
                                    color: 'var(--text-dark)'
                                });
                            });
                        }
                    });
                });
            });

            // Handle project creation
            startProjectBtn.addEventListener('click', function() {
                // Validate form
                if (!projectForm.checkValidity()) {
                    projectForm.reportValidity();
                    return;
                }
                
                // Additional validation for dates
                const startDate = new Date(startDateInput.value);
                const endDate = new Date(endDateInput.value);
                const today = new Date();
                today.setHours(0, 0, 0, 0);
                
                if (startDate < today) {
                    Swal.fire({
                        icon: 'error',
                        title: 'Invalid Start Date',
                        text: 'Start date cannot be in the past',
                        timer: 2000,
                        showConfirmButton: false,
                        background: 'var(--light-bg)',
                        color: 'var(--text-dark)'
                    });
                    return;
                }
                
                if (endDate <= startDate) {
                    Swal.fire({
                        icon: 'error',
                        title: 'Invalid Dates',
                        text: 'Completion date must be after start date',
                        timer: 2000,
                        showConfirmButton: false,
                        background: 'var(--light-bg)',
                        color: 'var(--text-dark)'
                    });
                    return;
                }
                
                const formData = new FormData(projectForm);
                formData.append('create_project', 'true');
                
                fetch('messages.php', {
                    method: 'POST',
                    body: formData
                })
                .then(response => response.json())
                .then(data => {
                    if (data.success) {
                        // Close modal
                        projectModal.hide();
                        
                        // Show success message
                        Swal.fire({
                            icon: 'success',
                            title: 'Project Created!',
                            text: 'Your project has been successfully created.',
                            timer: 2000,
                            showConfirmButton: false,
                            background: 'var(--light-bg)',
                            color: 'var(--text-dark)'
                        });
                        
                        // Update the message action to accepted
                        const messageId = document.getElementById('modalMessageId').value;
                        const messageCard = document.querySelector(`.message-card[data-message-id="${messageId}"]`);
                        if (messageCard) {
                            messageCard.classList.remove('unread');
                            const actionsDiv = messageCard.querySelector('.message-actions');
                            if (actionsDiv) {
                                actionsDiv.innerHTML = `<span class="badge bg-success">Accepted</span>`;
                            }
                            updateUnreadCount();
                        }
                    } else {
                        Swal.fire({
                            icon: 'error',
                            title: 'Error',
                            text: 'Failed to create project: ' + (data.error || 'Unknown error'),
                            background: 'var(--light-bg)',
                            color: 'var(--text-dark)'
                        });
                    }
                })
                .catch(error => {
                    Swal.fire({
                        icon: 'error',
                        title: 'Error',
                        text: 'An error occurred while creating the project.',
                        background: 'var(--light-bg)',
                        color: 'var(--text-dark)'
                    });
                });
            });
            
            // Function to update unread count in sidebar
            function updateUnreadCount() {
                const notificationBadge = document.querySelector('.sidebar-menu a.active .notification-badge');
                if (notificationBadge) {
                    let currentCount = parseInt(notificationBadge.textContent);
                    if (!isNaN(currentCount) && currentCount > 0) {
                        currentCount--;
                        notificationBadge.textContent = currentCount;
                        if (currentCount === 0) {
                            notificationBadge.remove();
                        }
                    }
                }
            }
        });
    </script>
</body>
</html>