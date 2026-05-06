<?php
require_once('../connection.php'); // Ensure this path is correct for your database connection

// Enable error reporting for debugging - REMOVE OR SET TO 0 IN PRODUCTION
error_reporting(E_ALL);
ini_set('display_errors', 1);

session_start();

if (!isset($_SESSION['admin'])) {
    header('Location: login.php');
    exit();
}

// Check database connection
if (!$conp) {
    // It's generally better to log the error and display a user-friendly message,
    // rather than exposing database errors directly to the user.
    error_log("Database connection failed: " . mysqli_connect_error());
    $_SESSION['message'] = "Database connection failed. Please try again later.";
    $_SESSION['message_type'] = "danger";
    header("Location: dashboard.php"); // Redirect to a suitable page
    exit;
}

// Handle status change
if ($_SERVER['REQUEST_METHOD'] === 'POST' && isset($_POST['change_status'])) {
    if (!isset($_POST['gig_id']) || !isset($_POST['new_status'])) {
        $_SESSION['message'] = "Missing required fields for status update!";
        $_SESSION['message_type'] = "danger";
        header("Location: gigactive.php");
        exit;
    }
    
    $gig_id = (int)$_POST['gig_id'];
    $new_status = trim($_POST['new_status']);
    
    // Validate status value against allowed values
    $allowed_statuses = ['pending', 'active', 'inactive'];
    if (!in_array($new_status, $allowed_statuses)) {
        $_SESSION['message'] = "Invalid status value provided!";
        $_SESSION['message_type'] = "danger";
        header("Location: gigactive.php");
        exit;
    }
    
    // Update status in database using prepared statement
    $stmt = mysqli_prepare($conp, "UPDATE gigs SET status = ? WHERE gig_id = ?");
    if (!$stmt) {
        error_log("Error preparing statement: " . mysqli_error($conp));
        $_SESSION['message'] = "Failed to prepare update statement. Please try again.";
        $_SESSION['message_type'] = "danger";
        header("Location: gigactive.php");
        exit;
    }
    
    mysqli_stmt_bind_param($stmt, 'si', $new_status, $gig_id); // 's' for string, 'i' for integer
    
    if (mysqli_stmt_execute($stmt)) {
        $_SESSION['message'] = "Gig status updated successfully!";
        $_SESSION['message_type'] = "success";
    } else {
        error_log("Error executing status update: " . mysqli_stmt_error($stmt));
        $_SESSION['message'] = "Error updating gig status. Please try again.";
        $_SESSION['message_type'] = "danger";
    }
    
    mysqli_stmt_close($stmt);
    header("Location: gigactive.php"); // Redirect to prevent form resubmission
    exit;
}

// Get all gigs with freelancer name and category name
$query = "SELECT g.*, f.name as freelancer_name, c.name as category_name 
          FROM gigs g
          LEFT JOIN freelancers f ON g.freelancer_id = f.freelancers_id
          LEFT JOIN categories c ON g.category_id = c.category_id
          ORDER BY g.create_at DESC";
$result = mysqli_query($conp, $query);

if (!$result) {
    // Log the database query error
    error_log("Database query failed: " . mysqli_error($conp));
    // Display a generic error message to the user
    $_SESSION['message'] = "Failed to retrieve gig data. Please try again later.";
    $_SESSION['message_type'] = "danger";
    // Redirect to prevent further issues on the page
    header("Location: dashboard.php"); // Or another appropriate page
    exit;
}
?>

<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <title>Manage Gigs</title>
    <link rel="icon" type="image/png" href="../src/logoo.png">
    <link href="https://cdn.jsdelivr.net/npm/bootstrap@5.3.0/dist/css/bootstrap.min.css" rel="stylesheet">
    <link rel="stylesheet" href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/6.4.0/css/all.min.css">
    
    <style>
        /* ================ Base Variables ================ */
        :root {
            --color-primary: #096B68;
            --color-primary-light: #129990;
            --color-accent: #90D1CA;
            --color-background: #FFFFFF;
            --color-text: #333333;
            --color-text-light: #6C757D;
            --color-border: #E9ECEF;
            --color-success: #28A745;
            --color-warning: #FFC107;
            --color-danger: #DC3545;
            --color-info: #17A2B8;
            --shadow-sm: 0 1px 3px rgba(0,0,0,0.12);
            --shadow-md: 0 4px 6px rgba(0,0,0,0.1);
            --shadow-lg: 0 10px 15px rgba(0,0,0,0.1);
            --radius-sm: 4px;
            --radius-md: 8px;
            --radius-lg: 12px;
            --transition: all 0.2s ease;
        }

        /* ================ Base Styles ================ */
        * {
            margin: 0;
            padding: 0;
            box-sizing: border-box;
        }

        body {
            font-family: 'Inter', -apple-system, BlinkMacSystemFont, sans-serif;
            background-color: var(--color-background);
            color: var(--color-text);
            line-height: 1.6;
            -webkit-font-smoothing: antialiased;
        }

        .container {
            max-width: 1200px;
            margin: 0 auto;
            padding: 2rem 1rem;
        }

        /* ================ Typography ================ */
        h1, h2, h3, h4, h5, h6 {
            font-weight: 600;
            line-height: 1.2;
            color: var(--color-primary);
        }

        .section-title {
            position: relative;
            margin-bottom: 2.5rem;
            text-align: center;
            font-size: 2rem;
            padding-bottom: 1rem;
        }

        .section-title::after {
            content: '';
            position: absolute;
            bottom: 0;
            left: 50%;
            transform: translateX(-50%);
            width: 80px;
            height: 4px;
            background: var(--color-primary-light);
            border-radius: 2px;
        }

        /* ================ Search Component ================ */
        .search-container {
            max-width: 800px;
            margin: 0 auto 3rem;
        }

        .search-input-container {
            position: relative;
        }

        .search-input {
            width: 100%;
            padding: 0.75rem 1rem 0.75rem 2.5rem;
            border: 2px solid var(--color-border);
            border-radius: 50px;
            font-size: 1rem;
            transition: var(--transition);
            box-shadow: var(--shadow-sm);
        }

        .search-input:focus {
            outline: none;
            border-color: var(--color-primary-light);
            box-shadow: 0 0 0 3px rgba(18, 153, 144, 0.2);
        }

        .search-icon {
            position: absolute;
            left: 1rem;
            top: 50%;
            transform: translateY(-50%);
            color: var(--color-text-light);
        }

        .clear-search {
            position: absolute;
            right: 1rem;
            top: 50%;
            transform: translateY(-50%);
            color: var(--color-text-light);
            cursor: pointer;
            opacity: 0;
            transition: var(--transition);
        }

        /* ================ Alert Component ================ */
        .alert {
            border-radius: var(--radius-md);
            box-shadow: var(--shadow-sm);
            margin-bottom: 1.5rem;
            border: none;
        }

        /* ================ Table Component ================ */
        .table-responsive {
            overflow-x: auto;
            border-radius: var(--radius-lg);
            box-shadow: var(--shadow-md);
            background: white;
            margin-top: 1.5rem;
        }

        .table {
            width: 100%;
            border-collapse: collapse;
            margin-bottom: 0;
        }

        .table thead th {
            background-color: var(--color-primary);
            color: white;
            padding: 1rem;
            text-align: left;
            font-weight: 500;
            text-transform: capitalize;
        }

        .table tbody tr {
            border-bottom: 1px solid var(--color-border);
            transition: var(--transition);
        }

        .table tbody tr:last-child {
            border-bottom: none;
        }

        .table tbody tr:hover {
            background-color: rgba(144, 209, 202, 0.05);
        }

        .table td {
            padding: 1rem;
            vertical-align: middle;
        }

        /* ================ Status Badges ================ */
        .badge { /* Renamed from .status-badge for better semantics with Bootstrap 5*/
            display: inline-block;
            padding: 0.35em 0.65em;
            font-size: 0.75em;
            font-weight: 600;
            line-height: 1;
            text-align: center;
            white-space: nowrap;
            border-radius: 50px;
        }

        .status-pending {
            background-color: rgba(255, 193, 7, 0.1);
            color: var(--color-warning);
        }

        .status-active {
            background-color: rgba(40, 167, 69, 0.1);
            color: var(--color-success);
        }

        .status-inactive {
            background-color: rgba(220, 53, 69, 0.1);
            color: var(--color-danger);
        }

        /* ================ Form Components ================ */
        .form-select {
            display: inline-block;
            padding: 0.375rem 2.25rem 0.375rem 0.75rem;
            border: 1px solid var(--color-border);
            border-radius: var(--radius-sm);
            transition: var(--transition);
            cursor: pointer;
        }

        .form-select:focus {
            border-color: var(--color-primary-light);
            box-shadow: 0 0 0 3px rgba(18, 153, 144, 0.2);
        }

        /* ================ Buttons ================ */
        .btn {
            display: inline-flex;
            align-items: center;
            justify-content: center;
            padding: 0.5rem 1rem;
            border-radius: var(--radius-sm);
            font-weight: 500;
            transition: var(--transition);
            border: none;
            cursor: pointer;
        }

        .btn-primary {
            background-color: var(--color-primary);
            color: white;
        }

        .btn-primary:hover {
            background-color: var(--color-primary-light);
            transform: translateY(-1px);
            box-shadow: var(--shadow-sm);
        }

        /* ================ Image Components ================ */
        .profile-img-container {
            display: flex;
            align-items: center;
            justify-content: center;
        }

        .profile-img {
            width: 40px;
            height: 40px;
            border-radius: 50%;
            object-fit: cover;
            background-color: #f0f0f0;
        }

        /* ================ Responsive Table ================ */
        @media (max-width: 768px) {
            .section-title {
                font-size: 1.5rem;
                margin-bottom: 1.5rem;
            }
            
            .table thead {
                display: none;
            }
            
            .table, .table tbody, .table tr, .table td {
                display: block;
                width: 100%;
            }
            
            .table tr {
                margin-bottom: 1rem;
                padding: 1rem;
                border-radius: var(--radius-md);
                box-shadow: var(--shadow-sm);
            }
            
            .table td {
                text-align: right;
                padding-left: 50%;
                position: relative;
                border-bottom: 1px solid var(--color-border);
            }
            
            .table td::before {
                content: attr(data-label);
                position: absolute;
                left: 1rem;
                width: calc(50% - 1rem);
                font-weight: 600;
                text-align: left;
                color: var(--color-primary);
            }
            
            .form-select {
                width: 100%;
            }
        }

        /* ================ Animations ================ */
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

        .table tbody tr {
            animation: fadeInUp 0.3s ease forwards;
            opacity: 0;
        }

        .table tbody tr:nth-child(1) { animation-delay: 0.05s; }
        .table tbody tr:nth-child(2) { animation-delay: 0.1s; }
        .table tbody tr:nth-child(3) { animation-delay: 0.15s; }
        .table tbody tr:nth-child(4) { animation-delay: 0.2s; }
        /* Add more if needed */
    </style>
</head>
<body>


    <div class="container">
        <h1 class="section-title">Manage Gigs</h1>
        
        <div class="search-container">
            <div class="search-input-container">
                <input type="text" class="search-input" placeholder="Search gigs...">
                <i class="fas fa-search search-icon"></i>
                <span class="clear-search"><i class="fas fa-times"></i></span>
            </div>
        </div>
        
        <?php if (isset($_SESSION['message'])): ?>
            <div class="alert alert-<?= htmlspecialchars($_SESSION['message_type']) ?> alert-dismissible fade show">
                <?= htmlspecialchars($_SESSION['message']) ?>
                <button type="button" class="btn-close" data-bs-dismiss="alert" aria-label="Close"></button>
            </div>
            <?php unset($_SESSION['message'], $_SESSION['message_type']); ?>
        <?php endif; ?>
        
        <div class="table-responsive">
            <table class="table table-hover">
                <thead>
                    <tr>
                        <th>ID</th>
                        <th>Gig Picture</th>
                        <th>Freelancer</th> <th>Title</th>
                        <th>Budget</th>
                        <th>Description</th>
                        <th>Category</th>
                        <th>Status</th>
                        <th>Actions</th>
                    </tr>
                </thead>
                <tbody>
                    <?php while ($gig = mysqli_fetch_assoc($result)): 
                        $current_status = strtolower(trim($gig['status']));
                        
                        // Define the base path for gig images. Adjust this based on your actual server structure.
                        // Assuming this PHP file is in 'admin/' and images are in 'Freelancer/uploads/gigs/'
                        $base_image_dir = '../Freelancer/uploads/gigs/'; 
                        $default_img = 'https://via.placeholder.com/40'; // Fallback image if actual image is not found
                        
                        $image_full_path = $default_img; // Default to placeholder
                        if (!empty($gig['image_path'])) {
                            // Extract just the filename from image_path as it might contain relative paths from the upload
                            $filename = basename($gig['image_path']); 
                            $potential_path = $base_image_dir . $filename;

                            // Check if the file exists and is readable on the server
                            if (file_exists($potential_path) && is_readable($potential_path)) {
                                $image_full_path = $potential_path;
                            }
                        }
                    ?>
                        <tr>
                            <td data-label="ID"><?= htmlspecialchars($gig['gig_id']) ?></td>
                            <td data-label="Gig Picture">
                                <div class="profile-img-container">
                                    <img src="<?= htmlspecialchars($image_full_path) ?>" 
                                         alt="Gig Image" 
                                         class="profile-img"
                                         onerror="this.src='<?= htmlspecialchars($default_img) ?>';">
                                </div>
                            </td>
                            <td data-label="Freelancer"><?= htmlspecialchars($gig['freelancer_name'] ?? 'N/A') ?></td>
                            <td data-label="Title"><?= htmlspecialchars($gig['title']) ?></td>
                            <td data-label="Budget"><?= htmlspecialchars($gig['budget'] ?? 'N/A') ?></td>
                            <td data-label="Description"><?= htmlspecialchars(substr($gig['description'], 0, 70) . (strlen($gig['description']) > 70 ? '...' : '')) ?></td>
                            <td data-label="Category"><?= htmlspecialchars($gig['category_name'] ?? 'N/A') ?></td>
                            <td data-label="Status">
                                <span class="badge status-<?= htmlspecialchars($current_status) ?>">
                                    <?= ucfirst(htmlspecialchars($current_status)) ?>
                                </span>
                            </td>
                            <td data-label="Actions">
                                <form method="POST" class="action-form">
                                    <input type="hidden" name="gig_id" value="<?= htmlspecialchars($gig['gig_id']) ?>">
                                    <select name="new_status" class="form-select" onchange="this.form.submit()">
                                        <option value="pending" <?= $current_status === 'pending' ? 'selected' : '' ?>>Pending</option>
                                        <option value="active" <?= $current_status === 'active' ? 'selected' : '' ?>>Active</option>
                                        <option value="inactive" <?= $current_status === 'inactive' ? 'selected' : '' ?>>Inactive</option>
                                    </select>
                                    <input type="hidden" name="change_status" value="1">
                                </form>
                            </td>
                        </tr>
                    <?php endwhile; ?>
                </tbody>
            </table>
        </div>
    </div>

    <script src="https://cdn.jsdelivr.net/npm/bootstrap@5.3.0/dist/js/bootstrap.bundle.min.js"></script>
    <script>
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
            searchInput.dispatchEvent(new Event('input')); // Trigger input event to hide clear button and show all rows
            this.style.opacity = '0';
        });
        
        // Show/hide clear button based on input
        document.querySelector('.search-input').addEventListener('input', function() {
            const clearBtn = document.querySelector('.clear-search');
            clearBtn.style.opacity = this.value ? '1' : '0';
        });
        
        // Animate table rows on load
        document.addEventListener('DOMContentLoaded', function() {
            const rows = document.querySelectorAll('tbody tr');
            rows.forEach((row, index) => {
                setTimeout(() => {
                    row.style.opacity = '1';
                    row.style.transform = 'translateY(0)';
                }, index * 50); // Stagger the animation
            });
        });
    </script>
</body>
</html>
<?php
// Close database connection
// Ensure that $result is valid before trying to free it
if (isset($result) && is_object($result)) {
    mysqli_free_result($result);
}
if (isset($conp) && is_object($conp)) {
    mysqli_close($conp);
}
?>