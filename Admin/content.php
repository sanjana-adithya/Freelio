<?php
session_start();

// Check if admin is logged in
if (!isset($_SESSION['admin'])) {
    header('Location: login.php');
    exit();
}

// Include database connection
require_once '../connection.php';

// Get admin name from session
$adminName = $_SESSION['admin']['name'] ?? 'Admin';

// ======================
// CATEGORY MANAGEMENT
// ======================
$upload_directory = "uploads/"; // Directory to save category images
if (!is_dir($upload_directory)) {
    mkdir($upload_directory, 0777, true);
}

// Add Category
if (isset($_POST['add_category'])) {
    $name = mysqli_real_escape_string($conp, $_POST['name']);
    $description = mysqli_real_escape_string($conp, $_POST['description']);
    $image = '';

    if (isset($_FILES['image']) && $_FILES['image']['error'] === UPLOAD_ERR_OK) {
        $image_name = basename($_FILES['image']['name']);
        $target_file = $upload_directory . $image_name;
        $image_file_type = strtolower(pathinfo($target_file, PATHINFO_EXTENSION));

        $allowed_types = array('jpg', 'png', 'jpeg', 'gif');
        if (in_array($image_file_type, $allowed_types)) {
            if (move_uploaded_file($_FILES['image']['tmp_name'], $target_file)) {
                $image = $image_name;
            } else {
                $_SESSION['message'] = "Error uploading image.";
                $_SESSION['message_type'] = "danger";
            }
        } else {
            $_SESSION['message'] = "Only JPG, JPEG, PNG & GIF files are allowed.";
            $_SESSION['message_type'] = "danger";
        }
    }

    $stmt = mysqli_prepare($conp, "INSERT INTO categories (name, description, image) VALUES (?, ?, ?)");
    mysqli_stmt_bind_param($stmt, "sss", $name, $description, $image);

    if (mysqli_stmt_execute($stmt)) {
        $_SESSION['message'] = "Category added successfully!";
        $_SESSION['message_type'] = "success";
    } else {
        $_SESSION['message'] = "Error: " . mysqli_stmt_error($stmt);
        $_SESSION['message_type'] = "danger";
    }
    mysqli_stmt_close($stmt);
}

// Update Category
if (isset($_POST['update_category'])) {
    $category_id = (int)$_POST['category_id'];
    $name = mysqli_real_escape_string($conp, $_POST['name']);
    $description = mysqli_real_escape_string($conp, $_POST['description']);
    $current_image = mysqli_real_escape_string($conp, $_POST['current_image']);
    $image = $current_image;

    if (isset($_FILES['image']) && $_FILES['image']['error'] === UPLOAD_ERR_OK) {
        $image_name = basename($_FILES['image']['name']);
        $target_file = $upload_directory . $image_name;
        $image_file_type = strtolower(pathinfo($target_file, PATHINFO_EXTENSION));

        $allowed_types = array('jpg', 'png', 'jpeg', 'gif');
        if (in_array($image_file_type, $allowed_types)) {
            if (move_uploaded_file($_FILES['image']['tmp_name'], $target_file)) {
                $image = $image_name;
                if (!empty($current_image) && $current_image != $image_name && file_exists($upload_directory . $current_image)) {
                    unlink($upload_directory . $current_image);
                }
            } else {
                $_SESSION['message'] = "Error uploading new image.";
                $_SESSION['message_type'] = "danger";
            }
        } else {
            $_SESSION['message'] = "Only JPG, JPEG, PNG & GIF files are allowed.";
            $_SESSION['message_type'] = "danger";
        }
    }

    $stmt = mysqli_prepare($conp, "UPDATE categories SET name=?, description=?, image=? WHERE category_id=?");
    mysqli_stmt_bind_param($stmt, "sssi", $name, $description, $image, $category_id);

    if (mysqli_stmt_execute($stmt)) {
        $_SESSION['message'] = "Category updated successfully!";
        $_SESSION['message_type'] = "success";
    } else {
        $_SESSION['message'] = "Error: " . mysqli_stmt_error($stmt);
        $_SESSION['message_type'] = "danger";
    }
    mysqli_stmt_close($stmt);
}

// Delete Category
if (isset($_POST['confirm_delete_category'])) {
    $category_id = (int)$_POST['category_id'];

    $stmt_img = mysqli_prepare($conp, "SELECT image FROM categories WHERE category_id = ?");
    mysqli_stmt_bind_param($stmt_img, "i", $category_id);
    mysqli_stmt_execute($stmt_img);
    mysqli_stmt_bind_result($stmt_img, $image_to_delete);
    mysqli_stmt_fetch($stmt_img);
    mysqli_stmt_close($stmt_img);

    $stmt = mysqli_prepare($conp, "DELETE FROM categories WHERE category_id=?");
    mysqli_stmt_bind_param($stmt, "i", $category_id);

    if (mysqli_stmt_execute($stmt)) {
        if (!empty($image_to_delete) && file_exists($upload_directory . $image_to_delete)) {
            unlink($upload_directory . $image_to_delete);
        }
        $_SESSION['message'] = "Category deleted successfully!";
        $_SESSION['message_type'] = "success";
    } else {
        $_SESSION['message'] = "Error: " . mysqli_stmt_error($stmt);
        $_SESSION['message_type'] = "danger";
    }
    mysqli_stmt_close($stmt);
    header("Location: content.php");
    exit();
}

// ======================
// GIG MANAGEMENT
// ======================
// Handle gig status change
if ($_SERVER['REQUEST_METHOD'] === 'POST' && isset($_POST['change_status'])) {
    if (!isset($_POST['gig_id']) || !isset($_POST['new_status'])) {
        $_SESSION['message'] = "Missing required fields for status update!";
        $_SESSION['message_type'] = "danger";
        header("Location: content.php");
        exit;
    }
    
    $gig_id = (int)$_POST['gig_id'];
    $new_status = trim($_POST['new_status']);
    
    $allowed_statuses = ['pending', 'active', 'inactive'];
    if (!in_array($new_status, $allowed_statuses)) {
        $_SESSION['message'] = "Invalid status value provided!";
        $_SESSION['message_type'] = "danger";
        header("Location: content.php");
        exit;
    }
    
    // Prepare the update query
    $query_parts = ["UPDATE gigs SET status = ?"];
    $bind_types = 'si';
    $bind_params = [$new_status, $gig_id];

    // If status is 'active', update 'create_at' to current timestamp
    if ($new_status === 'active') {
        $query_parts[] = ", create_at = CURRENT_TIMESTAMP";
    }
    
    $sql = implode(" ", $query_parts) . " WHERE gig_id = ?";
    
    $stmt = mysqli_prepare($conp, $sql);
    mysqli_stmt_bind_param($stmt, $bind_types, ...$bind_params);
    
    if (mysqli_stmt_execute($stmt)) {
        $_SESSION['message'] = "Gig status updated successfully!";
        $_SESSION['message_type'] = "success";
    } else {
        $_SESSION['message'] = "Error updating gig status: " . mysqli_stmt_error($stmt);
        $_SESSION['message_type'] = "danger";
    }
    
    mysqli_stmt_close($stmt);
    header("Location: content.php");
    exit;
}

// Get all categories
$categories_query = "SELECT * FROM categories";
$categories_result = mysqli_query($conp, $categories_query);

// Store categories in array for later use
$categories = [];
if ($categories_result && mysqli_num_rows($categories_result) > 0) {
    while ($row = mysqli_fetch_assoc($categories_result)) {
        $categories[] = $row;
    }
}

// Get all gigs with pending gigs first
$gigs_query = "SELECT g.*, f.name as freelancer_name, c.name as category_name 
          FROM gigs g
          LEFT JOIN freelancers f ON g.freelancer_id = f.freelancers_id
          LEFT JOIN categories c ON g.category_id = c.category_id
          ORDER BY 
            CASE 
                WHEN g.status = 'pending' THEN 1 
                ELSE 2 
            END,
            g.create_at DESC";
$gigs_result = mysqli_query($conp, $gigs_query);

// Store gigs in array for later use
$gigs = [];
if ($gigs_result && mysqli_num_rows($gigs_result) > 0) {
    while ($row = mysqli_fetch_assoc($gigs_result)) {
        $gigs[] = $row;
    }
}

// Base image directory for gigs
$gig_base_image_dir = '../Freelancer/uploads/gigs/';
?>
<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Content Management | Freelio</title>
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
        
        /* Content Tabs */
        .content-tabs {
            display: flex;
            border-bottom: 2px solid var(--primary-light);
            margin-bottom: 30px;
        }
        
        .tab-btn {
            padding: 12px 25px;
            background: transparent;
            border: none;
            font-family: 'Montserrat', sans-serif;
            font-weight: 600;
            color: var(--text-light);
            cursor: pointer;
            transition: var(--transition);
            position: relative;
        }
        
        .tab-btn.active {
            color: var(--primary);
        }
        
        .tab-btn.active::after {
            content: '';
            position: absolute;
            bottom: -2px;
            left: 0;
            width: 100%;
            height: 3px;
            background-color: var(--primary);
        }
        
        .tab-btn:hover:not(.active) {
            color: var(--accent);
        }
        
        .tab-content {
            display: none;
        }
        
        .tab-content.active {
            display: block;
            animation: fadeIn 0.5s ease;
        }
        
        @keyframes fadeIn {
            from { opacity: 0; }
            to { opacity: 1; }
        }
        
        /* Forms and Tables */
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
        
        .form-group {
            margin-bottom: 20px;
        }
        
        .form-label {
            display: block;
            margin-bottom: 8px;
            font-weight: 600;
            color: var(--text-medium);
        }
        
        .form-control {
            width: 100%;
            padding: 12px 15px;
            border: 1px solid var(--soft-cyan);
            border-radius: 8px;
            font-family: 'Poppins', sans-serif;
            font-size: 1rem;
            transition: var(--transition);
        }
        
        .form-control:focus {
            outline: none;
            border-color: var(--primary);
            box-shadow: 0 0 0 3px rgba(9, 107, 104, 0.15);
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
            cursor: pointer;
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
        
        .table-responsive {
            overflow-x: auto;
            border-radius: 12px;
            box-shadow: 0 3px 10px var(--shadow-light);
        }
        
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
            display: inline-block;
        }
        
        .status-pending {
            background-color: #FFF3CD;
            color: #856404;
        }
        
        .status-active {
            background-color: #D4EDDA;
            color: #155724;
        }
        
        .status-inactive {
            background-color: #F8D7DA;
            color: #721C24;
        }
        
        .category-image {
            max-width: 80px;
            height: auto;
            border-radius: 8px;
            border: 1px solid var(--soft-cyan);
        }
        
        .action-buttons {
            display: flex;
            gap: 10px;
        }
        
        .action-btn {
            padding: 8px 12px;
            border-radius: 6px;
            font-size: 0.85rem;
            font-weight: 600;
            transition: var(--transition);
            text-decoration: none;
            display: inline-flex;
            align-items: center;
            gap: 5px;
        }
        
        .action-btn:hover {
            transform: translateY(-2px);
            box-shadow: 0 4px 8px rgba(0,0,0,0.1);
        }
        
        .edit-btn {
            background-color: #f39c12;
            color: white;
        }
        
        .edit-btn:hover {
            background-color: #e67e22;
            color: white;
        }
        
        .delete-btn {
            background-color: #e74c3c;
            color: white;
        }
        
        .delete-btn:hover {
            background-color: #c0392b;
            color: white;
        }
        
        /* Modal Styles */
        .modal {
            display: none;
            position: fixed;
            top: 0;
            left: 0;
            width: 100%;
            height: 100%;
            background-color: rgba(0,0,0,0.5);
            z-index: 1000;
            align-items: center;
            justify-content: center;
        }
        
        .modal-content {
            background-color: white;
            border-radius: 16px;
            box-shadow: 0 10px 25px rgba(0,0,0,0.2);
            width: 90%;
            max-width: 600px;
            padding: 30px;
            position: relative;
        }
        
        .close-button {
            position: absolute;
            top: 20px;
            right: 20px;
            font-size: 1.5rem;
            color: var(--text-light);
            cursor: pointer;
            transition: var(--transition);
        }
        
        .close-button:hover {
            color: var(--danger);
            transform: rotate(90deg);
        }
        
        /* Delete Confirmation Modal */
        .confirmation-modal {
            display: none;
            position: fixed;
            top: 0;
            left: 0;
            width: 100%;
            height: 100%;
            background-color: rgba(0,0,0,0.5);
            z-index: 1000;
            align-items: center;
            justify-content: center;
        }
        
        .confirmation-content {
            background-color: white;
            border-radius: 16px;
            box-shadow: 0 10px 25px rgba(0,0,0,0.2);
            width: 90%;
            max-width: 500px;
            padding: 30px;
            position: relative;
            text-align: center;
        }
        
        .confirmation-buttons {
            display: flex;
            justify-content: center;
            gap: 15px;
            margin-top: 25px;
        }
        
        .confirmation-btn {
            padding: 10px 25px;
            border-radius: 8px;
            font-weight: 600;
            cursor: pointer;
            transition: var(--transition);
        }
        
        .confirm-btn {
            background-color: var(--danger);
            color: white;
            border: none;
        }
        
        .confirm-btn:hover {
            background-color: #c0392b;
            transform: translateY(-3px);
        }
        
        .cancel-btn {
            background-color: var(--text-light);
            color: white;
            border: none;
        }
        
        .cancel-btn:hover {
            background-color: var(--text-medium);
            transform: translateY(-3px);
        }
        
        /* Responsive Adjustments */
        @media (max-width: 992px) {
            .dashboard-sidebar {
                width: 250px;
            }
            
            .dashboard-content {
                margin-left: 250px;
                padding: 30px;
            }
        }
        
        @media (max-width: 768px) {
            .dashboard-sidebar {
                transform: translateX(-100%);
                width: 280px;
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
            
            .action-buttons {
                flex-direction: column;
                gap: 5px;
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
        
        /* Alert auto fade */
        .alert-auto-dismiss {
            animation: fadeOut 5s forwards;
        }
        
        @keyframes fadeOut {
            0% { opacity: 1; }
            90% { opacity: 1; }
            100% { opacity: 0; display: none; }
        }
        
        /* NEW STYLES FOR SEARCH BARS */
        .section-title-container {
            display: flex;
            justify-content: space-between;
            align-items: center;
            margin-bottom: 25px;
            flex-wrap: wrap;
            gap: 15px;
        }
        
        .section-title {
            margin-bottom: 0;
        }
        
        .search-container {
            display: flex;
            justify-content: flex-end;
            margin-bottom: 20px;
        }
        
        .search-box {
            position: relative;
            max-width: 300px;
            width: 100%;
        }
        
        .search-box input {
            padding-left: 40px;
            border-radius: 30px;
            background-color: var(--primary-light);
            border: 1px solid var(--soft-cyan);
            transition: var(--transition);
        }
        
        .search-box input:focus {
            border-color: var(--primary);
            box-shadow: 0 0 0 3px rgba(9, 107, 104, 0.15);
        }
        
        .search-box i {
            position: absolute;
            left: 15px;
            top: 50%;
            transform: translateY(-50%);
            color: var(--primary);
            z-index: 2;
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
                    <li><a href="dashboard.php"><i class="fas fa-chart-line"></i> Dashboard</a></li>
                    <li><a href="freelancersmanage.php"><i class="fas fa-user-tie"></i> Freelancers</a></li>
                    <li><a href="usermanage.php"><i class="fas fa-users"></i> Users</a></li>
                    <li><a href="#"><i class="fas fa-money-bill-wave"></i> Transactions</a></li>
                    <li><a href="content.php" class="active"><i class="fas fa-cog"></i> Content Management</a></li>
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
            
            <h1>Content Management</h1>
            
            <?php if (isset($_SESSION['message'])): ?>
                <div class="alert alert-<?= $_SESSION['message_type'] ?> alert-dismissible fade show alert-auto-dismiss">
                    <?= $_SESSION['message'] ?>
                    <button type="button" class="btn-close" data-bs-dismiss="alert" aria-label="Close"></button>
                </div>
                <?php unset($_SESSION['message'], $_SESSION['message_type']); ?>
            <?php endif; ?>
            
            <div class="content-tabs">
                <button class="tab-btn active" data-tab="categories">Categories</button>
                <button class="tab-btn" data-tab="gigs">Gigs</button>
            </div>
            
            <div id="categories-tab" class="tab-content active">
                <div class="dashboard-section">
                    <h2 class="section-title">Manage Categories</h2>
                    
                    <form action="" method="POST" enctype="multipart/form-data">
                        <div class="form-group">
                            <label for="name" class="form-label">Category Name</label>
                            <input type="text" id="name" name="name" class="form-control" required>
                        </div>
                        
                        <div class="form-group">
                            <label for="description" class="form-label">Description</label>
                            <textarea id="description" name="description" class="form-control" rows="3"></textarea>
                        </div>
                        
                        <div class="form-group">
                            <label for="image" class="form-label">Category Image</label>
                            <input type="file" id="image" name="image" class="form-control">
                        </div>
                        
                        <button type="submit" name="add_category" class="btn-custom">Add Category</button>
                    </form>
                </div>
                
                <div class="dashboard-section">
                    <div class="section-title-container">
                        <h2 class="section-title">Existing Categories</h2>
                        <div class="search-box">
                            <i class="fas fa-search"></i>
                            <input type="text" id="categoriesSearch" class="form-control" placeholder="Search categories...">
                        </div>
                    </div>
                    
                    <div class="table-responsive">
                        <table class="admin-table">
                            <thead>
                                <tr>
                                    <th>No.</th>
                                    <th>Name</th>
                                    <th>Description</th>
                                    <th>Image</th>
                                    <th>Actions</th>
                                </tr>
                            </thead>
                            <tbody>
                                <?php if (!empty($categories)): ?>
                                    <?php foreach ($categories as $index => $category): ?>
                                        <tr>
                                            <td><?= sprintf('%02d', $index + 1) ?></td>
                                            <td><?= htmlspecialchars($category['name']) ?></td>
                                            <td><?= htmlspecialchars($category['description']) ?></td>
                                            <td>
                                                <?php if (!empty($category['image']) && file_exists($upload_directory . $category['image'])): ?>
                                                    <img src="<?= $upload_directory . htmlspecialchars($category['image']) ?>" 
                                                         alt="<?= htmlspecialchars($category['name']) ?>" 
                                                         class="category-image">
                                                <?php else: ?>
                                                    No Image
                                                <?php endif; ?>
                                            </td>
                                            <td class="action-buttons">
                                                <a href="#" class="action-btn edit-btn" 
                                                   onclick="openEditModal(
                                                       <?= $category['category_id'] ?>, 
                                                       '<?= htmlspecialchars(addslashes($category['name'])) ?>', 
                                                       '<?= htmlspecialchars(addslashes($category['description'])) ?>', 
                                                       '<?= htmlspecialchars($category['image']) ?>'
                                                   )">
                                                    <i class="fas fa-edit"></i> Edit
                                                </a>
                                                <a href="#" 
                                                   class="action-btn delete-btn"
                                                   onclick="openDeleteModal(<?= $category['category_id'] ?>, '<?= htmlspecialchars(addslashes($category['name'])) ?>')">
                                                    <i class="fas fa-trash"></i> Delete
                                                </a>
                                            </td>
                                        </tr>
                                    <?php endforeach; ?>
                                <?php else: ?>
                                    <tr>
                                        <td colspan="5" class="text-center">No categories found.</td>
                                    </tr>
                                <?php endif; ?>
                            </tbody>
                        </table>
                    </div>
                </div>
            </div>
            
            <div id="gigs-tab" class="tab-content">
                <div class="dashboard-section">
                    <div class="section-title-container">
                        <h2 class="section-title">Manage Gigs</h2>
                        <div class="search-box">
                            <i class="fas fa-search"></i>
                            <input type="text" id="gigsSearch" class="form-control" placeholder="Search gigs...">
                        </div>
                    </div>
                    
                    <div class="table-responsive">
                        <table class="admin-table">
                            <thead>
                                <tr>
                                    <th>No.</th>
                                    <th>Title</th>
                                    <th>Image</th>
                                    <th>Freelancer</th>
                                    <th>Category</th>
                                    <th>Budget</th>
                                    <th>Status</th>
                                    <th>Actions</th>
                                </tr>
                            </thead>
                            <tbody>
                                <?php if (!empty($gigs)): ?>
                                    <?php foreach ($gigs as $index => $gig): 
                                        $current_status = strtolower(trim($gig['status']));
                                        $image_full_path = 'https://via.placeholder.com/40';
                                        if (!empty($gig['image_path'])) {
                                            $filename = basename($gig['image_path']); 
                                            $potential_path = $gig_base_image_dir . $filename;
                                            if (file_exists($potential_path) && is_readable($potential_path)) {
                                                $image_full_path = $potential_path;
                                            }
                                        }
                                    ?>
                                        <tr>
                                            <td><?= sprintf('%02d', $index + 1) ?></td>
                                            <td><?= htmlspecialchars($gig['title']) ?></td>
                                            <td>
                                                <?php if (!empty($gig['image_path'])): ?>
                                                    <img src="<?= $image_full_path ?>" 
                                                         alt="<?= htmlspecialchars($gig['title']) ?>" 
                                                         style="max-width: 60px; max-height: 40px; object-fit: cover; border-radius: 4px;">
                                                <?php else: ?>
                                                    No Image
                                                <?php endif; ?>
                                            </td>
                                            <td><?= htmlspecialchars($gig['freelancer_name'] ?? 'N/A') ?></td>
                                            <td><?= htmlspecialchars($gig['category_name'] ?? 'N/A') ?></td>
                                            <td><?= htmlspecialchars($gig['budget'] ?? 'N/A') ?></td>
                                            <td>
                                                <span class="status-badge status-<?= $current_status ?>">
                                                    <?= ucfirst($current_status) ?>
                                                </span>
                                            </td>
                                            <td>
                                                <form method="POST" class="d-inline">
                                                    <input type="hidden" name="gig_id" value="<?= $gig['gig_id'] ?>">
                                                    <select name="new_status" class="form-select" onchange="this.form.submit()">
                                                        <option value="pending" <?= $current_status === 'pending' ? 'selected' : '' ?>>Pending</option>
                                                        <option value="active" <?= $current_status === 'active' ? 'selected' : '' ?>>Active</option>
                                                        <option value="inactive" <?= $current_status === 'inactive' ? 'selected' : '' ?>>Inactive</option>
                                                    </select>
                                                    <input type="hidden" name="change_status" value="1">
                                                </form>
                                            </td>
                                        </tr>
                                    <?php endforeach; ?>
                                <?php else: ?>
                                    <tr>
                                        <td colspan="8" class="text-center">No gigs found.</td>
                                    </tr>
                                <?php endif; ?>
                            </tbody>
                        </table>
                    </div>
                </div>
            </div>
        </main>
    </div>
    
    <div id="editCategoryModal" class="modal">
        <div class="modal-content">
            <span class="close-button" onclick="closeEditModal()">&times;</span>
            <h2 class="section-title">Edit Category</h2>
            <form action="" method="POST" enctype="multipart/form-data">
                <input type="hidden" id="edit_category_id" name="category_id">
                <input type="hidden" id="edit_current_image" name="current_image">
                
                <div class="form-group">
                    <label for="edit_name" class="form-label">Category Name</label>
                    <input type="text" id="edit_name" name="name" class="form-control" required>
                </div>
                
                <div class="form-group">
                    <label for="edit_description" class="form-label">Description</label>
                    <textarea id="edit_description" name="description" class="form-control" rows="3"></textarea>
                </div>
                
                <div class="form-group">
                    <label for="edit_image" class="form-label">Change Image</label>
                    <input type="file" id="edit_image" name="image" class="form-control" onchange="previewEditImage(event)">
                    <div class="mt-2">
                        <p>Current Image: <span id="current_image_display"></span></p>
                        <img id="edit_image_preview" class="category-image" style="max-width: 150px;">
                    </div>
                </div>
                
                <button type="submit" name="update_category" class="btn-custom">Update Category</button>
            </form>
        </div>
    </div>
    
    <div id="deleteConfirmationModal" class="confirmation-modal">
        <div class="confirmation-content">
            <span class="close-button" onclick="closeDeleteModal()">&times;</span>
            <h2 class="section-title">Confirm Deletion</h2>
            <p>Are you sure you want to delete the category: <strong id="categoryToDeleteName"></strong>?</p>
            <p class="text-danger">This action cannot be undone!</p>
            
            <form id="deleteForm" method="POST" action="">
                <input type="hidden" id="delete_category_id" name="category_id">
                <div class="confirmation-buttons">
                    <button type="button" class="confirmation-btn cancel-btn" onclick="closeDeleteModal()">Cancel</button>
                    <button type="submit" name="confirm_delete_category" class="confirmation-btn confirm-btn">Delete</button>
                </div>
            </form>
        </div>
    </div>
    
    <script src="https://cdn.jsdelivr.net/npm/bootstrap@5.3.0/dist/js/bootstrap.bundle.min.js"></script>
    <script>
        // Mobile Menu Toggle
        document.addEventListener('DOMContentLoaded', function() {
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
            
            // Tab functionality
            const tabBtns = document.querySelectorAll('.tab-btn');
            const tabContents = document.querySelectorAll('.tab-content');
            
            tabBtns.forEach(btn => {
                btn.addEventListener('click', () => {
                    // Remove active class from all buttons and contents
                    tabBtns.forEach(b => b.classList.remove('active'));
                    tabContents.forEach(c => c.classList.remove('active'));
                    
                    // Add active class to clicked button
                    btn.classList.add('active');
                    
                    // Show corresponding content
                    const tabId = btn.getAttribute('data-tab');
                    document.getElementById(`${tabId}-tab`).classList.add('active');
                });
            });
            
            // Update greeting based on time of day
            function updateGreeting() {
                const hour = new Date().getHours();
                const greeting = document.getElementById('greeting');
                
                if (hour >= 0 && hour < 12) {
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
            
            // Auto-dismiss alerts after 5 seconds
            const alerts = document.querySelectorAll('.alert-auto-dismiss');
            alerts.forEach(alert => {
                setTimeout(() => {
                    alert.style.opacity = '0';
                    setTimeout(() => {
                        alert.style.display = 'none';
                    }, 300);
                }, 5000);
            });
            
            // Add search functionality for categories
            document.getElementById('categoriesSearch').addEventListener('keyup', function() {
                const searchTerm = this.value.toLowerCase();
                const table = document.querySelector('#categories-tab .admin-table');
                const rows = table.querySelectorAll('tbody tr');
                
                rows.forEach(row => {
                    const name = row.cells[1].textContent.toLowerCase();
                    const description = row.cells[2].textContent.toLowerCase();
                    
                    if (name.includes(searchTerm) || description.includes(searchTerm)) {
                        row.style.display = '';
                    } else {
                        row.style.display = 'none';
                    }
                });
            });
            
            // Add search functionality for gigs
            document.getElementById('gigsSearch').addEventListener('keyup', function() {
                const searchTerm = this.value.toLowerCase();
                const table = document.querySelector('#gigs-tab .admin-table');
                const rows = table.querySelectorAll('tbody tr');
                
                rows.forEach(row => {
                    const title = row.cells[1].textContent.toLowerCase();
                    const freelancer = row.cells[3].textContent.toLowerCase();
                    const category = row.cells[4].textContent.toLowerCase();
                    const budget = row.cells[5].textContent.toLowerCase();
                    
                    if (title.includes(searchTerm) || freelancer.includes(searchTerm) || 
                        category.includes(searchTerm) || budget.includes(searchTerm)) {
                        row.style.display = '';
                    } else {
                        row.style.display = 'none';
                    }
                });
            });
        });
        
        // Edit Category Modal Functions
        function openEditModal(categoryId, name, description, image) {
            document.getElementById('edit_category_id').value = categoryId;
            document.getElementById('edit_name').value = name;
            document.getElementById('edit_description').value = description;
            document.getElementById('edit_current_image').value = image;
            
            const currentImageDisplay = document.getElementById('current_image_display');
            const editImagePreview = document.getElementById('edit_image_preview');
            
            if (image) {
                currentImageDisplay.textContent = image;
                editImagePreview.src = 'uploads/' + image;
                editImagePreview.style.display = 'block';
            } else {
                currentImageDisplay.textContent = 'No Image';
                editImagePreview.style.display = 'none';
            }
            
            document.getElementById('editCategoryModal').style.display = 'flex';
            
            // Add event listener for ESC key
            document.addEventListener('keydown', handleEscKey);
        }
        
        function closeEditModal() {
            document.getElementById('editCategoryModal').style.display = 'none';
            document.removeEventListener('keydown', handleEscKey);
        }
        
        function handleEscKey(event) {
            if (event.key === 'Escape') {
                closeEditModal();
            }
        }
        
        function previewEditImage(event) {
            const reader = new FileReader();
            const preview = document.getElementById('edit_image_preview');
            
            reader.onload = function() {
                preview.src = reader.result;
                preview.style.display = 'block';
            }
            
            if (event.target.files[0]) {
                reader.readAsDataURL(event.target.files[0]);
            }
        }
        
        // Close modal when clicking outside of it
        window.onclick = function(event) {
            const modal = document.getElementById('editCategoryModal');
            if (event.target === modal) {
                closeEditModal();
            }
            
            const deleteModal = document.getElementById('deleteConfirmationModal');
            if (event.target === deleteModal) {
                closeDeleteModal();
            }
        }
        
        // Delete Confirmation Modal Functions
        function openDeleteModal(categoryId, categoryName) {
            document.getElementById('delete_category_id').value = categoryId;
            document.getElementById('categoryToDeleteName').textContent = categoryName;
            document.getElementById('deleteConfirmationModal').style.display = 'flex';
        }
        
        function closeDeleteModal() {
            document.getElementById('deleteConfirmationModal').style.display = 'none';
        }
    </script>
</body>
</html>