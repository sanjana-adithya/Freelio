<?php
require_once('../connection.php');
error_reporting(E_ALL);
ini_set('display_errors', 1);
session_start();

if (!isset($_SESSION['user']) || $_SESSION['user']['loggedin'] !== true) {
    header("Location: login.php");
    exit;
}

if (!isset($_GET['id']) || !is_numeric($_GET['id'])) {
    $_SESSION['message'] = "Invalid freelancer ID!";
    $_SESSION['message_type'] = "danger";
    header("Location: freelancers.php");
    exit;
}

$freelancer_id = (int)$_GET['id'];

$query = "SELECT 
            f.freelancers_id, 
            f.name, 
            f.email, 
            f.phone, 
            f.profile_pic, 
            f.bio, 
            f.create_at, 
            f.status, 
            f.isAvailable, 
            f.category_id,
            c.name as category_name 
          FROM freelancers f
          LEFT JOIN categories c ON f.category_id = c.category_id
          WHERE f.freelancers_id = ?";

$stmt = mysqli_prepare($conp, $query);
if (!$stmt) {
    die("Error preparing statement: " . mysqli_error($conp));
}

mysqli_stmt_bind_param($stmt, 'i', $freelancer_id);
mysqli_stmt_execute($stmt);
$result = mysqli_stmt_get_result($stmt);
$freelancer = mysqli_fetch_assoc($result);

if (!$freelancer) {
    $_SESSION['message'] = "Freelancer not found!";
    $_SESSION['message_type'] = "danger";
    header("Location: freelancers.php");
    exit;
}

$profile_img_path = '';
$default_img = 'https://via.placeholder.com/150';
if (!empty($freelancer['profile_pic'])) {
    $safe_filename = htmlspecialchars(basename($freelancer['profile_pic']));
    $profile_img_path = '../Freelancer/uploads/' . $safe_filename;
    if (!file_exists($profile_img_path) || !is_readable($profile_img_path)) {
        $profile_img_path = $default_img;
    }
} else {
    $profile_img_path = $default_img;
}
?>

<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <title>Freelancer Profile - <?= htmlspecialchars($freelancer['name']) ?></title>
    <link href="https://cdn.jsdelivr.net/npm/bootstrap@5.3.0/dist/css/bootstrap.min.css" rel="stylesheet">
    <link rel="stylesheet" href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/6.4.0/css/all.min.css">
 <style>
    :root {
        --primary: #096B68;
        --primary-light: #E0F7F5;
        --accent: #129990;
        --accent-light: #D4F1EF;
        --bg-glass: rgba(255, 255, 255, 0.98);
        --gray: #6c757d;
        --light-gray: #f8f9fa;
        --dark-gray: #495057;
        --shadow: rgba(0, 0, 0, 0.08);
        --success: #28a745;
        --danger: #dc3545;
        --warning: #ffc107;
        --info: #17a2b8;
    }

    body {
        font-family: 'Inter', -apple-system, BlinkMacSystemFont, 'Segoe UI', Roboto, Oxygen, Ubuntu, Cantarell, sans-serif;
        background: linear-gradient(135deg, #f0fdfa 0%, #f8fafc 100%);
        margin: 0;
        padding: 0;
        min-height: 100vh;
        color: #1e293b;
        line-height: 1.6;
    }

    .container {
        max-width: 1100px;
        margin: 40px auto;
        background: var(--bg-glass);
        backdrop-filter: blur(8px);
        padding: 50px 40px;
        border-radius: 24px;
        box-shadow: 0 12px 40px var(--shadow);
        border: 1px solid rgba(255, 255, 255, 0.2);
        animation: fadeIn 0.6s cubic-bezier(0.22, 1, 0.36, 1);
        position: relative;
        overflow: hidden;
    }

    .container::before {
        content: '';
        position: absolute;
        top: -50%;
        right: -50%;
        width: 200%;
        height: 200%;
        background: radial-gradient(circle, var(--primary-light) 0%, rgba(255,255,255,0) 70%);
        opacity: 0.2;
        z-index: -1;
    }

    @keyframes fadeIn {
        from { opacity: 0; transform: translateY(30px); }
        to { opacity: 1; transform: translateY(0); }
    }

    .profile-header {
        text-align: center;
        margin-bottom: 50px;
        position: relative;
    }

    .profile-img {
        width: 180px;
        height: 180px;
        border-radius: 50%;
        object-fit: cover;
        border: 6px solid white;
        margin-bottom: 25px;
        box-shadow: 0 15px 30px rgba(0, 0, 0, 0.1);
        transition: all 0.3s ease;
    }

    .profile-img:hover {
        transform: scale(1.05);
        box-shadow: 0 20px 40px rgba(0, 0, 0, 0.15);
    }

    .profile-name {
        font-size: 2.4rem;
        font-weight: 700;
        color: var(--primary);
        margin-bottom: 8px;
        letter-spacing: -0.5px;
        background: linear-gradient(to right, var(--primary), var(--accent));
        -webkit-background-clip: text;
        -webkit-text-fill-color: transparent;
    }

    .profile-title {
        color: var(--gray);
        font-size: 1.2rem;
        margin-bottom: 20px;
        font-weight: 500;
    }

    .profile-status {
        display: inline-block;
        padding: 8px 18px;
        font-size: 0.9rem;
        border-radius: 50px;
        margin: 8px;
        font-weight: 600;
        box-shadow: 0 4px 12px var(--shadow);
        transition: all 0.3s ease;
    }

    .status-active {
        background: linear-gradient(to right, #d4edda, #c3e6cb);
        color: #155724;
    }

    .status-inactive {
        background: linear-gradient(to right, #f8d7da, #f5c6cb);
        color: #721c24;
    }

    .status-available {
        background: linear-gradient(to right, #e0f7f5, #b2ebf2);
        color: #096B68;
    }

    .status-not-available {
        background: linear-gradient(to right, #ffebee, #ffcdd2);
        color: #c62828;
    }

    .section-title {
        font-size: 1.5rem;
        font-weight: 700;
        color: var(--primary);
        padding-bottom: 12px;
        margin-top: 50px;
        margin-bottom: 25px;
        position: relative;
        letter-spacing: -0.5px;
    }

    .section-title::after {
        content: '';
        position: absolute;
        bottom: 0;
        left: 0;
        width: 60px;
        height: 4px;
        background: linear-gradient(to right, var(--primary), var(--accent));
        border-radius: 2px;
    }

    .info-item {
        margin-bottom: 25px;
        padding: 20px;
        background: white;
        border-radius: 12px;
        box-shadow: 0 5px 15px rgba(0, 0, 0, 0.03);
        transition: all 0.3s ease;
        border: 1px solid rgba(0, 0, 0, 0.03);
    }

    .info-item:hover {
        transform: translateY(-3px);
        box-shadow: 0 8px 25px rgba(0, 0, 0, 0.08);
    }

    .info-label {
        font-weight: 600;
        color: var(--primary);
        font-size: 1rem;
        margin-bottom: 8px;
        display: flex;
        align-items: center;
    }

    .info-label i {
        margin-right: 10px;
        font-size: 1.1rem;
    }

    .back-btn {
        display: inline-flex;
        align-items: center;
        margin-bottom: 40px;
        background: linear-gradient(to right, var(--primary), var(--accent));
        color: white;
        border: none;
        padding: 12px 24px;
        border-radius: 12px;
        font-weight: 600;
        transition: all 0.3s ease;
        box-shadow: 0 4px 15px rgba(9, 107, 104, 0.3);
        text-decoration: none;
    }

    .back-btn:hover {
        background: linear-gradient(to right, var(--accent), var(--primary));
        color: white;
        transform: translateY(-3px);
        box-shadow: 0 8px 25px rgba(9, 107, 104, 0.4);
    }

    .back-btn i {
        margin-right: 8px;
    }

    p {
        margin: 0;
        color: var(--dark-gray);
        font-size: 1.05rem;
        line-height: 1.7;
    }

    .bio-content {
        background: white;
        padding: 25px;
        border-radius: 12px;
        box-shadow: 0 5px 15px rgba(0, 0, 0, 0.03);
        border: 1px solid rgba(0, 0, 0, 0.03);
        line-height: 1.8;
    }

    @media (max-width: 992px) {
        .container {
            padding: 40px 30px;
        }
        
        .profile-name {
            font-size: 2rem;
        }
    }

    @media (max-width: 768px) {
        .container {
            padding: 30px 20px;
            margin: 20px;
            border-radius: 16px;
        }

        .profile-name {
            font-size: 1.8rem;
        }

        .profile-img {
            width: 140px;
            height: 140px;
        }

        .section-title {
            font-size: 1.3rem;
        }

        .back-btn {
            padding: 10px 20px;
            margin-bottom: 30px;
        }
    }

    @media (max-width: 576px) {
        .profile-header {
            margin-bottom: 30px;
        }
        
        .profile-status {
            display: block;
            width: fit-content;
            margin: 8px auto;
        }
    }
</style>
</head>
<body>
    <div class="container">
        <a href="freelancers.php" class="btn back-btn">
            <i class="fas fa-arrow-left"></i> Back to Freelancers
        </a>

        <div class="profile-header">
            <img src="<?= $profile_img_path ?>" 
                 alt="Profile" 
                 class="profile-img"
                 onerror="this.src='<?= $default_img ?>'">
            <h1 class="profile-name"><?= htmlspecialchars($freelancer['name']) ?></h1>
            <p class="profile-title"><?= htmlspecialchars($freelancer['category_name'] ?? 'N/A') ?></p>
            <span class="profile-status status-<?= strtolower($freelancer['status']) ?>">
                <?= ucfirst($freelancer['status']) ?>
            </span>
            <span class="profile-status status-<?= $freelancer['isAvailable'] ? 'available' : 'not-available' ?>">
                <?= $freelancer['isAvailable'] ? 'Available' : 'Not Available' ?>
            </span>
        </div>

        <div class="row">
            <div class="col-md-6">
                <h3 class="section-title">Personal Information</h3>
                <div class="info-item">
                    <span class="info-label">Email:</span>
                    <p><?= htmlspecialchars($freelancer['email']) ?></p>
                </div>
                <div class="info-item">
                    <span class="info-label">Phone:</span>
                    <p><?= !empty($freelancer['phone']) ? htmlspecialchars($freelancer['phone']) : 'Not provided' ?></p>
                </div>
                <div class="info-item">
                    <span class="info-label">Registered Date:</span>
                    <p><?= date('M d, Y', strtotime($freelancer['create_at'])) ?></p>
                </div>
                <div class="info-item">
                    <span class="info-label">Availability:</span>
                    <p><?= $freelancer['isAvailable'] ? 'Available for work' : 'Currently not available' ?></p>
                </div>
            </div>

            <div class="col-md-6">
                <h3 class="section-title">Professional Information</h3>
                <div class="info-item">
                    <span class="info-label">Category:</span>
                    <p><?= htmlspecialchars($freelancer['category_name'] ?? 'N/A') ?></p>
                </div>
            </div>
        </div>

        <h3 class="section-title">About</h3>
        <div class="info-item">
            <?php if (!empty($freelancer['bio'])): ?>
                <p><?= nl2br(htmlspecialchars($freelancer['bio'])) ?></p>
            <?php else: ?>
                <p>No bio provided</p>
            <?php endif; ?>
        </div>
    </div>

    <script src="https://cdn.jsdelivr.net/npm/bootstrap@5.3.0/dist/js/bootstrap.bundle.min.js"></script>
</body>
</html>

<?php
if (isset($stmt)) mysqli_stmt_close($stmt);
mysqli_close($conp);
?>
