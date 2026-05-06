<?php
include('../connection.php'); // Your database connection
session_start();

// Check if user is logged in
if (!isset($_SESSION['user']) || !$_SESSION['user']['loggedin']) {
    header("Location: login.php");
    exit();
}

$logged_in_freelancer_id = $_SESSION['user']['user_id'];
$gig_id = isset($_GET['id']) ? intval($_GET['id']) : 0;

// Initialize variables
$gig = [];
$categories = [];
$errors = [];
$notification = '';
$notification_type = '';
$notification_icon = '';

// Fetch categories for dropdown
$category_query = "SELECT * FROM categories ORDER BY name ASC";
$category_result = mysqli_query($conp, $category_query);
if ($category_result) {
    while ($row = mysqli_fetch_assoc($category_result)) {
        $categories[] = $row;
    }
} else {
    error_log("Error fetching categories: " . mysqli_error($conp));
    $errors[] = "Could not load categories. Please try again later.";
}

// Fetch the gig data if we have an ID
if ($gig_id > 0) {
    $gig_query = "SELECT * FROM gigs WHERE gig_id = ? AND freelancer_id = ?";
    $stmt = mysqli_prepare($conp, $gig_query);
    
    if ($stmt) {
        mysqli_stmt_bind_param($stmt, 'ii', $gig_id, $logged_in_freelancer_id);
        mysqli_stmt_execute($stmt);
        $result = mysqli_stmt_get_result($stmt);
        $gig = mysqli_fetch_assoc($result);
        mysqli_stmt_close($stmt);
        
        if (!$gig) {
            $errors[] = "Gig not found or you don't have permission to edit it.";
            $gig_id = 0; // Reset ID to prevent editing
        }
    } else {
        error_log("Error preparing gig query: " . mysqli_error($conp));
        $errors[] = "Database error. Please try again later.";
    }
} else {
    $errors[] = "No gig specified for editing.";
}

// Handle form submission
if ($_SERVER["REQUEST_METHOD"] === "POST" && $gig_id > 0) {
    // Validate and sanitize inputs
    $title = trim($_POST['title'] ?? '');
    $category_id = intval($_POST['category_id'] ?? 0);
    $description = trim($_POST['description'] ?? '');
    $budget = floatval($_POST['budget'] ?? 0);
    
    // Validate inputs
    if (empty($title)) {
        $errors[] = "Title is required.";
    } elseif (strlen($title) > 100) {
        $errors[] = "Title must be less than 100 characters.";
    }
    
    if (empty($category_id)) {
        $errors[] = "Category is required.";
    }
    
    if (empty($description)) {
        $errors[] = "Description is required.";
    } elseif (strlen($description) > 2000) {
        $errors[] = "Description must be less than 2000 characters.";
    }
    
    if ($budget <= 0) {
        $errors[] = "Budget must be greater than 0.";
    }
    
    // Handle file upload if a new image was provided
    $image_path = $gig['image_path'] ?? ''; // Keep existing image by default
    
    if (isset($_FILES['image']) && $_FILES['image']['error'] === UPLOAD_ERR_OK) {
        $upload_dir = '../Freelancer/uploads/gigs/';
        if (!file_exists($upload_dir)) {
            mkdir($upload_dir, 0777, true);
        }
        
        $file_name = uniqid('gig_') . '_' . basename($_FILES['image']['name']);
        $target_path = $upload_dir . $file_name;
        
        // Validate image
        $allowed_types = ['image/jpeg', 'image/png', 'image/gif'];
        $file_type = mime_content_type($_FILES['image']['tmp_name']);
        
        if (!in_array($file_type, $allowed_types)) {
            $errors[] = "Only JPG, PNG, and GIF images are allowed.";
        } elseif ($_FILES['image']['size'] > 5 * 1024 * 1024) { // 5MB
            $errors[] = "Image size must be less than 5MB.";
        } else {
            if (move_uploaded_file($_FILES['image']['tmp_name'], $target_path)) {
                // Delete old image if it exists and isn't the default
                if (!empty($gig['image_path']) && 
                    file_exists('../Freelancer/' . $gig['image_path']) && 
                    strpos($gig['image_path'], 'default-gig.jpg') === false) {
                    unlink('../Freelancer/' . $gig['image_path']);
                }
                $image_path = 'uploads/gigs/' . $file_name;
            } else {
                $errors[] = "Failed to upload image. Please try again.";
            }
        }
    }
    
    // Update gig if no errors
    if (empty($errors)) {
        // Set status to 'pending' upon any edit
        $new_status = 'pending'; 

        $update_query = "UPDATE gigs SET 
                                title = ?, 
                                category_id = ?, 
                                description = ?, 
                                budget = ?, 
                                image_path = ?,
                                status = ?
                                WHERE gig_id = ? AND freelancer_id = ?";
        
        $stmt = mysqli_prepare($conp, $update_query);
        
        if ($stmt) {
            mysqli_stmt_bind_param($stmt, 'sisdssii', // Added 's' for new_status
                $title, 
                $category_id, 
                $description, 
                $budget, 
                $image_path,
                $new_status, // Bind the new status
                $gig_id,
                $logged_in_freelancer_id
            );
            
            if (mysqli_stmt_execute($stmt)) {
                $notification = 'Gig updated successfully! Your gig will be visible to clients once it is approved by the Trust & Safety Team.';
                $notification_type = 'success';
                $notification_icon = 'fas fa-check-circle';
                
                // Refresh gig data after update
                $gig_query = "SELECT * FROM gigs WHERE gig_id = ? AND freelancer_id = ?";
                $stmt_refresh = mysqli_prepare($conp, $gig_query);
                mysqli_stmt_bind_param($stmt_refresh, 'ii', $gig_id, $logged_in_freelancer_id);
                mysqli_stmt_execute($stmt_refresh);
                $result_refresh = mysqli_stmt_get_result($stmt_refresh);
                $gig = mysqli_fetch_assoc($result_refresh);
                mysqli_stmt_close($stmt_refresh);
            } else {
                $notification = 'Failed to update gig: ' . mysqli_error($conp);
                $notification_type = 'danger';
                $notification_icon = 'fas fa-exclamation-triangle';
                error_log("Update failed: " . mysqli_error($conp));
            }
        } else {
            $notification = 'Database error: Could not prepare update statement.';
            $notification_type = 'danger';
            $notification_icon = 'fas fa-exclamation-triangle';
            error_log("Prepare failed: " . mysqli_error($conp));
        }
    } else {
        // If there are validation errors, set the notification
        $notification = implode('<br>', $errors); // Join multiple errors with line breaks
        $notification_type = 'danger';
        $notification_icon = 'fas fa-exclamation-triangle';
    }
}
?>
<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title><?= $gig_id ? 'Edit Gig' : 'Create Gig' ?> | Freelio</title>
    <link rel="icon" type="image/png" sizes="720*720" href="../src/logoo.png" />
    <link rel="stylesheet" href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/6.4.0/css/all.min.css">
    <!-- Bootstrap CSS -->
    <link href="https://cdn.jsdelivr.net/npm/bootstrap@5.3.0/dist/css/bootstrap.min.css" rel="stylesheet">
    <style>
        :root {
            --primary: #096B68;
            --accent: #129990;
            --light-bg: #FFFBDE;
            --soft-cyan: #90D1CA;
            --glow: #129990;
            --gray: #6c757d;
            --light-gray: #f8f9fa;
        }
        
        body {
            font-family: 'Segoe UI', Tahoma, Geneva, Verdana, sans-serif;
            background-color: #f5f5f5;
            color: #333;
        }
        
        .edit-gig-container {
            max-width: 900px;
            margin: 50px auto;
            padding: 30px;
            background: white;
            border-radius: 12px;
            box-shadow: 0 5px 15px rgba(0, 0, 0, 0.05);
        }
        
        .page-title {
            color: var(--primary);
            margin-bottom: 30px;
            font-weight: 700;
            position: relative;
            padding-bottom: 10px;
        }
        
        .page-title::after {
            content: '';
            position: absolute;
            width: 80px;
            height: 4px;
            background: var(--accent);
            bottom: 0;
            left: 0;
            border-radius: 2px;
        }
        
        .form-label {
            font-weight: 600;
            color: var(--primary);
        }
        
        .form-control, .form-select {
            border-radius: 8px;
            padding: 12px 15px;
            border: 1px solid #ddd;
            transition: all 0.3s;
        }
        
        .form-control:focus, .form-select:focus {
            border-color: var(--accent);
            box-shadow: 0 0 0 0.25rem rgba(18, 153, 144, 0.25);
        }
        
        /* Corrected CSS for .btn.btn-primary */
        .btn.btn-primary { 
            background-color: var(--primary); 
            border-color: var(--primary); 
            padding: 10px 25px; 
            border-radius: 8px; 
            font-weight: 600; 
            transition: all 0.3s; 
        } 
        
        .btn.btn-primary:hover { 
            background-color: var(--accent); 
            border-color: var(--accent); 
            transform: translateY(-2px); 
        }

        /* Existing .btn-primary (might be redundant if .btn.btn-primary covers all cases) */
        .btn-primary {
            background-color: var(--primary);
            border-color: var(--primary);
            padding: 10px 25px;
            border-radius: 8px;
            font-weight: 600;
            transition: all 0.3s;
        }
        
        .btn-primary:hover {
            background-color: var(--accent);
            border-color: var(--accent);
            transform: translateY(-2px);
        }
        
        .btn-outline-secondary {
            border-radius: 8px;
            padding: 10px 25px;
            font-weight: 600;
        }
        
        .image-preview-container {
            margin-top: 20px;
            text-align: center;
        }
        
        .image-preview {
            max-width: 100%;
            max-height: 300px;
            border-radius: 8px;
            border: 1px dashed #ddd;
            padding: 10px;
        }
        
        .current-image-label {
            font-weight: 600;
            color: var(--gray);
            margin-bottom: 10px;
            display: block;
        }
        
        .file-upload-wrapper {
            position: relative;
            margin-bottom: 20px;
        }
        
        .file-upload-label {
            display: block;
            padding: 12px;
            border: 2px dashed #ddd;
            border-radius: 8px;
            text-align: center;
            cursor: pointer;
            transition: all 0.3s;
        }
        
        .file-upload-label:hover {
            border-color: var(--accent);
            background-color: rgba(18, 153, 144, 0.05);
        }
        
        .file-upload-input {
            position: absolute;
            left: 0;
            top: 0;
            opacity: 0;
            width: 100%;
            height: 100%;
            cursor: pointer;
        }
        
        .notification {
            margin-bottom: 30px;
        }
        
        @media (max-width: 768px) {
            .edit-gig-container {
                margin: 20px;
                padding: 20px;
            }
        }
    </style>
</head>
<body>
    <?php include 'Component/header.php'; ?>
    
    <div class="container">
        <?php if ($notification): ?>
            <div class="notification">
                <div class="alert alert-<?= htmlspecialchars($notification_type) ?> alert-dismissible fade show" role="alert">
                    <i class="<?= htmlspecialchars($notification_icon) ?> me-2"></i>
                    <?= $notification ?>
                    <button type="button" class="btn-close" data-bs-dismiss="alert" aria-label="Close"></button>
                </div>
            </div>
        <?php endif; ?>
        
        <?php if (!empty($errors) || $gig_id === 0): ?>
            <?php if ($gig_id === 0): ?>
                <div class="edit-gig-container text-center py-5">
                    <h1 class="page-title">Gig Not Found</h1>
                    <p class="lead">The gig you're trying to edit doesn't exist or you don't have permission to edit it.</p>
                    <a href="my_gigs.php" class="btn btn-primary mt-3">
                        <i class="fas fa-arrow-left me-2"></i> Back to My Gigs
                    </a>
                </div>
            <?php endif; ?>
        <?php else: ?>
            <div class="edit-gig-container">
                <h1 class="page-title">Edit Gig</h1>
                
                <form method="POST" enctype="multipart/form-data">
                    <div class="row">
                        <div class="col-md-8">
                            <div class="mb-4">
                                <label for="title" class="form-label">Gig Title</label>
                                <input type="text" class="form-control" id="title" name="title" 
                                       value="<?= htmlspecialchars($gig['title']) ?>" required maxlength="100">
                            </div>
                            
                            <div class="mb-4">
                                <label for="category_id" class="form-label">Category</label>
                                <select class="form-select" id="category_id" name="category_id" required>
                                    <option value="">Select a category</option>
                                    <?php foreach ($categories as $category): ?>
                                        <option value="<?= $category['category_id'] ?>" 
                                            <?= $category['category_id'] == $gig['category_id'] ? 'selected' : '' ?>>
                                            <?= htmlspecialchars($category['name']) ?>
                                        </option>
                                    <?php endforeach; ?>
                                </select>
                            </div>
                            
                            <div class="mb-4">
                                <label for="description" class="form-label">Description</label>
                                <textarea class="form-control" id="description" name="description" 
                                          rows="6" required maxlength="2000"><?= htmlspecialchars($gig['description']) ?></textarea>
                            </div>
                            
                            <div class="mb-4">
                                <label for="budget" class="form-label">Budget ($)</label>
                                <input type="number" class="form-control" id="budget" name="budget" 
                                       step="0.01" min="5" value="<?= htmlspecialchars($gig['budget']) ?>" required>
                            </div>
                        </div>
                        
                        <div class="col-md-4">
                            <div class="mb-4">
                                <label class="form-label">Gig Image</label>
                                
                                <?php if (!empty($gig['image_path'])): ?>
                                    <span class="current-image-label">Current Image:</span>
                                    <div class="image-preview-container">
                                        <img src="../Freelancer/<?= htmlspecialchars($gig['image_path']) ?>" 
                                             alt="Current gig image" class="image-preview"
                                             onerror="this.src='../Freelancer/uploads/gigs/default-gig.jpg'">
                                    </div>
                                <?php endif; ?>
                                
                                <div class="file-upload-wrapper mt-3">
                                    <label for="image" class="file-upload-label">
                                        <i class="fas fa-cloud-upload-alt fa-2x mb-2" style="color: var(--accent);"></i>
                                        <div>Click to upload new image</div>
                                        <div class="small text-muted mt-1">JPG, PNG or GIF (Max 5MB)</div>
                                    </label>
                                    <input type="file" id="image" name="image" class="file-upload-input" accept="image/*">
                                </div>
                            </div>
                            
                            <div class="d-grid gap-2 mt-6">
                                <button type="submit" class="btn btn-primary">
                                    <i class="fas fa-save me-2"></i> Save Changes
                                </button>
                                <a href="my_gigs.php" class="btn btn-outline-secondary">
                                    <i class="fas fa-times me-2"></i> Cancel
                                </a>
                            </div>
                        </div>
                    </div>
                </form>
            </div>
        <?php endif; ?>
    </div>
    
    <!-- Bootstrap JS Bundle with Popper -->
    <script src="https://cdn.jsdelivr.net/npm/bootstrap@5.3.0/dist/js/bootstrap.bundle.min.js"></script>
    <script>
        // Preview image before upload
        document.getElementById('image').addEventListener('change', function(e) {
            const file = e.target.files[0];
            if (file) {
                const reader = new FileReader();
                reader.onload = function(e) {
                    const previewContainer = document.querySelector('.image-preview-container');
                    let img = previewContainer.querySelector('img');
                    
                    if (!img) {
                        img = document.createElement('img');
                        img.className = 'image-preview';
                        previewContainer.innerHTML = '';
                        previewContainer.appendChild(img);
                    }
                    
                    img.src = e.target.result;
                }
                reader.readAsDataURL(file);
            }
        });
        
        // Show alert for 5 seconds then fade out
        document.addEventListener('DOMContentLoaded', () => {
            const alert = document.querySelector('.alert');
            if (alert) {
                setTimeout(() => {
                    const bsAlert = new bootstrap.Alert(alert);
                    bsAlert.close();
                }, 5000);
            }
        });
    </script>
    <?php include 'Component/footer.php'; ?>
</body>

</html>
