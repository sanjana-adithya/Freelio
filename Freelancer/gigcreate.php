<?php
// Include your database connection file
require_once('../connection.php');

session_start();

// Redirect if not logged in
if (!isset($_SESSION["user"])) {
    header("Location: login.php");
    exit();
}

// Get the logged-in user ID from session
$logged_in_freelancer_id = $_SESSION['user']['user_id'] ?? null;
if (!$logged_in_freelancer_id) {
    header("Location: login.php");
    exit();
}

// Initialize notification variables
$notification = '';
$notification_type = '';
$notification_icon = '';

// Generate CSRF token if not exists
if (empty($_SESSION['csrf_token'])) {
    $_SESSION['csrf_token'] = bin2hex(random_bytes(32));
}

// Initialize form data for repopulation
$form_data = [
    'title' => '',
    'budget' => '',
    'description' => '',
    'category_id' => ''
];

// Image upload directory
$upload_dir = 'uploads/gigs/';
if (!file_exists($upload_dir)) {
    mkdir($upload_dir, 0777, true);
}

// --- Handle Form Submission ---
if ($_SERVER["REQUEST_METHOD"] === "POST" && isset($_POST['submit'])) {
    // Verify CSRF token
    if (!isset($_POST['csrf_token']) || !hash_equals($_SESSION['csrf_token'], $_POST['csrf_token'])) {
        $notification = 'Invalid form submission. Please try again.';
        $notification_type = 'danger';
        $notification_icon = 'fas fa-exclamation-triangle';
    } else {
        // Sanitize and validate all input data
        $form_data['title'] = trim($_POST['title'] ?? '');
        $form_data['budget'] = trim($_POST['budget'] ?? '');
        $form_data['description'] = trim($_POST['description'] ?? '');
        $form_data['category_id'] = $_POST['category_id'] ?? 0;
        
        // Validate inputs
        $errors = [];
        
        // Title validation
        if (empty($form_data['title'])) {
            $errors[] = 'Title is required';
        } elseif (strlen($form_data['title']) > 255) {
            $errors[] = 'Title must be less than 255 characters';
        }
        
        // Budget validation
        if (!is_numeric($form_data['budget']) || $form_data['budget'] <= 0 || $form_data['budget'] > 999999.99) {
            $errors[] = 'Budget must be a positive number between $0.01 and $999,999.99';
        }
        
        // Description validation
        if (empty($form_data['description'])) {
            $errors[] = 'Description is required';
        } elseif (strlen($form_data['description']) > 5000) {
            $errors[] = 'Description must be less than 5000 characters';
        }
        
        // Category validation
        if (!is_numeric($form_data['category_id']) || $form_data['category_id'] <= 0) {
            $errors[] = 'Please select a valid category';
        }
        
        // Image validation
        $image_path = '';
        if (isset($_FILES['gig_image']) && $_FILES['gig_image']['error'] === UPLOAD_ERR_OK) {
            $file = $_FILES['gig_image'];
            
            // Check file type
            $allowed_types = ['image/jpeg', 'image/png', 'image/gif', 'image/webp'];
            $file_info = finfo_open(FILEINFO_MIME_TYPE);
            $file_mime = finfo_file($file_info, $file['tmp_name']);
            finfo_close($file_info);
            
            if (!in_array($file_mime, $allowed_types)) {
                $errors[] = 'Only JPG, PNG, GIF, or WebP images are allowed';
            }
            
            // Check file size (max 5MB)
            if ($file['size'] > 5 * 1024 * 1024) {
                $errors[] = 'Image size must be less than 5MB';
            }
            
            // Generate unique filename
            $file_ext = pathinfo($file['name'], PATHINFO_EXTENSION);
            $filename = uniqid('gig_') . '.' . $file_ext;
            $target_path = $upload_dir . $filename;
            
            if (empty($errors)) {
                if (!move_uploaded_file($file['tmp_name'], $target_path)) {
                    $errors[] = 'Failed to upload image';
                } else {
                    $image_path = $upload_dir . $filename;
                }
            }
        } else {
            $errors[] = 'Gig image is required';
        }
        
        if (empty($errors)) {
            // Prepare data for database
            $status = "Pending"; // Set initial status to 0 (Pending)
            $create_at = date("Y-m-d H:i:s"); // Get current timestamp
            
            // Escape string inputs
            $title = mysqli_real_escape_string($conp, $form_data['title']);
            $description = mysqli_real_escape_string($conp, $form_data['description']);
            $budget = floatval($form_data['budget']);
            $category_id = intval($form_data['category_id']);
            $image_path = mysqli_real_escape_string($conp, $image_path);
            
            // Prepare the SQL INSERT statement using prepared statement
            $insert_sql = "INSERT INTO gigs (freelancer_id, title, budget, description, category_id, create_at, status, image_path)
                           VALUES (?, ?, ?, ?, ?, ?, ?, ?)";

            $stmt = mysqli_prepare($conp, $insert_sql);

            if ($stmt) {
                // Bind parameters
                mysqli_stmt_bind_param($stmt, 'isdssiss', 
                    $logged_in_freelancer_id,
                    $title,
                    $budget,
                    $description,
                    $category_id,
                    $create_at,
                    $status,
                    $image_path
                );

                if (mysqli_stmt_execute($stmt)) {
                    $notification = 'Your gig will be visible to clients once it is approved by the Trust & Safety Team.';
                    $notification_type = 'success';
                    $notification_icon = 'fas fa-check-circle';
                    
                    // Regenerate CSRF token
                    $_SESSION['csrf_token'] = bin2hex(random_bytes(32));
                    
                    // Clear form data
                    $form_data = [
                        'title' => '',
                        'budget' => '',
                        'description' => '',
                        'category_id' => ''
                    ];
                } else {
                    // Delete uploaded image if database insert failed
                    if ($image_path && file_exists($image_path)) {
                        unlink($image_path);
                    }
                    
                    $notification = 'Gig creation failed! Please try again.';
                    $notification_type = 'danger';
                    $notification_icon = 'fas fa-exclamation-triangle';
                    error_log("Database error: " . mysqli_error($conp));
                }
                
                mysqli_stmt_close($stmt);
            } else {
                // Delete uploaded image if statement preparation failed
                if ($image_path && file_exists($image_path)) {
                    unlink($image_path);
                }
                
                $notification = 'Database error: Could not prepare statement.';
                $notification_type = 'danger';
                $notification_icon = 'fas fa-exclamation-triangle';
                error_log("Prepare statement error: " . mysqli_error($conp));
            }
        } else {
            $notification = implode('<br>', $errors);
            $notification_type = 'danger';
            $notification_icon = 'fas fa-exclamation-triangle';
        }
    }
}

// --- Load Categories for Dropdown ---
$categories = [];
$category_query = mysqli_query($conp, "SELECT category_id, name FROM categories ORDER BY name ASC");

if ($category_query) {
    while ($row = mysqli_fetch_assoc($category_query)) {
        $categories[] = $row;
    }
    mysqli_free_result($category_query);
} else {
    error_log("Error fetching categories: " . mysqli_error($conp));
    $notification = 'Could not load categories. Please try again later.';
    $notification_type = 'danger';
    $notification_icon = 'fas fa-exclamation-triangle';
}
?>
<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Create New Gig | Freelio</title>
    <link rel="icon" type="image/png" sizes="720*720" href="../src/logoo.png" />
    <link rel="stylesheet" href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/6.4.0/css/all.min.css">
        <script src="https://kit.fontawesome.com/2d4cb77b3b.js" crossorigin="anonymous"></script>
                <script src="https://kit.fontawesome.com/2d4cb77b3b.js" crossorigin="anonymous"></script>
    <style>
        :root {
            --primary: #096B68;
            --accent: #129990;
            --light-bg: #FFFBDE;
            --soft-cyan: #90D1CA;
            --glow: #129990;
            --gray: #6c757d;
            --light-gray: #f8f9fa;
            --border-radius: 12px;
            --box-shadow: 0 8px 30px rgba(0, 0, 0, 0.08);
            --transition: all 0.3s ease;
        }

        * {
            box-sizing: border-box;
            margin: 0;
            padding: 0;
        }

        body {
            font-family: 'Segoe UI', Tahoma, Geneva, Verdana, sans-serif;
            background-color: var(--light-bg);
            color: #333;
            line-height: 1.6;
        }

        .container {
            max-width: 900px;
            margin: 30px auto;
            padding: 0 20px;
        }

        .gig-card {
            background: white;
            border-radius: var(--border-radius);
            box-shadow: var(--box-shadow);
            overflow: hidden;
            margin-bottom: 30px;
            transition: var(--transition);
        }

        .gig-header {
            text-align: center;
            padding: 40px 30px;
            background: linear-gradient(135deg, var(--primary), var(--accent));
            color: white;
            position: relative;
            overflow: hidden;
        }

        .gig-header::before {
            content: '';
            position: absolute;
            top: -50px;
            right: -50px;
            width: 200px;
            height: 200px;
            background: rgba(255, 255, 255, 0.1);
            border-radius: 50%;
        }

        .gig-header::after {
            content: '';
            position: absolute;
            bottom: -80px;
            left: -80px;
            width: 250px;
            height: 250px;
            background: rgba(255, 255, 255, 0.05);
            border-radius: 50%;
        }

        .gig-header .icon {
            font-size: 3.5rem;
            margin-bottom: 20px;
            display: inline-block;
            background: rgba(255, 255, 255, 0.2);
            width: 90px;
            height: 90px;
            line-height: 90px;
            border-radius: 50%;
            animation: pulse 2s infinite;
        }

        @keyframes pulse {
            0% { transform: scale(1); }
            50% { transform: scale(1.05); }
            100% { transform: scale(1); }
        }

        .gig-header h1 {
            margin: 0;
            font-size: 2.2rem;
            font-weight: 600;
            position: relative;
            z-index: 1;
        }

        .gig-header p {
            margin-top: 15px;
            opacity: 0.9;
            position: relative;
            z-index: 1;
        }

        .gig-body {
            padding: 40px;
        }

        .form-group {
            margin-bottom: 25px;
            position: relative;
        }

        .form-label {
            display: block;
            margin-bottom: 10px;
            font-weight: 500;
            color: var(--primary-dark);
            font-size: 0.95rem;
        }

        .form-label span {
            color: #dc3545;
        }

        .input-wrapper {
            position: relative;
        }

        .input-icon {
            position: absolute;
            left: 18px;
            top: 50%;
            transform: translateY(-50%);
            color: var(--gray);
            font-size: 1.1rem;
        }

        .form-input {
            width: 100%;
            padding: 14px 20px 14px 50px;
            border: 2px solid #e9ecef;
            border-radius: var(--border-radius);
            font-size: 1rem;
            transition: var(--transition);
            background-color: #f8f9fa;
            color: #495057;
        }

        .form-input:focus {
            outline: none;
            border-color: var(--accent);
            background-color: white;
            box-shadow: 0 0 0 3px rgba(18, 153, 144, 0.15);
        }

        textarea.form-input {
            padding: 15px;
            min-height: 180px;
            resize: vertical;
        }

        select.form-input {
            padding: 14px 20px;
            appearance: none;
            background-image: url("data:image/svg+xml;charset=UTF-8,%3csvg xmlns='http://www.w3.org/2000/svg' viewBox='0 0 24 24' fill='none' stroke='currentColor' stroke-width='2' stroke-linecap='round' stroke-linejoin='round'%3e%3cpolyline points='6 9 12 15 18 9'%3e%3c/polyline%3e%3c/svg%3e");
            background-repeat: no-repeat;
            background-position: right 18px center;
            background-size: 1em;
        }

        /* Custom dropdown hover color */
        select.form-input option:hover {
            background-color: var(--soft-cyan) !important;
            color: white;
        }

        .file-upload-wrapper {
            position: relative;
            margin-bottom: 5px;
        }

        .file-upload-input {
            width: 0.1px;
            height: 0.1px;
            opacity: 0;
            overflow: hidden;
            position: absolute;
            z-index: -1;
        }

        .file-upload-label {
            display: flex;
            align-items: center;
            padding: 14px 20px;
            border: 2px dashed #e9ecef;
            border-radius: var(--border-radius);
            background-color: #f8f9fa;
            cursor: pointer;
            transition: var(--transition);
        }

        .file-upload-label:hover {
            border-color: var(--accent);
            background-color: rgba(18, 153, 144, 0.05);
        }

        .file-upload-label i {
            margin-right: 15px;
            font-size: 1.5rem;
            color: var(--primary);
        }

        .file-upload-text {
            flex: 1;
        }

        .file-upload-text h4 {
            margin: 0 0 5px 0;
            font-size: 1rem;
            color: #495057;
        }

        .file-upload-text p {
            margin: 0;
            font-size: 0.85rem;
            color: var(--gray);
        }

        .file-preview {
            margin-top: 15px;
            display: none;
        }

        .file-preview img {
            max-width: 200px;
            max-height: 150px;
            border-radius: 8px;
            border: 1px solid #e9ecef;
            display: block;
        }

        .btn-submit {
            width: 100%;
            padding: 16px;
            background: linear-gradient(135deg, var(--primary), var(--accent));
            color: white;
            border: none;
            border-radius: var(--border-radius);
            font-size: 1.1rem;
            font-weight: 600;
            cursor: pointer;
            transition: var(--transition);
            margin-top: 20px;
            display: flex;
            align-items: center;
            justify-content: center;
            box-shadow: 0 4px 15px rgba(9, 107, 104, 0.3);
        }

        .btn-submit:hover {
            transform: translateY(-3px);
            box-shadow: 0 8px 25px rgba(9, 107, 104, 0.4);
        }

        .btn-submit:active {
            transform: translateY(0);
        }

        .btn-submit i {
            margin-right: 10px;
            font-size: 1.2rem;
        }

        .notification {
            max-width: 900px;
            margin: 30px auto 0;
            padding: 0 20px;
        }

        .custom-alert {
            padding: 18px 25px;
            border-radius: var(--border-radius);
            display: flex;
            align-items: center;
            margin-bottom: 25px;
            position: relative;
            overflow: hidden;
            box-shadow: 0 4px 15px rgba(0, 0, 0, 0.08);
        }

        .custom-alert::before {
            content: '';
            position: absolute;
            left: 0;
            top: 0;
            width: 5px;
            height: 100%;
        }

        .alert-success {
            background-color: #f0fdf4;
            color: #166534;
            border-left: 5px solid #22c55e;
        }

        .alert-danger {
            background-color: #fef2f2;
            color: #991b1b;
            border-left: 5px solid #ef4444;
        }

        .alert-icon {
            font-size: 1.8rem;
            margin-right: 20px;
            min-width: 40px;
            text-align: center;
        }

        .alert-content {
            flex: 1;
        }

        .alert-title {
            font-weight: 600;
            margin-bottom: 5px;
            font-size: 1.1rem;
        }

        .alert-message {
            font-size: 0.95rem;
            line-height: 1.5;
        }

        .alert-close {
            background: none;
            border: none;
            font-size: 1.5rem;
            cursor: pointer;
            padding: 0 0 0 20px;
            color: inherit;
            opacity: 0.7;
            transition: var(--transition);
        }

        .alert-close:hover {
            opacity: 1;
        }

        .character-counter {
            text-align: right;
            font-size: 0.8rem;
            color: var(--gray);
            margin-top: 5px;
        }

        .budget-prefix {
            position: absolute;
            left: 50px;
            top: 50%;
            transform: translateY(-50%);
            color: var(--gray);
            font-weight: 500;
            pointer-events: none;
        }

        @media (max-width: 768px) {
            .container {
                margin: 20px auto;
                padding: 0 15px;
            }
            
            .gig-header {
                padding: 30px 20px;
            }
            
            .gig-header h1 {
                font-size: 1.8rem;
            }
            
            .gig-body {
                padding: 30px 20px;
            }
            
            .form-input {
                padding: 12px 15px 12px 45px;
            }
            
            .file-upload-label {
                padding: 12px 15px;
            }
            
            .btn-submit {
                padding: 14px;
                font-size: 1rem;
            }
        }

        @media (max-width: 480px) {
            .gig-header .icon {
                width: 70px;
                height: 70px;
                line-height: 70px;
                font-size: 2.5rem;
            }
            
            .file-upload-label {
                flex-direction: column;
                text-align: center;
            }
            
            .file-upload-label i {
                margin-right: 0;
                margin-bottom: 10px;
            }
            
            .file-preview img {
                max-width: 100%;
            }
        }

        /* Floating animation for header icon */
        @keyframes float {
            0% { transform: translateY(0px); }
            50% { transform: translateY(-10px); }
            100% { transform: translateY(0px); }
        }

        .gig-header .icon {
            animation: float 3s ease-in-out infinite;
        }

        /* Tooltip styles */
        .tooltip {
            position: relative;
            display: inline-block;
            margin-left: 5px;
            color: var(--primary);
            cursor: pointer;
        }

        .tooltip .tooltiptext {
            visibility: hidden;
            width: 200px;
            background-color: #333;
            color: #fff;
            text-align: center;
            border-radius: 6px;
            padding: 10px;
            position: absolute;
            z-index: 1;
            bottom: 125%;
            left: 50%;
            transform: translateX(-50%);
            opacity: 0;
            transition: opacity 0.3s;
            font-size: 0.85rem;
            font-weight: normal;
        }

        .tooltip:hover .tooltiptext {
            visibility: visible;
            opacity: 1;
        }

        /* Loading spinner */
        .spinner {
            display: none;
            width: 20px;
            height: 20px;
            border: 3px solid rgba(255, 255, 255, 0.3);
            border-radius: 50%;
            border-top-color: white;
            animation: spin 1s ease-in-out infinite;
            margin-left: 10px;
        }

        @keyframes spin {
            to { transform: rotate(360deg); }
        }
    </style>
</head>
<body>
    <?php include 'Component/header.php'; ?>
    <?php if ($notification): ?>
        <div class="notification">
            <div class="custom-alert alert-<?= htmlspecialchars($notification_type) ?>">
                <i class="<?= htmlspecialchars($notification_icon) ?> alert-icon"></i>
                <div class="alert-content">
                    <div class="alert-title">
                        <?= $notification_type === 'success' ? 'Success!' : ($notification_type === 'danger' ? 'Error!' : 'Notice!') ?>
                    </div>
                    <div class="alert-message"><?= htmlspecialchars($notification) ?></div>
                </div>
                <button class="alert-close" aria-label="Close">&times;</button>
            </div>
        </div>
    <?php endif; ?>

    <div class="container">
        <div class="gig-card">
            <div class="gig-header">
                <div class="icon">
                    <i class="fas fa-briefcase"></i>
                </div>
                <h1>Create Your Gig</h1>
                <p>Showcase your services and attract potential clients</p>
            </div>

            <div class="gig-body">
                <form action="" method="POST" id="gigForm" enctype="multipart/form-data">
                    <input type="hidden" name="csrf_token" value="<?= htmlspecialchars($_SESSION['csrf_token']) ?>">
                    <input type="hidden" name="submit" value="1">

                    <div class="form-group">
                        <label class="form-label" for="title">
                            Gig Title 
                            <span class="tooltip">
                                <i class="fas fa-info-circle"></i>
                                <span class="tooltiptext">Be specific about what you're offering (e.g., "I will design a professional logo in 24 hours")</span>
                            </span>
                            <span>*</span>
                        </label>
                        <div class="input-wrapper">
                            <i class="fas fa-heading input-icon"></i>
                            <input type="text" class="form-input" name="title" id="title" 
                                   placeholder="e.g. I will design a professional logo in 24 hours" 
                                   value="<?= htmlspecialchars($form_data['title']) ?>" 
                                   required maxlength="255">
                        </div>
                        <div class="character-counter"><span id="title-counter">0</span>/255 characters</div>
                    </div>

                    <div class="form-group">
                        <label class="form-label" for="budget">
                            Budget 
                            <span class="tooltip">
                                <i class="fas fa-info-circle"></i>
                                <span class="tooltiptext">Set a fair price for your service based on market rates</span>
                            </span>
                            <span>*</span>
                        </label>
                        <div class="input-wrapper">
                            <span class="budget-prefix">$</span>
                            <input type="number" class="form-input" name="budget" id="budget" 
                                   step="0.01" min="0.01" placeholder="50.00" 
                                   value="<?= htmlspecialchars($form_data['budget']) ?>" 
                                   required max="999999.99" style="padding-left: 65px;">
                        </div>
                    </div>

                    <div class="form-group">
                        <label class="form-label" for="description">
                            Description 
                            <span class="tooltip">
                                <i class="fas fa-info-circle"></i>
                                <span class="tooltiptext">Detail what you'll deliver, your process, and any requirements from the client</span>
                            </span>
                            <span>*</span>
                        </label>
                        <textarea class="form-input" name="description" id="description" rows="5" 
                                  placeholder="Describe what you'll deliver, your process, and any requirements from the client..." 
                                  required maxlength="5000"><?= htmlspecialchars($form_data['description']) ?></textarea>
                        <div class="character-counter"><span id="description-counter">0</span>/5000 characters</div>
                    </div>

                    <div class="form-group">
                        <label class="form-label" for="category_id">
                            Category 
                            <span class="tooltip">
                                <i class="fas fa-info-circle"></i>
                                <span class="tooltiptext">Select the category that best matches your service</span>
                            </span>
                            <span>*</span>
                        </label>
                        <select class="form-input" name="category_id" id="category_id" required>
                            <option value="">Select a category</option>
                            <?php foreach ($categories as $category): ?>
                                <option value="<?= htmlspecialchars($category['category_id']) ?>" 
                                    <?= $form_data['category_id'] == $category['category_id'] ? 'selected' : '' ?>>
                                    <?= htmlspecialchars($category['name']) ?>
                                </option>
                            <?php endforeach; ?>
                        </select>
                    </div>

                    <div class="form-group">
                        <label class="form-label" for="gig_image">
                            Gig Image 
                            <span class="tooltip">
                                <i class="fas fa-info-circle"></i>
                                <span class="tooltiptext">Upload a high-quality image that represents your service (JPEG, PNG, or GIF)</span>
                            </span>
                            <span>*</span>
                        </label>
                        <div class="file-upload-wrapper">
                            <input type="file" class="file-upload-input" name="gig_image" id="gig_image" 
                                   accept="image/jpeg, image/png, image/gif" required>
                            <label for="gig_image" class="file-upload-label">
                                <i class="fas fa-cloud-upload-alt"></i>
                                <div class="file-upload-text">
                                    <h4>Upload Gig Image</h4>
                                    <p>Click to browse or drag and drop (Max 5MB)</p>
                                </div>
                            </label>
                        </div>
                        <div class="file-preview" id="file-preview">
                            <img id="preview-image" src="#" alt="Preview" style="display: none;">
                        </div>
                    </div>

                    <button type="submit" class="btn-submit" id="submit-btn">
                        <i class="fas fa-plus-circle"></i> Create Gig
                        <div class="spinner" id="spinner"></div>
                    </button>
                </form>
            </div>
        </div>
    </div>

    <script>
        // Character counters
        document.getElementById('title').addEventListener('input', function() {
            const counter = document.getElementById('title-counter');
            counter.textContent = this.value.length;
        });

        document.getElementById('description').addEventListener('input', function() {
            const counter = document.getElementById('description-counter');
            counter.textContent = this.value.length;
        });

        // Initialize counters on page load
        document.addEventListener('DOMContentLoaded', function() {
            document.getElementById('title-counter').textContent = 
                document.getElementById('title').value.length;
            document.getElementById('description-counter').textContent = 
                document.getElementById('description').value.length;
        });

        // Image preview
        document.getElementById('gig_image').addEventListener('change', function(e) {
            const file = e.target.files[0];
            if (file) {
                const reader = new FileReader();
                reader.onload = function(event) {
                    const preview = document.getElementById('preview-image');
                    preview.src = event.target.result;
                    preview.style.display = 'block';
                    document.getElementById('file-preview').style.display = 'block';
                }
                reader.readAsDataURL(file);
            }
        });

        // Form validation
        document.getElementById('gigForm').addEventListener('submit', function(e) {
            const budgetInput = document.getElementById('budget');
            const budgetValue = parseFloat(budgetInput.value);
            const submitBtn = document.getElementById('submit-btn');
            const spinner = document.getElementById('spinner');

            if (isNaN(budgetValue)) {
                e.preventDefault();
                showAlert('Please enter a valid budget amount', 'error');
                budgetInput.focus();
                return false;
            }

            if (budgetValue <= 0 || budgetValue > 999999.99) {
                e.preventDefault();
                showAlert('Budget must be between $0.01 and $999,999.99', 'error');
                budgetInput.focus();
                return false;
            }

            // Validate image file
            const fileInput = document.getElementById('gig_image');
            if (fileInput.files.length === 0) {
                e.preventDefault();
                showAlert('Please select an image for your gig', 'error');
                fileInput.focus();
                return false;
            }

            // Show loading spinner
            submitBtn.disabled = true;
            spinner.style.display = 'inline-block';
            submitBtn.querySelector('i').style.display = 'none';

            return true;
        });

        // Show alert function
        function showAlert(message, type) {
            const alertBox = document.createElement('div');
            alertBox.className = `custom-alert alert-${type}`;
            alertBox.innerHTML = `
                <i class="fas fa-${type === 'error' ? 'exclamation-triangle' : 'check-circle'} alert-icon"></i>
                <div class="alert-content">
                    <div class="alert-title">${type === 'error' ? 'Error' : 'Success'}</div>
                    <div class="alert-message">${message}</div>
                </div>
                <button class="alert-close" onclick="this.parentElement.remove()">&times;</button>
            `;
            
            const container = document.querySelector('.container');
            container.insertBefore(alertBox, container.firstChild);
            
            // Auto remove after 5 seconds
            setTimeout(() => {
                alertBox.remove();
            }, 5000);
        }

        // Close notification functionality
        document.addEventListener('DOMContentLoaded', () => {
            const closeButtons = document.querySelectorAll('.alert-close');
            closeButtons.forEach(button => {
                button.addEventListener('click', () => {
                    button.closest('.custom-alert').style.opacity = '0';
                    setTimeout(() => {
                        button.closest('.custom-alert').remove();
                    }, 300);
                });
            });
            
            // Auto-hide success notifications after 5 seconds
            const successNotification = document.querySelector('.alert-success');
            if (successNotification) {
                setTimeout(() => {
                    successNotification.style.opacity = '0';
                    setTimeout(() => {
                        successNotification.remove();
                    }, 300);
                }, 5000);
            }
        });

        // Drag and drop for file upload
        const fileUploadLabel = document.querySelector('.file-upload-label');
        
        ['dragenter', 'dragover', 'dragleave', 'drop'].forEach(eventName => {
            fileUploadLabel.addEventListener(eventName, preventDefaults, false);
        });

        function preventDefaults(e) {
            e.preventDefault();
            e.stopPropagation();
        }

        ['dragenter', 'dragover'].forEach(eventName => {
            fileUploadLabel.addEventListener(eventName, highlight, false);
        });

        ['dragleave', 'drop'].forEach(eventName => {
            fileUploadLabel.addEventListener(eventName, unhighlight, false);
        });

        function highlight() {
            fileUploadLabel.style.borderColor = 'var(--accent)';
            fileUploadLabel.style.backgroundColor = 'rgba(18, 153, 144, 0.1)';
        }

        function unhighlight() {
            fileUploadLabel.style.borderColor = '#e9ecef';
            fileUploadLabel.style.backgroundColor = '#f8f9fa';
        }

        fileUploadLabel.addEventListener('drop', handleDrop, false);

        function handleDrop(e) {
            const dt = e.dataTransfer;
            const files = dt.files;
            document.getElementById('gig_image').files = files;
            
            // Trigger change event to show preview
            const event = new Event('change');
            document.getElementById('gig_image').dispatchEvent(event);
        }
    </script>
    <?php include 'Component/footer.php'; ?>
</body>
</html>