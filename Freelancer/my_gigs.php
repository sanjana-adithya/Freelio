<?php
include('../connection.php'); // Your database connection
session_start();

// Check if user is logged in
if (!isset($_SESSION['user']) || !$_SESSION['user']['loggedin']) {
    header("Location: login.php");
    exit();
}

$logged_in_freelancer_id = $_SESSION['user']['user_id'];

// Function to safely get gig image path
function getGigImagePath($image_path) {
    $default_img = 'uploads/gigs/default-gig.jpg';
    
    if (empty($image_path)) {
        return $default_img;
    }
    
    $gig_img_path = 'uploads/gigs/' . basename($image_path);
    
    if (file_exists($gig_img_path)) {
        return $gig_img_path;
    }
    
    return $default_img;
}

// Initialize notification variables
$notification = '';
$notification_type = '';
$notification_icon = '';

// Handle Delete Request
if ($_SERVER["REQUEST_METHOD"] === "POST" && isset($_POST['delete_gig'])) {
    $gig_id_to_delete = intval($_POST['gig_id']);

    // Fetch image path before deleting
    $stmt_select_img = mysqli_prepare($conp, "SELECT image_path FROM gigs WHERE gig_id = ? AND freelancer_id = ?");
    mysqli_stmt_bind_param($stmt_select_img, 'ii', $gig_id_to_delete, $logged_in_freelancer_id);
    mysqli_stmt_execute($stmt_select_img);
    $result_select_img = mysqli_stmt_get_result($stmt_select_img);
    $gig_data = mysqli_fetch_assoc($result_select_img);
    $image_to_delete = $gig_data['image_path'] ?? null;
    mysqli_stmt_close($stmt_select_img);

    // Prepare and execute DELETE statement
    $stmt = mysqli_prepare($conp, "DELETE FROM gigs WHERE gig_id = ? AND freelancer_id = ?");
    if ($stmt) {
        mysqli_stmt_bind_param($stmt, 'ii', $gig_id_to_delete, $logged_in_freelancer_id);
        if (mysqli_stmt_execute($stmt)) {
            if (mysqli_stmt_affected_rows($stmt) > 0) {
                $notification = 'Gig deleted successfully!';
                $notification_type = 'success';
                $notification_icon = 'fas fa-check-circle';
                
                // Delete the image file
                if ($image_to_delete && file_exists('../Freelancer/' . $image_to_delete)) {
                    unlink('../Freelancer/' . $image_to_delete);
                }
            } else {
                $notification = 'Gig not found or you do not have permission to delete it.';
                $notification_type = 'danger';
                $notification_icon = 'fas fa-exclamation-triangle';
            }
        } else {
            $notification = 'Failed to delete gig: ' . mysqli_error($conp);
            $notification_type = 'danger';
            $notification_icon = 'fas fa-exclamation-triangle';
        }
        mysqli_stmt_close($stmt);
    } else {
        $notification = 'Database error: Could not prepare statement for deletion.';
        $notification_type = 'danger';
        $notification_icon = 'fas fa-exclamation-triangle';
        error_log("Delete statement prepare error: " . mysqli_error($conp));
    }
}

// Fetch gigs for the logged-in freelancer
$gigs = [];
$query = "SELECT g.*, c.name as category_name 
          FROM gigs g 
          JOIN categories c ON g.category_id = c.category_id 
          WHERE g.freelancer_id = ? 
          ORDER BY g.create_at DESC";

$stmt = mysqli_prepare($conp, $query);

if ($stmt) {
    mysqli_stmt_bind_param($stmt, 'i', $logged_in_freelancer_id);
    mysqli_stmt_execute($stmt);
    $result = mysqli_stmt_get_result($stmt);

    while ($row = mysqli_fetch_assoc($result)) {
        $gigs[] = $row;
    }
    mysqli_stmt_close($stmt);
} else {
    error_log("Error fetching user's gigs: " . mysqli_error($conp));
    $notification = 'Could not load your gigs. Please try again later.';
    $notification_type = 'danger';
    $notification_icon = 'fas fa-exclamation-triangle';
}
?>
<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>My Gigs | Freelio</title>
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
            background-color: white;
            color: #333;
            margin: 0;
            padding: 0;
            line-height: 1.6;
        }

        .my-gigs-section {
            padding: 80px 20px;
            background-color: white;
            max-width: 1200px;
            margin: 0 auto;
        }

        .section-title {
            position: relative;
            display: inline-block;
            margin-bottom: 50px;
            text-align: center;
            width: 100%;
            font-size: 2.5rem;
            font-weight: 700;
            color: var(--primary);
        }
        
        .section-title::after {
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

        .section-subtitle {
            text-align: center;
            max-width: 700px;
            margin: 0 auto 50px;
            color: #666;
            font-size: 1.1rem;
        }

        .top-actions {
            display: flex;
            justify-content: space-between;
            align-items: center;
            margin-bottom: 40px;
            flex-wrap: wrap;
            gap: 20px;
        }

        .btn-create-gig {
            background-color: var(--primary);
            color: white;
            padding: 12px 25px;
            border-radius: 50px;
            text-decoration: none;
            font-weight: 600;
            transition: all 0.3s ease;
            display: flex;
            align-items: center;
            gap: 8px;
        }

        .btn-create-gig:hover {
            background-color: var(--accent);
            transform: translateY(-2px);
            box-shadow: 0 5px 15px rgba(18, 153, 144, 0.4);
        }

        .gigs-grid {
            display: grid;
            grid-template-columns: repeat(auto-fill, minmax(300px, 1fr));
            gap: 30px;
        }

        .gig-card {
            background: white;
            border-radius: 12px;
            overflow: hidden;
            transition: all 0.4s cubic-bezier(0.25, 0.8, 0.25, 1);
            box-shadow: 0 4px 6px rgba(0, 0, 0, 0.05);
            height: 100%;
            display: flex;
            flex-direction: column;
        }
        
        .gig-card:hover {
            transform: translateY(-10px);
            box-shadow: 0 20px 25px -5px rgba(0, 0, 0, 0.1), 
                        0 10px 10px -5px rgba(0, 0, 0, 0.04);
        }
        
        .gig-img-container {
            position: relative;
            overflow: hidden;
            height: 200px;
            background-color: var(--light-gray);
        }
        
        .gig-img {
            width: 100%;
            height: 100%;
            object-fit: cover;
            transition: transform 0.5s ease;
        }
        
        .gig-card:hover .gig-img {
            transform: scale(1.05);
        }
        
        .availability-badge {
            position: absolute;
            top: 15px;
            right: 15px;
            padding: 6px 12px;
            border-radius: 50px;
            font-size: 0.8rem;
            font-weight: 600;
            text-transform: capitalize;
            z-index: 2;
            color: white;
            background-color: var(--primary);
            box-shadow: 0 2px 5px rgba(0, 0, 0, 0.1);
            transition: all 0.3s ease;
        }

        .availability-badge.active {
            background-color: #28a745;
        }

        .availability-badge.inactive {
            background-color: #6c757d;
        }

        .availability-badge.pending {
            background-color: #ffc107;
            color: #212529;
        }

        .availability-badge.rejected {
            background-color: #dc3545;
        }

        .gig-card:hover .availability-badge {
            transform: scale(1.05);
            box-shadow: 0 3px 8px rgba(0, 0, 0, 0.15);
        }
        
        .gig-content {
            padding: 25px;
            background: white;
            flex-grow: 1;
            display: flex;
            flex-direction: column;
        }
        
        .gig-title {
            color: var(--primary);
            margin-bottom: 15px;
            position: relative;
            display: inline-block;
            font-size: 1.3rem;
        }
        
        .gig-title::after {
            content: '';
            position: absolute;
            width: 50%;
            height: 3px;
            background: var(--accent);
            bottom: -8px;
            left: 0;
            transition: width 0.3s ease;
        }
        
        .gig-card:hover .gig-title::after {
            width: 100%;
        }
        
        .gig-category {
            display: inline-block;
            background-color: var(--light-bg);
            color: var(--primary);
            padding: 5px 15px;
            border-radius: 50px;
            font-size: 0.9rem;
            margin-bottom: 15px;
        }
        
        .gig-description {
            color: #555;
            margin-bottom: 20px;
            line-height: 1.6;
            display: -webkit-box;
            -webkit-line-clamp: 3;
            -webkit-box-orient: vertical;
            overflow: hidden;
            flex-grow: 1;
        }
        
        .gig-budget {
            font-weight: 700;
            color: var(--primary);
            margin-bottom: 15px;
            font-size: 1.2rem;
            position: relative;
            display: inline-block;
            padding: 8px 15px;
            background-color: rgba(9, 107, 104, 0.1);
            border-radius: 6px;
            border-left: 4px solid var(--primary);
        }
        
        .card-actions {
            display: flex;
            justify-content: flex-end;
            gap: 10px;
            margin-top: 20px;
        }

        .action-btn {
            padding: 8px 15px;
            border-radius: 6px;
            text-decoration: none;
            font-weight: 600;
            transition: all 0.3s ease;
            display: flex;
            align-items: center;
            gap: 5px;
            font-size: 0.95rem;
        }

        .edit-btn {
            background-color: var(--soft-cyan);
            color: var(--primary);
            border: 1px solid var(--soft-cyan);
        }
        .edit-btn:hover {
            background-color: var(--primary);
            color: white;
        }

        .delete-btn {
            background-color: #dc3545;
            color: white;
            border: 1px solid #dc3545;
            cursor: pointer;
        }
        .delete-btn:hover {
            background-color: #c82333;
        }
        
        .no-gigs {
            text-align: center;
            grid-column: 1 / -1;
            padding: 50px;
            color: #666;
            font-size: 1.2rem;
            background-color: #f0f0f0;
            border-radius: 12px;
            margin-top: 30px;
        }

        .no-gigs-icon {
            font-size: 3rem;
            color: var(--gray);
            margin-bottom: 20px;
        }

        .notification {
            max-width: 800px;
            margin: 20px auto 0;
            padding: 0 20px;
        }

        @media (max-width: 768px) {
            .gigs-grid {
                grid-template-columns: 1fr;
            }
            .section-title {
                font-size: 2rem;
            }
            .top-actions {
                flex-direction: column;
                align-items: stretch;
            }
        }
    </style>
</head>
<body>
    <?php include 'Component/header.php'; ?>

    <?php if ($notification): ?>
        <div class="notification">
            <div class="alert alert-<?= htmlspecialchars($notification_type) ?> alert-dismissible fade show" role="alert">
                <i class="<?= htmlspecialchars($notification_icon) ?> me-2"></i>
                <?= $notification ?>
                <button type="button" class="btn-close" data-bs-dismiss="alert" aria-label="Close"></button>
            </div>
        </div>
    <?php endif; ?>

    <!-- Delete Confirmation Modal -->
    <div class="modal fade" id="deleteConfirmationModal" tabindex="-1" aria-labelledby="deleteConfirmationModalLabel" aria-hidden="true">
        <div class="modal-dialog modal-dialog-centered">
            <div class="modal-content border-0 shadow-lg" style="border-radius: 12px; overflow: hidden;">
                <div class="modal-header border-0 pb-0" style="background-color: white;">
                    <div class="mx-auto text-center pt-4">
                        <div class="icon-circle mb-3" style="background-color: rgba(220, 53, 69, 0.1); width: 60px; height: 60px; border-radius: 50%; display: inline-flex; align-items: center; justify-content: center;">
                            <i class="fas fa-exclamation-triangle fs-4" style="color: #dc3545;"></i>
                        </div>
                        <h5 class="modal-title fs-5" style="color: var(--primary); font-weight: 600;">Confirm Deletion</h5>
                    </div>
                </div>
                <div class="modal-body pt-0 text-center" style="background-color: white;">
                    <p class="mb-4" style="color: var(--gray);">This gig will be permanently deleted. This action cannot be undone.</p>
                </div>
                <div class="modal-footer border-0 pt-0" style="background-color: white;">
                    <div class="w-100 d-flex justify-content-center gap-3">
                        <button type="button" class="btn btn-sm px-4" data-bs-dismiss="modal" 
                                style="background-color: white; color: var(--gray); border: 1px solid var(--light-gray); font-weight: 500;">
                            Cancel
                        </button>
                        <form id="deleteGigForm" method="POST">
                            <input type="hidden" name="gig_id" id="gigIdToDelete">
                            <input type="hidden" name="delete_gig" value="1">
                            <button type="submit" class="btn btn-sm px-4" 
                                    style="background-color: #dc3545; color: white; font-weight: 500;">
                                Delete
                            </button>
                        </form>
                    </div>
                </div>
            </div>
        </div>
    </div>

    <section class="my-gigs-section">
        <h1 class="section-title">My Gigs</h1>
        <p class="section-subtitle">Manage your services and offers to clients.</p>

        <div class="top-actions">
            <h2 style="margin: 0; color: var(--primary); font-size: 1.8rem;">Your Gigs</h2>
            <a href="gigcreate.php" class="btn-create-gig">
                <i class="fas fa-plus-circle"></i> Create New Gig
            </a>
        </div>
        
        <div class="gigs-grid">
            <?php if (!empty($gigs)): ?>
                <?php foreach ($gigs as $gig): 
                    $gig_img_src = getGigImagePath($gig['image_path']);
                ?>
                    <div class="gig-card">
                        <div class="gig-img-container">
                            <span class="availability-badge <?= htmlspecialchars($gig['status']) ?>">
                                <i class="fas fa-<?= 
                                    $gig['status'] == 'active' ? 'check-circle' : 
                                    ($gig['status'] == 'inactive' ? 'pause-circle' : 
                                    ($gig['status'] == 'pending' ? 'clock' : 'times-circle'))
                                ?> me-1"></i>
                                <?= htmlspecialchars(ucfirst($gig['status'])) ?>
                            </span>
                            <img src="<?= $gig_img_src ?>" 
                                 alt="<?= htmlspecialchars($gig['title']) ?>" 
                                 class="gig-img"
                                 onerror="this.src='../Freelancer/uploads/gigs/default-gig.jpg'">
                        </div>
                        <div class="gig-content">
                            <h3 class="gig-title"><?= htmlspecialchars($gig['title']) ?></h3>
                            <span class="gig-category"><?= htmlspecialchars($gig['category_name']) ?></span>
                            <p class="gig-description"><?= htmlspecialchars($gig['description']) ?></p>
                            <p class="gig-budget">$<?= number_format($gig['budget'], 2) ?></p>

                            <div class="card-actions">
                                <a href="edit_gig.php?id=<?= htmlspecialchars($gig['gig_id']) ?>" class="action-btn edit-btn">
                                    <i class="fas fa-edit"></i> Edit
                                </a>
                                <button type="button" class="action-btn delete-btn" data-bs-toggle="modal" data-bs-target="#deleteConfirmationModal" 
                                    onclick="setGigIdToDelete(<?= htmlspecialchars($gig['gig_id']) ?>)">
                                    <i class="fas fa-trash-alt"></i> Delete
                                </button>
                            </div>
                        </div>
                    </div>
                <?php endforeach; ?>
            <?php else: ?>
                <div class="no-gigs">
                    <div class="no-gigs-icon">
                        <i class="fas fa-clipboard-list"></i>
                    </div>
                    <p>You haven't created any gigs yet.</p>
                    <div class="try-again">
                        <a href="create_gig.php">Create your first gig now!</a>
                    </div>
                </div>
            <?php endif; ?>
        </div>
    </section>

    <!-- Bootstrap JS Bundle with Popper -->
    <script src="https://cdn.jsdelivr.net/npm/bootstrap@5.3.0/dist/js/bootstrap.bundle.min.js"></script>
    
    <script>
        function setGigIdToDelete(gigId) {
            document.getElementById('gigIdToDelete').value = gigId;
        }
        
        document.addEventListener('DOMContentLoaded', () => {
            const successNotification = document.querySelector('.alert-success');
            if (successNotification) {
                setTimeout(() => {
                    const bsAlert = new bootstrap.Alert(successNotification);
                    bsAlert.close();
                }, 5000);
            }
        });
    </script>
    <?php include 'Component/footer.php'; ?>
</body>
</html>