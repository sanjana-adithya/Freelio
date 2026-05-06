<?php
session_start();
require_once('../connection.php');

// Error reporting - should be disabled in production
error_reporting(E_ALL);
ini_set('display_errors', 1);

// Initialize variables
$messages = [];
$error_message = null;
$freelancer_id = null;
$logged_in_as_freelancer = false;
$user_name = '';
$user_profile_pic = '';

// Check freelancer session
if (isset($_SESSION['user']) && is_array($_SESSION['user'])) {
    if (isset($_SESSION['user']['loggedin']) && $_SESSION['user']['loggedin'] === true) {
        $freelancer_id = $_SESSION['user']['user_id'] ?? null;
        $user_name = $_SESSION['user']['name'] ?? 'Freelancer';
        $user_profile_pic = $_SESSION['user']['profile_pic'] ?? '../src/profile_placeholder.png';
        $logged_in_as_freelancer = true;
    }
}

// Redirect if not logged in
if (!$logged_in_as_freelancer || empty($freelancer_id)) {
    header("Location: login.php");
    exit();
}

// Fetch messages from database
$query = "SELECT m.*, u.name AS sender_name, u.profile_pic AS sender_profile_pic
          FROM messages m
          LEFT JOIN user u ON m.sender_id = u.user_id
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
    $base_upload_dir_from_freelancer = '../uploads/'; 
    $user_module_uploads_dir = '../user/uploads/'; 
    
    $possible_full_paths = [
        $profile_pic_path,
        $base_upload_dir_from_freelancer . $profile_pic_path,
        $user_module_uploads_dir . basename($profile_pic_path),
        $base_upload_dir_from_freelancer . 'profile_pics/' . basename($profile_pic_path),
    ];
    
    foreach ($possible_full_paths as $path) {
        $path_cleaned = str_replace('uploads/uploads/', 'uploads/', $path);
        $path_cleaned = str_replace('/profile_pics/uploads/profile_pics/', '/profile_pics/', $path_cleaned);
        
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
    <title>My Messages | Freelancer Panel</title>
    <link rel="icon" type="image/png" href="../src/logoo.png">
    <link rel="stylesheet" href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/6.4.0/css/all.min.css">
    <link rel="stylesheet" href="https://stackpath.bootstrapcdn.com/bootstrap/4.5.2/css/bootstrap.min.css">
    <style>
        :root {
            --primary: #096B68;
            --accent: #129990;
            --light-bg: #FFFBDE;
            --soft-cyan: #90D1CA;
            --glow: #129990;
            --gray: #6c757d;
            --light-gray: #f8f9fa;
            --dark-gray: #343a40;
            --transition: all 0.3s ease;
        }

        body {
            font-family: 'Segoe UI', Tahoma, Geneva, Verdana, sans-serif;
            background-color: var(--light-gray);
            color: var(--dark-gray);
            line-height: 1.6;
            min-height: 100vh;
            display: flex;
            flex-direction: column;
        }

        .container {
            max-width: 900px;
            margin: 50px auto;
            padding: 30px;
            background-color: white;
            border-radius: 10px;
            box-shadow: 0 10px 30px rgba(0, 0, 0, 0.1);
            flex-grow: 1;
        }

        h1 {
            color: var(--primary);
            text-align: center;
            margin-bottom: 30px;
            font-size: 2.2rem;
            position: relative;
            padding-bottom: 10px;
            display: flex;
            align-items: center;
            justify-content: center;
            gap: 10px;
        }

        h1::after {
            content: '';
            position: absolute;
            width: 80px;
            height: 4px;
            background: var(--accent);
            bottom: 0;
            left: 50%;
            transform: translateX(-50%);
            border-radius: 2px;
        }

        .message-card {
            display: flex;
            align-items: flex-start;
            background-color: #fff;
            border: 1px solid #e0e0e0;
            border-radius: 8px;
            padding: 20px;
            margin-bottom: 20px;
            box-shadow: 0 4px 15px rgba(0, 0, 0, 0.05);
            transition: transform 0.2s ease, box-shadow 0.2s ease;
        }

        .message-card.unread {
            background-color: var(--light-bg);
            border-color: var(--soft-cyan);
            box-shadow: 0 4px 15px rgba(18, 153, 144, 0.1);
        }
        
        .message-card.unread::before {
            content: '\2022';
            color: var(--accent);
            font-size: 2em;
            line-height: 0.5;
            margin-right: 10px;
            align-self: center;
            animation: pulse 1.5s infinite ease-in-out;
        }

        @keyframes pulse {
            0% { opacity: 0.5; transform: scale(0.8); }
            50% { opacity: 1; transform: scale(1); }
            100% { opacity: 0.5; transform: scale(0.8); }
        }

        .message-card:hover {
            transform: translateY(-3px);
            box-shadow: 0 6px 20px rgba(0, 0, 0, 0.1);
        }

        .profile-pic-container {
            flex-shrink: 0;
            width: 60px;
            height: 60px;
            border-radius: 50%;
            overflow: hidden;
            margin-right: 15px;
            border: 2px solid var(--soft-cyan);
            box-shadow: 0 0 0 3px rgba(18, 153, 144, 0.1);
        }

        .profile-pic-container img {
            width: 100%;
            height: 100%;
            object-fit: cover;
            display: block;
        }

        .message-header {
            display: flex;
            justify-content: space-between;
            align-items: center;
            margin-bottom: 10px;
            flex-wrap: wrap;
        }

        .message-sender {
            font-weight: 700;
            color: var(--primary);
            font-size: 1.1em;
        }

        .message-timestamp {
            font-size: 0.85em;
            color: var(--gray);
        }

        .message-content p {
            margin-bottom: 5px;
            color: #444;
        }

        .message-content small {
            font-style: italic;
            color: #777;
        }

        .no-messages {
            text-align: center;
            padding: 50px 20px;
            background-color: #f0f4f7;
            border-radius: 8px;
            color: var(--gray);
            font-size: 1.1em;
            margin-top: 30px;
            box-shadow: inset 0 2px 5px rgba(0, 0, 0, 0.05);
        }

        .no-messages i {
            color: var(--soft-cyan);
            margin-bottom: 15px;
        }

        @media (max-width: 768px) {
            .container {
                margin: 30px 15px;
                padding: 20px;
            }

            .message-card {
                flex-direction: column;
                align-items: center;
                text-align: center;
            }

            .profile-pic-container {
                margin-right: 0;
                margin-bottom: 15px;
            }

            .message-header {
                flex-direction: column;
                gap: 5px;
            }
        }
        
        /* User profile in header */
        .header-user-profile {
            display: flex;
            align-items: center;
            gap: 10px;
        }
        
        .header-profile-pic {
            width: 40px;
            height: 40px;
            border-radius: 50%;
            object-fit: cover;
            border: 2px solid var(--soft-cyan);
        }
    </style>
</head>
<body>
    <nav class="navbar navbar-expand-lg navbar-light bg-white shadow-sm">
        <div class="container-fluid">
            <a class="navbar-brand" href="#">
                <img src="../src/logoo.png" alt="Freelio Logo" height="30">
            </a>
            <div class="d-flex align-items-center">
                <div class="header-user-profile">
                    <img src="<?= htmlspecialchars($user_profile_pic) ?>" 
                         alt="Profile Picture" 
                         class="header-profile-pic"
                         onerror="this.src='../src/profile_placeholder.png'">
                    <span class="d-none d-md-inline"><?= htmlspecialchars($user_name) ?></span>
                </div>
            </div>
        </div>
    </nav>

    <div class="container">
        <h1><i class="fas fa-envelope-open-text"></i> My Messages</h1>

        <?php if (!empty($error_message)): ?>
            <div class="alert alert-danger" role="alert">
                <?= htmlspecialchars($error_message) ?>
            </div>
        <?php endif; ?>

        <?php if (!empty($messages)): ?>
            <?php foreach ($messages as $message): ?>
                <div class="message-card <?= (isset($message['is_read']) && $message['is_read'] == 0) ? 'unread' : '' ?>">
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
                                <small class="text-muted">Related to Gig ID: <?= htmlspecialchars($message['gig_id']) ?></small>
                            <?php endif; ?>
                        </div>
                        <div class="message-actions mt-3 text-right">
                            <?php if (isset($message['gig_id']) && $message['gig_id'] != 0): ?>
                                <a href="submit_project.php?gig_id=<?= htmlspecialchars($message['gig_id']) ?>&user_id=<?= htmlspecialchars($message['sender_id']) ?>&gig_subject=<?= urlencode($message['subject']) ?>" 
                                   class="btn btn-sm btn-success">
                                    <i class="fas fa-upload"></i> Submit Project
                                </a>
                            <?php endif; ?>
                        </div>
                    </div>
                </div>
            <?php endforeach; ?>
        <?php else: ?>
            <div class="no-messages">
                <p><i class="fas fa-box-open fa-2x mb-3"></i></p>
                <p>No messages received yet.</p>
            </div>
        <?php endif; ?>
    </div>

    <script src="https://code.jquery.com/jquery-3.5.1.slim.min.js"></script>
    <script src="https://cdn.jsdelivr.net/npm/@popperjs/core@2.5.4/dist/umd/popper.min.js"></script>
    <script src="https://stackpath.bootstrapcdn.com/bootstrap/4.5.2/js/bootstrap.min.js"></script>
</body>
</html>