<?php
session_start();
require_once('../connection.php'); // Assuming connection.php is one level up from Freelancer/

// Error reporting - should be disabled in production
error_reporting(E_ALL);
ini_set('display_errors', 1);

$freelancer_id = null;
// Ensure this matches how your freelancer ID is stored in the session after login
// Based on the screenshot (Screenshot 2025-06-18 130741.png), it seems to be $_SESSION['user']['id']
if (isset($_SESSION['user']['id']) && $_SESSION['user']['loggedin'] === true) {
    $freelancer_id = $_SESSION['user']['user_id'];
}

// Redirect if not logged in
if (!$freelancer_id) {
    header("Location: login.php"); // Ensure this redirects to the correct freelancer login page
    exit();
}

$gig_id = isset($_GET['gig_id']) ? intval($_GET['gig_id']) : 0;
$user_id = isset($_GET['user_id']) ? intval($_GET['user_id']) : 0; // Client User ID
$gig_subject = isset($_GET['gig_subject']) ? htmlspecialchars($_GET['gig_subject']) : 'N/A';

$submission_status = ''; // For success/error messages

// Initial check for valid GET parameters
if ($gig_id <= 0 || $user_id <= 0) {
    $submission_status = "<div class='alert alert-danger'>Invalid Gig ID or User ID provided. Please go back to your messages and try again.</div>";
    // We don't exit here, so the form is still displayed, but with an error.
    // The submit button will be hidden due to the condition at the bottom of the HTML.
}

if ($_SERVER['REQUEST_METHOD'] === 'POST' && $gig_id > 0 && $user_id > 0) {
    $submission_message = htmlspecialchars($_POST['submission_message'] ?? '');
    
    // Define the upload directory relative to the project root.
    // If submit_project.php is in 'Freelio/Freelancer/', and uploads is in 'Freelio/',
    // then the path is '../uploads/project_submissions/'.
    $upload_dir = '../uploads/project_submissions/'; 
    
    // Create the directory if it doesn't exist
    if (!is_dir($upload_dir)) {
        // Use 0755 for permissions (user-read/write/execute, group/others-read/execute) for better security
        if (!mkdir($upload_dir, 0755, true)) { 
            $submission_status = "<div class='alert alert-danger'>Error: Could not create upload directory. Check server folder permissions (e.g., set to 0755).</div>";
        }
    }

    if (empty($submission_status)) { // Proceed only if directory creation was successful or already exists
        // Check if file was actually uploaded
        if (!isset($_FILES['project_file']) || $_FILES['project_file']['error'] === UPLOAD_ERR_NO_FILE) {
            $submission_status = "<div class='alert alert-danger'>Please select a file to upload.</div>";
        } else {
            $file_name = $_FILES['project_file']['name'];
            $file_tmp_name = $_FILES['project_file']['tmp_name'];
            $file_error = $_FILES['project_file']['error'];
            $file_size = $_FILES['project_file']['size'];

            $file_ext = strtolower(pathinfo($file_name, PATHINFO_EXTENSION));
            // You can refine allowed types. Common video/image/document/archive types included.
            $allowed_extensions = ['zip', 'rar', 'pdf', 'doc', 'docx', 'jpg', 'jpeg', 'png', 'gif', 'mp4', 'mov', 'avi', 'webp', 'ppt', 'pptx', 'xls', 'xlsx']; 

            if ($file_error !== UPLOAD_ERR_OK) {
                // More detailed error messages for common upload issues
                switch ($file_error) {
                    case UPLOAD_ERR_INI_SIZE:
                    case UPLOAD_ERR_FORM_SIZE:
                        $submission_status = "<div class='alert alert-danger'>Uploaded file '<b>" . htmlspecialchars($file_name) . "</b>' exceeds maximum file size allowed by server (usually 2MB or your PHP 'upload_max_filesize').</div>";
                        break;
                    case UPLOAD_ERR_PARTIAL:
                        $submission_status = "<div class='alert alert-danger'>File upload '<b>" . htmlspecialchars($file_name) . "</b>' was only partially completed. Please try again.</div>";
                        break;
                    case UPLOAD_ERR_NO_TMP_DIR:
                        $submission_status = "<div class='alert alert-danger'>Server error: Missing a temporary folder for uploads.</div>";
                        break;
                    case UPLOAD_ERR_CANT_WRITE:
                        $submission_status = "<div class='alert alert-danger'>Server error: Failed to write file '<b>" . htmlspecialchars($file_name) . "</b>' to disk. Check folder permissions.</div>";
                        break;
                    case UPLOAD_ERR_EXTENSION:
                        $submission_status = "<div class='alert alert-danger'>A PHP extension stopped the file upload.</div>";
                        break;
                    default:
                        $submission_status = "<div class='alert alert-danger'>An unknown file upload error occurred for '<b>" . htmlspecialchars($file_name) . "</b>' (Error Code: " . $file_error . ").</div>";
                }
            } elseif (!in_array($file_ext, $allowed_extensions)) {
                $submission_status = "<div class='alert alert-danger'>Invalid file type for '<b>" . htmlspecialchars($file_name) . "</b>'. Allowed types: " . implode(', ', $allowed_extensions) . "</div>";
            } elseif ($file_size > 50 * 1024 * 1024) { // Max 50MB (adjust as per your needs)
                $submission_status = "<div class='alert alert-danger'>File size too large for '<b>" . htmlspecialchars($file_name) . "</b>'. Maximum allowed is 50MB.</div>";
            } else {
                // Generate a unique file name to prevent overwrites and provide security
                $new_file_name = uniqid('submission_', true) . '.' . $file_ext;
                $file_destination = $upload_dir . $new_file_name;

                if (move_uploaded_file($file_tmp_name, $file_destination)) {
                    // Insert into project_submissions table
                    // Store only the filename in the database, path is managed by the application
                    $insert_query = "INSERT INTO project_submissions (gig_id, freelancer_id, user_id, submission_file_path, submission_message, status) VALUES (?, ?, ?, ?, ?, 'pending')";
                    $stmt = mysqli_prepare($conp, $insert_query);

                    if ($stmt) {
                        mysqli_stmt_bind_param($stmt, 'iiiss', $gig_id, $freelancer_id, $user_id, $new_file_name, $submission_message);
                        if (mysqli_stmt_execute($stmt)) {
                            // Redirect to prevent form resubmission on refresh
                            header("Location: freelancer_messages.php?status=success_submission");
                            exit();
                        } else {
                            $submission_status = "<div class='alert alert-danger'>Database error: Could not save submission. " . htmlspecialchars(mysqli_stmt_error($stmt)) . "</div>";
                            // Delete the uploaded file if database insertion failed
                            unlink($file_destination);
                        }
                        mysqli_stmt_close($stmt);
                    } else {
                        $submission_status = "<div class='alert alert-danger'>Database error: Could not prepare statement. " . htmlspecialchars(mysqli_error($conp)) . "</div>";
                        unlink($file_destination);
                    }
                } else {
                    $submission_status = "<div class='alert alert-danger'>Failed to upload file '<b>" . htmlspecialchars($file_name) . "</b>' to server. Check directory permissions.</div>";
                }
            }
        }
    }
}

// Close connection
if (isset($conp) && $conp instanceof mysqli && !$conp->connect_error) {
    mysqli_close($conp);
}
?>

<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Submit Project | Freelancer Panel</title>
    <link rel="icon" type="image/png" href="../src/logoo.png">
    <link rel="stylesheet" href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/6.4.0/css/all.min.css">
    <link rel="stylesheet" href="https://stackpath.bootstrapcdn.com/bootstrap/4.5.2/css/bootstrap.min.css">
    <style>
        :root { --primary: #096B68; --accent: #129990; --light-bg: #FFFBDE; --soft-cyan: #90D1CA; --glow: #129990; --gray: #6c757d; --light-gray: #f8f9fa; --dark-gray: #343a40; --transition: all 0.3s ease; }
        body { font-family: 'Segoe UI', Tahoma, Geneva, Verdana, sans-serif; background-color: var(--light-gray); color: var(--dark-gray); line-height: 1.6; min-height: 100vh; display: flex; flex-direction: column; }
        .container { max-width: 700px; margin: 50px auto; padding: 30px; background-color: white; border-radius: 10px; box-shadow: 0 10px 30px rgba(0, 0, 0, 0.1); flex-grow: 1; }
        h1 { color: var(--primary); text-align: center; margin-bottom: 30px; font-size: 2.2rem; position: relative; padding-bottom: 10px; display: flex; align-items: center; justify-content: center; gap: 10px; }
        h1::after { content: ''; position: absolute; width: 80px; height: 4px; background: var(--accent); bottom: 0; left: 50%; transform: translateX(-50%); border-radius: 2px; }
        .form-group label { font-weight: bold; color: var(--dark-gray); }
        .btn-primary { background-color: var(--primary); border-color: var(--primary); transition: var(--transition); }
        .btn-primary:hover { background-color: var(--accent); border-color: var(--accent); }
        .alert { margin-top: 20px; }
    </style>
</head>
<body>
    <?php include 'components/header.php'; // Assuming header.php is in Freelancer/components/ ?>

    <div class="container">
        <h1><i class="fas fa-upload"></i> Submit Project</h1>
        
        <?= $submission_status ?>

        <p><strong>Gig Subject:</strong> <?= htmlspecialchars($gig_subject) ?></p>
        <p><strong>Gig ID:</strong> <?= htmlspecialchars($gig_id) ?></p>
        <p><strong>Client User ID:</strong> <?= htmlspecialchars($user_id) ?></p>

        <form action="" method="POST" enctype="multipart/form-data">
            <input type="hidden" name="gig_id" value="<?= htmlspecialchars($gig_id) ?>">
            <input type="hidden" name="user_id" value="<?= htmlspecialchars($user_id) ?>">

            <div class="form-group">
                <label for="project_file">Project File (Max 50MB - .zip, .rar, .pdf, .doc, .docx, images, videos):</label>
                <input type="file" class="form-control-file" id="project_file" name="project_file" required>
            </div>
            <div class="form-group">
                <label for="submission_message">Submission Message (optional):</label>
                <textarea class="form-control" id="submission_message" name="submission_message" rows="5" placeholder="Enter a message for the client..."></textarea>
            </div>
            <?php if ($gig_id > 0 && $user_id > 0): // Only show submit button if IDs are valid ?>
                <button type="submit" class="btn btn-primary btn-block"><i class="fas fa-paper-plane"></i> Submit Project</button>
            <?php else: ?>
                <div class="alert alert-warning">Please return to your messages to submit a project linked to a valid gig.</div>
            <?php endif; ?>
        </form>
    </div>

    <script src="https://code.jquery.com/jquery-3.5.1.slim.min.js"></script>
    <script src="https://cdn.jsdelivr.net/npm/@popperjs/core@2.5.4/dist/umd/popper.min.js"></script>
    <script src="https://stackpath.bootstrapcdn.com/bootstrap/4.5.2/js/bootstrap.min.js"></script>
    <?php include './components/footer.php'; // Assuming footer.php is in Freelancer/components/ ?>
</body>
</html>