<?php
session_start();
require_once('../connection.php'); // Assuming connection.php is one level up from User/

error_reporting(E_ALL);
ini_set('display_errors', 1);

$user_id = null;
// Assuming user ID is stored as 'user_id' in the session for the 'user' (client) type
if (isset($_SESSION['user']['user_id']) && $_SESSION['user']['loggedin'] === true) { 
    $user_id = $_SESSION['user']['user_id'];
}

// Redirect if not logged in as a client user
if (!$user_id) {
    header("Location: ../User/login.php"); // Adjust to your actual user login page path
    exit();
}

$submissions = [];
$error_message = null;

// Handle status update (Accept/Reject)
if ($_SERVER['REQUEST_METHOD'] === 'POST' && isset($_POST['action']) && isset($_POST['submission_id'])) {
    $submission_id = intval($_POST['submission_id']);
    $action = $_POST['action']; // 'accept' or 'reject'
    $new_status = ($action === 'accept') ? 'accepted' : 'rejected';

    // Validate that the submission belongs to the current user (client)
    $check_query = "SELECT user_id, gig_id, freelancer_id FROM project_submissions WHERE submission_id = ?";
    $check_stmt = mysqli_prepare($conp, $check_query);
    if ($check_stmt) {
        mysqli_stmt_bind_param($check_stmt, 'i', $submission_id);
        mysqli_stmt_execute($check_stmt);
        $check_result = mysqli_stmt_get_result($check_stmt);
        $submission_data = mysqli_fetch_assoc($check_result);
        mysqli_stmt_close($check_stmt);

        if ($submission_data && $submission_data['user_id'] == $user_id) {
            $update_query = "UPDATE project_submissions SET status = ? WHERE submission_id = ?";
            $update_stmt = mysqli_prepare($conp, $update_query);
            if ($update_stmt) {
                mysqli_stmt_bind_param($update_stmt, 'si', $new_status, $submission_id);
                if (mysqli_stmt_execute($update_stmt)) {
                    // Optional: Send a message back to the freelancer about the status update
                    $freelancer_receiver_id = $submission_data['freelancer_id'];
                    $gig_id_for_message = $submission_data['gig_id'];
                    $message_subject = "Project Submission Status Update for Gig ID: " . $gig_id_for_message;
                    $message_text = "Your submitted project for Gig ID " . $gig_id_for_message . " has been " . $new_status . " by the client.";
                    $current_timestamp = date('Y-m-d H:i:s');

                    // ************ IMPORTANT FIX IS HERE ************
                    // YOU MUST REPLACE 'message_status' WITH THE ACTUAL COLUMN NAME FROM YOUR DATABASE TABLE'S STRUCTURE.
                    // If your column is named 'read_status', use 'read_status'.
                    // If it's 'is_read', then double-check your database, as it's saying it's not there.
                    $insert_message_query = "INSERT INTO messages (sender_id, receiver_id, subject, message_text, gig_id, timestamp, message_status) VALUES (?, ?, ?, ?, ?, ?, 0)"; // Assuming the column is 'message_status' and 0 means unread
                    // ************************************************
                    
                    $message_stmt = mysqli_prepare($conp, $insert_message_query);
                    // Assuming the 'sender_id' for this system message is the current user_id (client)
                    if ($message_stmt) {
                        mysqli_stmt_bind_param($message_stmt, 'iisisi', $user_id, $freelancer_receiver_id, $message_subject, $message_text, $gig_id_for_message, $current_timestamp);
                        mysqli_stmt_execute($message_stmt);
                        mysqli_stmt_close($message_stmt);
                    } else {
                        // Log error for message insertion, but don't stop the main process
                        error_log("Error preparing message insertion statement: " . mysqli_error($conp));
                    }

                    // Redirect to prevent form resubmission and show updated list
                    echo "<script>alert('Submission status updated successfully!'); window.location.href='view_submitted_projects.php';</script>";
                    exit(); 
                } else {
                    $error_message = "Error updating status: " . htmlspecialchars(mysqli_stmt_error($update_stmt));
                }
                mysqli_stmt_close($update_stmt);
            } else {
                $error_message = "Database error: Could not prepare update statement: " . htmlspecialchars(mysqli_error($conp));
            }
        } else {
            $error_message = "Unauthorized attempt to update submission status or submission not found.";
        }
    } else {
        $error_message = "Database error: Could not prepare check statement: " . htmlspecialchars(mysqli_error($conp));
    }
}


// Fetch submissions for the current user (client)
$query = "SELECT ps.*, f.name AS freelancer_name, f.profile_pic AS freelancer_profile_pic, g.title AS gig_title
          FROM project_submissions ps
          LEFT JOIN freelancers f ON ps.freelancer_id = f.freelancers_id  -- Corrected column name as per image_c6bdc3.png
          LEFT JOIN gigs g ON ps.gig_id = g.gig_id
          WHERE ps.user_id = ?
          ORDER BY ps.submitted_at DESC";

$stmt = mysqli_prepare($conp, $query);

if ($stmt) {
    mysqli_stmt_bind_param($stmt, 'i', $user_id);
    mysqli_stmt_execute($stmt);
    $result = mysqli_stmt_get_result($stmt);

    if ($result) {
        while ($row = mysqli_fetch_assoc($result)) {
            $submissions[] = $row;
        }
    } else {
        $error_message = "Failed to retrieve submissions: " . htmlspecialchars(mysqli_error($conp));
    }
    mysqli_stmt_close($stmt);
} else {
    $error_message = "Database error: " . htmlspecialchars(mysqli_error($conp));
}

// Close connection (only if it hasn't been closed by previous operations and is still open)
if (isset($conp) && $conp instanceof mysqli && !$conp->connect_error) {
    mysqli_close($conp);
}

// Function to get freelancer profile picture path
function getFreelancerProfilePicPath($profile_pic_path) {
    $default_profile_pic = '../src/profile_placeholder.png'; // Path relative to User folder (../User/view_submitted_projects.php)

    if (empty($profile_pic_path)) {
        return $default_profile_pic;
    }
    
    // Normalize path (remove leading slashes if any for consistency)
    $profile_pic_path = ltrim($profile_pic_path, '/');

    // Define base directories where profile pictures might be stored relative to the project root.
    // 'view_submitted_projects.php' is in 'Freelio/User/'.
    // If freelancer profile pics are in 'Freelio/uploads/profile_pics/'
    $freelancer_uploads_root = '../uploads/profile_pics/'; 
    
    // If freelancer profile pics are in 'Freelio/Freelancer/uploads/profile_pics/'
    $freelancer_module_uploads = '../Freelancer/uploads/';

    $possible_full_paths = [
        $profile_pic_path, // If the path in DB is already full or relative to the project root
        $freelancer_uploads_root . basename($profile_pic_path), // E.g., ../uploads/profile_pics/somefile.png
        $freelancer_module_uploads . basename($profile_pic_path), // E.g., ../Freelancer/uploads/profile_pics/somefile.png
        // Add more potential paths if your upload structure is more complex.
        // For example, if the path stored in DB is 'uploads/somefile.png' but uploads is at root:
        '../' . $profile_pic_path, 
    ];
    
    foreach ($possible_full_paths as $path) {
        // Clean 'uploads/uploads/' if it exists in the path string
        $path_cleaned = str_replace('uploads/uploads/', 'uploads/', $path);
        // Clean other potential duplications if any
        $path_cleaned = str_replace('/profile_pics/profile_pics/', '/profile_pics/', $path_cleaned);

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
    <title>Submitted Projects | User Panel</title>
    <link rel="icon" type="image/png" href="../src/logoo.png">
    <link rel="stylesheet" href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/6.4.0/css/all.min.css">
    <link rel="stylesheet" href="https://stackpath.bootstrapcdn.com/bootstrap/4.5.2/css/bootstrap.min.css">
    <style>
        /* Your existing CSS for freelancer_messages.php is good to reuse here, just copy/paste */
        /* General Body and Container Styles */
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

        * {
            box-sizing: border-box;
            margin: 0;
            padding: 0;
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

        /* Header Styling */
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

        /* Submission Card Styles */
        .submission-card {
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

        .submission-card:hover {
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

        .submission-details {
            flex-grow: 1;
        }

        .submission-header {
            display: flex;
            justify-content: space-between;
            align-items: center;
            margin-bottom: 10px;
            flex-wrap: wrap;
        }

        .freelancer-name {
            font-weight: 700;
            color: var(--primary);
            font-size: 1.1em;
        }

        .submission-timestamp {
            font-size: 0.85em;
            color: var(--gray);
        }

        .submission-content p {
            margin-bottom: 5px;
            color: #444;
        }

        .submission-content small {
            font-style: italic;
            color: #777;
        }

        .status-badge {
            padding: 5px 10px;
            border-radius: 5px;
            font-weight: bold;
            font-size: 0.9em;
        }
        .status-pending { background-color: #ffc107; color: #343a40; } /* Yellow */
        .status-accepted { background-color: #28a745; color: white; } /* Green */
        .status-rejected { background-color: #dc3545; color: white; } /* Red */

        .no-submissions {
            text-align: center;
            padding: 50px 20px;
            background-color: #f0f4f7;
            border-radius: 8px;
            color: var(--gray);
            font-size: 1.1em;
            margin-top: 30px;
            box-shadow: inset 0 2px 5px rgba(0, 0, 0, 0.05);
        }

        .no-submissions i {
            color: var(--soft-cyan);
            margin-bottom: 15px;
        }

        @media (max-width: 768px) {
            .container {
                margin: 30px 15px;
                padding: 20px;
            }
            .submission-card {
                flex-direction: column;
                align-items: center;
                text-align: center;
            }
            .profile-pic-container {
                margin-right: 0;
                margin-bottom: 15px;
            }
            .submission-header {
                flex-direction: column;
                gap: 5px;
            }
        }
    </style>
</head>
<body>
    <?php include '../User/components/header.php'; // Adjusted path for User header ?>

    <div class="container">
        <h1><i class="fas fa-box-open"></i> Submitted Projects</h1>

        <?php if (!empty($error_message)): ?>
            <div class="alert alert-danger" role="alert">
                <?= htmlspecialchars($error_message) ?>
            </div>
        <?php endif; ?>

        <?php if (!empty($submissions)): ?>
            <?php foreach ($submissions as $submission): ?>
                <div class="submission-card">
                    <div class="profile-pic-container">
                        <img src="<?= getFreelancerProfilePicPath($submission['freelancer_profile_pic']) ?>" 
                             alt="Freelancer Profile Picture" 
                             onerror="this.src='../src/profile_placeholder.png'">
                    </div>
                    <div class="submission-details">
                        <div class="submission-header">
                            <span class="freelancer-name">From: <?= htmlspecialchars($submission['freelancer_name'] ?? 'Unknown Freelancer') ?></span>
                            <span class="submission-timestamp"><?= date("Y-m-d H:i", strtotime($submission['submitted_at'])) ?></span>
                        </div>
                        <div class="submission-content">
                            <p><strong>Gig:</strong> <?= htmlspecialchars($submission['gig_title'] ?? 'N/A') ?> (ID: <?= htmlspecialchars($submission['gig_id']) ?>)</p>
                            <?php if (!empty($submission['submission_message'])): ?>
                                <p><strong>Message:</strong> <?= nl2br(htmlspecialchars($submission['submission_message'])) ?></p>
                            <?php endif; ?>
                            <p>
                                <strong>File:</strong> 
                                <a href="../uploads/project_submissions/<?= htmlspecialchars($submission['submission_file_path']) ?>" 
                                   download="<?= htmlspecialchars($submission['gig_title'] . '-' . ($submission['freelancer_name'] ?? 'UnknownFreelancer') . '.' . pathinfo($submission['submission_file_path'], PATHINFO_EXTENSION)) ?>">
                                    <i class="fas fa-download"></i> Download File
                                </a>
                            </p>
                            <p>
                                <strong>Status:</strong> 
                                <span class="status-badge status-<?= htmlspecialchars($submission['status']) ?>">
                                    <?= ucfirst(htmlspecialchars($submission['status'])) ?>
                                </span>
                            </p>
                        </div>
                        <div class="submission-actions mt-3 text-right">
                            <?php if ($submission['status'] === 'pending'): ?>
                                <form method="POST" style="display: inline-block;">
                                    <input type="hidden" name="submission_id" value="<?= htmlspecialchars($submission['submission_id']) ?>">
                                    <button type="submit" name="action" value="accept" class="btn btn-sm btn-success">
                                        <i class="fas fa-check-circle"></i> Accept
                                    </button>
                                </form>
                                <form method="POST" style="display: inline-block; margin-left: 5px;">
                                    <input type="hidden" name="submission_id" value="<?= htmlspecialchars($submission['submission_id']) ?>">
                                    <button type="submit" name="action" value="reject" class="btn btn-sm btn-danger">
                                        <i class="fas fa-times-circle"></i> Reject
                                    </button>
                                </form>
                            <?php endif; ?>
                        </div>
                    </div>
                </div>
            <?php endforeach; ?>
        <?php else: ?>
            <div class="no-submissions">
                <p><i class="fas fa-inbox fa-2x mb-3"></i></p>
                <p>No project submissions received yet.</p>
            </div>
        <?php endif; ?>
    </div>

    <script src="https://code.jquery.com/jquery-3.5.1.slim.min.js"></script>
    <script src="https://cdn.jsdelivr.net/npm/@popperjs/core@2.5.4/dist/umd/popper.min.js"></script>
    <script src="https://stackpath.bootstrapcdn.com/bootstrap/4.5.2/js/bootstrap.min.js"></script>
    <?php include '../User/components/footer.php'; // Adjusted path for User footer ?>
</body>
</html>