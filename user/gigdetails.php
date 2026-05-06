<?php
include('../connection.php');
session_start();


// Check if user is logged in properly
if (!isset($_SESSION['user']) || !is_array($_SESSION['user']) || !isset($_SESSION['user']['loggedin']) || $_SESSION['user']['loggedin'] !== true) {
    header("Location: login.php");
    exit;
}

// Safely get user details with default values
$user_id = $_SESSION['user']['user_id'] ?? ''; // Assuming user_id is stored here
$user_name = $_SESSION['user']['userName'] ?? 'User';
$user_email = $_SESSION['user']['email'] ?? ''; // Assuming email is stored here

// Check if a gig ID is provided in the URL
if (!isset($_GET['id']) || !is_numeric($_GET['id'])) {
    header('Location: gigs.php');
    exit;
}

$gig_id = mysqli_real_escape_string($conp, $_GET['id']);

// Query to fetch gig details
$query = "SELECT g.*, c.name AS category_name,
                    f.name AS freelancer_name, f.profile_pic AS freelancer_profile_pic,
                    f.bio AS freelancer_bio, f.email AS freelancer_email, f.phone AS freelancer_phone,
                    f.freelancers_id -- Add freelancer_id to the select
             FROM gigs g
             JOIN categories c ON g.category_id = c.category_id
             JOIN freelancers f ON g.freelancer_id = f.freelancers_id
             WHERE g.gig_id = '$gig_id' AND g.status = 'active'";

$result = mysqli_query($conp, $query);

if ($result && mysqli_num_rows($result) > 0) {
    $gig = mysqli_fetch_assoc($result);
} else {
    header('Location: gigs.php?status=notfound');
    exit;
}

// Function to safely get gig image path
function getGigImagePath($image_path) {
    $default_img = '../Freelancer/uploads/gigs/default-gig.jpg';
    if (empty($image_path)) {
        return $default_img;
    }
    
    $safe_filename = htmlspecialchars(basename($image_path));
    $gig_img_path = '../Freelancer/uploads/gigs/' . $safe_filename;
    
    if (file_exists($gig_img_path)) {
        return $gig_img_path;
    }
    return $default_img;
}

// Function to safely get freelancer profile picture path
function getFreelancerProfilePicPath($profile_pic_path) {
    $default_profile_pic = '../src/profile_placeholder.png';
    if (empty($profile_pic_path)) {
        return $default_profile_pic;
    }
    
    // Handle different path formats
    $profile_pic_path = ltrim($profile_pic_path, './');
    
    // Check if path contains 'uploads'
    if (strpos($profile_pic_path, 'uploads/') === 0) {
        $full_path = '../Freelancer/' . $profile_pic_path;
    } else {
        $full_path = '../Freelancer/uploads/' . $profile_pic_path;
    }
    
    if (file_exists($full_path) && is_readable($full_path)) {
        return $full_path;
    }
    return $default_profile_pic;
}

$freelancer_profile_pic_src = getFreelancerProfilePicPath($gig['freelancer_profile_pic']);
$gig_image_src = getGigImagePath($gig['image_path']);
?>
<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title><?php echo htmlspecialchars($gig['title']); ?> | Freelio</title>
    <link rel="icon" type="image/png" sizes="720*720" href="../src/logoo.png" />
    <link rel="stylesheet" href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/6.4.0/css/all.min.css">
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
            position: relative;
            min-height: 100vh;
        }

        .container {
            max-width: 1200px;
            margin: 0 auto;
            padding: 0 20px;
        }

        /* Header styles */
        .page-header {
            background-color: white;
            box-shadow: 0 2px 10px rgba(0, 0, 0, 0.1);
            position: sticky;
            top: 0;
            z-index: 1000;
        }

        /* Gig Details Section */
        .gig-details-section {
            padding: 80px 0;
            background-color: white;
        }

        .gig-header {
            text-align: center;
            margin-bottom: 40px;
            padding: 0 20px;
        }

        .gig-title {
            font-size: 2.5rem;
            color: var(--primary);
            margin-bottom: 15px;
            position: relative;
            display: inline-block;
            line-height: 1.2;
        }

        .gig-title::after {
            content: '';
            position: absolute;
            width: 80%;
            height: 4px;
            background: var(--accent);
            bottom: -10px;
            left: 50%;
            transform: translateX(-50%);
            border-radius: 2px;
        }

        .gig-category {
            display: inline-block;
            background-color: var(--light-bg);
            color: var(--primary);
            padding: 8px 20px;
            border-radius: 50px;
            font-size: 1rem;
            margin-top: 25px;
            font-weight: 600;
            transition: var(--transition);
        }

        .gig-category:hover {
            background-color: var(--soft-cyan);
            transform: translateY(-2px);
        }

        /* Gig Image */
        .gig-image-container {
            width: 100%;
            height: 500px;
            overflow: hidden;
            border-radius: 10px;
            margin-bottom: 40px;
            box-shadow: 0 10px 30px rgba(0, 0, 0, 0.1);
            position: relative;
        }

        .gig-image {
            width: 100%;
            height: 100%;
            object-fit: cover;
            display: block;
            transition: transform 0.5s ease;
        }

        .gig-image-container:hover .gig-image {
            transform: scale(1.03);
        }

        /* Gig Info Boxes */
        .gig-info {
            display: flex;
            flex-wrap: wrap;
            justify-content: space-between;
            gap: 20px;
            margin-bottom: 40px;
            padding-bottom: 30px;
            border-bottom: 1px solid rgba(0, 0, 0, 0.1);
        }

        .info-box {
            background-color: white;
            border-radius: 8px;
            padding: 25px;
            flex: 1;
            min-width: 200px;
            text-align: center;
            box-shadow: 0 5px 15px rgba(0, 0, 0, 0.05);
            transition: var(--transition);
            border: 1px solid rgba(0, 0, 0, 0.05);
        }

        .info-box:hover {
            transform: translateY(-5px);
            box-shadow: 0 8px 25px rgba(0, 0, 0, 0.1);
        }

        .info-box h3 {
            color: var(--primary);
            font-size: 1.1rem;
            margin-bottom: 15px;
            display: flex;
            align-items: center;
            justify-content: center;
            gap: 10px;
        }

        .info-box h3 i {
            color: var(--accent);
            font-size: 1.2rem;
        }

        .info-box p {
            font-size: 1.5rem;
            font-weight: 700;
            color: var(--dark-gray);
            margin: 0;
        }

        /* Description Section */
        .gig-description-section {
            margin-bottom: 50px;
            padding: 0 20px;
        }

        .gig-description-section h2 {
            font-size: 1.8rem;
            color: var(--primary);
            margin-bottom: 25px;
            padding-bottom: 10px;
            border-bottom: 2px solid var(--soft-cyan);
            position: relative;
        }

        .gig-description-section h2::after {
            content: '';
            position: absolute;
            bottom: -2px;
            left: 0;
            width: 100px;
            height: 2px;
            background-color: var(--accent);
        }

        .gig-description-section p {
            font-size: 1.1rem;
            color: #555;
            line-height: 1.8;
            margin-bottom: 20px;
        }

        /* Freelancer Section */
        .freelancer-info-section {
            background-color: white;
            border-radius: 10px;
            padding: 40px;
            display: flex;
            align-items: center;
            gap: 30px;
            box-shadow: 0 10px 30px rgba(0, 0, 0, 0.08);
            margin-bottom: 40px;
            transition: var(--transition);
            border: 1px solid rgba(0, 0, 0, 0.05);
        }

        .freelancer-info-section:hover {
            transform: translateY(-3px);
            box-shadow: 0 15px 35px rgba(0, 0, 0, 0.12);
        }

        .freelancer-profile-pic {
            width: 120px;
            height: 120px;
            border-radius: 50%;
            object-fit: cover;
            border: 4px solid var(--soft-cyan);
            box-shadow: 0 0 0 5px rgba(18, 153, 144, 0.1);
            transition: var(--transition);
        }

        .freelancer-info-section:hover .freelancer-profile-pic {
            transform: rotate(5deg);
        }

        .freelancer-details {
            flex: 1;
        }

        .freelancer-details h3 {
            font-size: 1.6rem;
            color: var(--primary);
            margin-bottom: 10px;
        }

        .freelancer-details p {
            font-size: 1rem;
            color: #666;
            margin-bottom: 8px;
            display: flex;
            align-items: center;
            gap: 8px;
        }
        
        .freelancer-details .email, 
        .freelancer-details .phone {
            color: var(--gray);
        }

        .freelancer-bio {
            font-size: 1rem;
            color: #555;
            line-height: 1.6;
            margin: 20px 0;
            padding-left: 5px;
            border-left: 3px solid var(--soft-cyan);
            padding-left: 15px;
        }

        /* Changed from button to anchor for navigation */
        .contact-btn-link { 
            display: inline-flex;
            align-items: center;
            justify-content: center;
            gap: 8px;
            background-color: var(--accent);
            color: white;
            padding: 12px 25px;
            border-radius: 8px;
            text-decoration: none; /* Important for links */
            font-weight: 600;
            margin-top: 15px;
            transition: var(--transition);
            border: none;
            cursor: pointer;
        }

        .contact-btn-link:hover {
            background-color: #0f8077;
            transform: translateY(-3px);
            box-shadow: 0 8px 20px rgba(18, 153, 144, 0.4);
        }

        /* Back Link */
        .back-to-gigs {
            text-align: center;
            margin-top: 50px;
        }

        .back-to-gigs a {
            display: inline-flex;
            align-items: center;
            gap: 8px;
            color: var(--primary);
            text-decoration: none;
            font-weight: 600;
            font-size: 1.1rem;
            transition: var(--transition);
            padding: 10px 20px;
            border-radius: 6px;
        }

        .back-to-gigs a:hover {
            color: var(--accent);
            background-color: rgba(18, 153, 144, 0.1);
            transform: translateX(-5px);
        }

        /* Responsive Design */
        @media (max-width: 992px) {
            .gig-image-container {
                height: 400px;
            }
        }

        @media (max-width: 768px) {
            .gig-details-section {
                padding: 60px 0;
            }

            .gig-title {
                font-size: 2rem;
            }

            .gig-image-container {
                height: 300px;
                margin-bottom: 30px;
            }

            .info-box {
                min-width: 150px;
                padding: 20px;
            }

            .info-box p {
                font-size: 1.3rem;
            }

            .freelancer-info-section {
                flex-direction: column;
                text-align: center;
                padding: 30px;
            }

            .freelancer-details p {
                justify-content: center;
            }

            .freelancer-bio {
                text-align: left;
            }
        }

        @media (max-width: 576px) {
            .gig-title {
                font-size: 1.8rem;
            }

            .gig-image-container {
                height: 250px;
            }

            .gig-info {
                flex-direction: column;
            }

            .info-box {
                width: 100%;
            }
        }

        /* Animation Classes */
        .fade-in {
            animation: fadeIn 0.8s ease-in-out;
        }

        @keyframes fadeIn {
            from { opacity: 0; }
            to { opacity: 1; }
        }

        .slide-up {
            animation: slideUp 0.6s ease-out;
        }

        @keyframes slideUp {
            from { 
                opacity: 0;
                transform: translateY(30px);
            }
            to { 
                opacity: 1;
                transform: translateY(0);
            }
        }
    </style>
</head>
<body>
    <?php include 'Component/header1.php'; ?>

    <main class="container">
        <section class="gig-details-section fade-in">
            <div class="gig-header slide-up">
                <h1 class="gig-title"><?php echo htmlspecialchars($gig['title']); ?></h1>
                <a href="gigs.php?category=<?php echo $gig['category_id']; ?>" class="gig-category">
                    <?php echo htmlspecialchars($gig['category_name']); ?>
                </a>
            </div>

            <div class="gig-image-container slide-up">
                <img src="<?= $gig_image_src ?>" 
                     alt="<?= htmlspecialchars($gig['title']) ?>" 
                     class="gig-image"
                     onerror="this.src='../Freelancer/uploads/gigs/default-gig.jpg'">
            </div>

            <div class="gig-info">
                <div class="info-box slide-up" style="animation-delay: 0.1s">
                    <h3><i class="fas fa-dollar-sign"></i> Budget</h3>
                    <p>$<?php echo number_format($gig['budget'], 2); ?></p>
                </div>
                <div class="info-box slide-up" style="animation-delay: 0.2s">
                    <h3><i class="fas fa-calendar-alt"></i> Posted On</h3>
                    <p><?php echo date('M d, Y', strtotime($gig['create_at'])); ?></p>
                </div>
                <div class="info-box slide-up" style="animation-delay: 0.3s">
                    <h3><i class="fas fa-info-circle"></i> Status</h3>
                    <p><?php echo htmlspecialchars(ucfirst($gig['status'])); ?></p>
                </div>
            </div>

            <div class="gig-description-section slide-up" style="animation-delay: 0.4s">
                <h2>Gig Description</h2>
                <p><?php echo nl2br(htmlspecialchars($gig['description'])); ?></p>
            </div>

            <div class="freelancer-info-section slide-up" style="animation-delay: 0.5s">
                <img src="<?= $freelancer_profile_pic_src ?>" 
                     alt="Freelancer Profile Picture" 
                     class="freelancer-profile-pic"
                     onerror="this.src='../src/profile_placeholder.png'">
                <div class="freelancer-details">
                    <h3><?php echo htmlspecialchars($gig['freelancer_name']); ?></h3>
                    <p class="email"><i class="fas fa-envelope"></i> <?php echo htmlspecialchars($gig['freelancer_email']); ?></p>
                
                    <p class="freelancer-bio"><?php echo nl2br(htmlspecialchars($gig['freelancer_bio'])); ?></p>
                    <a href="send_message_page.php?freelancer_id=<?php echo htmlspecialchars($gig['freelancers_id']); ?>&gig_id=<?php echo htmlspecialchars($gig['gig_id']); ?>&gig_title=<?php echo urlencode($gig['title']); ?>&freelancer_name=<?php echo urlencode($gig['freelancer_name']); ?>" class="contact-btn-link">
                        <i class="fas fa-comment-dots"></i> Contact Freelancer
                    </a>
                </div>
            </div>

            <div class="back-to-gigs slide-up" style="animation-delay: 0.6s">
                <a href="gigs.php"><i class="fas fa-arrow-left"></i> Back to all Gigs</a>
            </div>
        </section>
    </main>

    </body>
</html>
<?php
mysqli_close($conp);
?>