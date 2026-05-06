<?php
session_start();

// Check if user is logged in
if (!isset($_SESSION['user'])) {
    header('Location: login.php');
    exit();
}

// Get user data from session
$name = $_SESSION['name'] ?? 'User';
$profile_pic = $_SESSION['profile_pic'] ?? '';
// Set default profile picture if empty
if (empty($profile_pic)) {
    $profile_pic = '../src/default-profile.png';
}

include '../connection.php'; // Include your database connection

// Fetch Featured Freelancer Profiles (only those with status = 1)
$featuredFreelancers = [];
$sqlFreelancers = "SELECT f.*, c.name AS category_name 
                   FROM freelancers f
                   JOIN categories c ON f.category_id = c.category_id
                   WHERE f.status = 'active' 
                   LIMIT 4"; // Limit to 4 for the display
$resultFreelancers = mysqli_query($conp, $sqlFreelancers);
if ($resultFreelancers && mysqli_num_rows($resultFreelancers) > 0) {
    while ($row = mysqli_fetch_assoc($resultFreelancers)) {
        $featuredFreelancers[] = $row;
    }
}

// Fetch Categories
$categories = [];
$sqlCategories = "SELECT * FROM categories";
$resultCategories = mysqli_query($conp, $sqlCategories);
if ($resultCategories && mysqli_num_rows($resultCategories) > 0) {
    while ($row = mysqli_fetch_assoc($resultCategories)) {
        $categories[] = $row;
    }
}

mysqli_close($conp);
?>

<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Freelio</title>
    <link rel="icon" type="image/png" sizes="720*720"  href="../src/logoo.png" />
    <link href="https://cdn.jsdelivr.net/npm/bootstrap@5.3.0/dist/css/bootstrap.min.css" rel="stylesheet">
    <link rel="stylesheet" href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/6.0.0-beta3/css/all.min.css">
    <link href="https://fonts.googleapis.com/css2?family=Poppins:wght@400;600;700&display=swap" rel="stylesheet">
    <script src="https://kit.fontawesome.com/2d4cb77b3b.js" crossorigin="anonymous"></script>

    <style>
        /* Your provided CSS theme with minor adjustments for overall aesthetic */
        :root {
            --primary: #096B68;
            --accent: #129990;
            --light-bg: #F0F4F7;
            --soft-cyan: #90D1CA;
            --glow: #129990;
            --text-dark: #333;
            --text-light: #555;
            --shadow-light: rgba(0, 0, 0, 0.05);
            --shadow-medium: rgba(0, 0, 0, 0.1);
            --shadow-strong: rgba(0, 0, 0, 0.15);
            --mouse-x: 50vw;
            --mouse-y: 50vh;
        }
        body {
            font-family: 'Poppins', sans-serif;
            background-color: white;
            color: var(--text-dark);
            line-height: 1.6;
        }

        .container {
            padding-left: 15px;
            padding-right: 15px;
        }
        section {
            padding: 80px 0;
            position: relative;
        }
        .bg-light {
            background-color: var(--light-bg) !important;
        }

        .btn-custom {
            background-color: var(--primary);
            color: white;
            transition: all 0.4s cubic-bezier(0.25, 0.8, 0.25, 1);
            padding: 12px 28px;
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
        }
        .btn-custom:hover {
            background-color: var(--accent);
            transform: translateY(-5px);
            box-shadow: 0 12px 25px rgba(18, 153, 144, 0.45);
            color: white;
        }
        .btn-custom:active {
            transform: translateY(1px);
            box-shadow: 0 2px 10px rgba(9, 107, 104, 0.3);
        }
        .btn-custom::before {
            content: '';
            position: absolute;
            top: 0;
            left: -100%;
            width: 100%;
            height: 100%;
            background: linear-gradient(
                90deg,
                transparent,
                rgba(255, 255, 255, 0.3),
                transparent
            );
            transition: 0.5s;
            z-index: -1;
        }

        .btn-custom:hover::before {
            left: 100%;
        }

        .btn-custom::after {
            content: '';
            position: absolute;
            top: 50%;
            left: 50%;
            width: 5px;
            height: 5px;
            background: rgba(255, 255, 255, 0.5);
            opacity: 0;
            border-radius: 100%;
            transform: scale(1, 1) translate(-50%);
            transform-origin: 50% 50%;
        }

        .btn-custom:focus:not(:active)::after {
            animation: ripple 0.6s ease-out;
        }

        .btn-outline {
            background: transparent;
            border: 2px solid var(--primary);
            color: var(--primary);
            transition: all 0.4s cubic-bezier(0.25, 0.8, 0.25, 1);
            padding: 10px 24px;
            border-radius: 8px;
            font-weight: 600;
            letter-spacing: 0.5px;
            position: relative;
            overflow: hidden;
            text-decoration: none;
            display: inline-block;
        }

        .btn-outline:hover {
            border-color: var(--accent);
            color: white;
            background-color: var(--accent);
            transform: translateY(-3px);
            box-shadow: 0 6px 12px rgba(9, 107, 104, 0.1);
        }

        .btn-outline:active {
            transform: translateY(1px);
        }

        .btn-outline::after {
            content: '';
            position: absolute;
            top: 50%;
            left: 50%;
            width: 5px;
            height: 5px;
            background: rgba(18, 153, 144, 0.1);
            opacity: 0;
            border-radius: 100%;
            transform: scale(1, 1) translate(-50%);
            transform-origin: 50% 50%;
        }

        .btn-outline:focus:not(:active)::after {
            animation: ripple 0.6s ease-out;
        }

        @keyframes ripple {
            0% {
                transform: scale(0, 0);
                opacity: 0.5;
            }
            100% {
                transform: scale(20, 20);
                opacity: 0;
            }
        }

        @keyframes pulse {
            0% {
                box-shadow: 0 0 0 0 rgba(18, 153, 144, 0.7);
            }
            70% {
                box-shadow: 0 0 0 10px rgba(18, 153, 144, 0);
            }
            100% {
                box-shadow: 0 0 0 0 rgba(18, 153, 144, 0);
            }
        }

        .btn-pulse {
            animation: pulse 2s infinite;
        }

        .btn-pulse:hover {
            animation: none;
        }
        
        .hero-section {
            position: relative;
            height: 100vh;
            min-height: 650px;
            display: flex;
            align-items: center;
            justify-content: center;
            color: white;
            overflow: hidden;
            text-align: center;
        }
        
        .video-background {
            position: absolute;
            top: 0;
            left: 0;
            width: 100%;
            height: 100%;
            z-index: 1;
            pointer-events: none;
        }

        .video-background video {
            width: 100%;
            height: 100%;
            object-fit: cover;
            pointer-events: none;
        }

        .hero-overlay {
            position: absolute;
            top: 0;
            left: 0;
            width: 100%;
            height: 100%;
            z-index: 2;
            background: radial-gradient(
                circle at var(--mouse-x) var(--mouse-y),
                rgba(0, 0, 0, 0.2) 0%,
                rgba(0, 0, 0, 0.6) 60%,
                rgba(0, 0, 0, 0.7) 100%
            );
            transition: background 0.05s linear;
        }
        
        .hero-content {
            position: relative;
            z-index: 3;
            max-width: 900px;
            padding: 2rem;
            text-shadow: 0 3px 6px rgba(0,0,0,0.5);
        }

        .hero-content h1 {
            font-size: 3.8rem;
            font-weight: 700;
            margin-bottom: 20px;
            line-height: 1.2;
        }

        .hero-content p {
            font-size: 1.3rem;
            margin-bottom: 40px;
        }
        
        .text-light {
            color: white;
        }

        .search-bar-container {
            display: flex;
            justify-content: center;
            margin-top: 30px;
        }

        .search-bar-container .input-group {
            max-width: 650px;
            width: 100%;
        }

        .search-bar-container .form-control {
            border-radius: 8px 0 0 8px;
            padding: 15px 25px;
            border: none;
            box-shadow: 0 6px 20px rgba(0, 0, 0, 0.15);
            font-size: 1.1rem;
        }

        .search-bar-container .btn-primary {
            background-color: var(--primary);
            border-color: var(--primary);
            border-radius: 0 8px 8px 0;
            padding: 15px 30px;
            font-weight: 600;
            transition: background-color 0.3s ease, border-color 0.3s ease;
            font-size: 1.1rem;
        }

        .search-bar-container .btn-primary:hover {
            background-color: var(--accent);
            border-color: var(--accent);
        }
        
        @media (max-width: 992px) {
            .hero-content h1 {
                font-size: 3rem;
            }
            .hero-content p {
                font-size: 1.1rem;
            }
        }

        @media (max-width: 768px) {
            .hero-section {
                min-height: 500px;
            }
            
            .hero-content {
                padding: 1rem;
            }
            .hero-content h1 {
                font-size: 2.5rem;
            }
            .hero-content p {
                font-size: 1rem;
            }
            .search-bar-container .form-control,
            .search-bar-container .btn-primary {
                padding: 12px 18px;
                font-size: 1rem;
            }
        }

        .section-title {
            position: relative;
            display: inline-block;
            margin-bottom: 60px;
            text-align: center;
            width: 100%;
            font-size: 2.8rem;
            font-weight: 700;
            color: var(--primary);
        }

        .section-title::after {
            content: '';
            position: absolute;
            width: 100px;
            height: 5px;
            background: var(--accent);
            bottom: -20px;
            left: 50%;
            transform: translateX(-50%);
            border-radius: 3px;
        }

        .section-subtitle {
            text-align: center;
            max-width: 800px;
            margin: 0 auto 60px;
            color: var(--text-light);
            font-size: 1.2rem;
            line-height: 1.8;
        }

        /* Improved Freelancer Section */
        .freelancer-section {
            background-color: white;
            padding: 100px 0;
            position: relative;
            overflow: hidden;
        }

        .freelancer-section::before {
            content: '';
            position: absolute;
            top: 0;
            left: 0;
            width: 100%;
            height: 100%;
            background: url('../src/pattern.png') repeat;
            opacity: 0.03;
            z-index: 0;
        }

        .freelancer-grid {
            display: grid;
            grid-template-columns: repeat(auto-fit, minmax(280px, 1fr));
            gap: 30px;
            margin-top: 50px;
            position: relative;
            z-index: 1;
        }

        .freelancer-card {
            background-color: #fff;
            border-radius: 16px;
            box-shadow: 0 10px 30px rgba(0, 0, 0, 0.08);
            padding: 30px 25px;
            text-align: center;
            transition: all 0.4s cubic-bezier(0.25, 0.8, 0.25, 1);
            display: flex;
            flex-direction: column;
            align-items: center;
            justify-content: space-between;
            height: 100%;
            position: relative;
            overflow: hidden;
            border: 1px solid rgba(9, 107, 104, 0.1);
        }

        .freelancer-card::before {
            content: '';
            position: absolute;
            top: 0;
            left: 0;
            width: 100%;
            height: 5px;
            background: linear-gradient(90deg, var(--primary), var(--accent));
            opacity: 0;
            transition: opacity 0.3s ease;
        }

        .freelancer-card:hover {
            transform: translateY(-10px);
            box-shadow: 0 15px 35px rgba(9, 107, 104, 0.15);
            border-color: rgba(9, 107, 104, 0.2);
        }

        .freelancer-card:hover::before {
            opacity: 1;
        }

        .freelancer-card .profile-img-container {
            width: 130px;
            height: 130px;
            border-radius: 50%;
            padding: 5px;
            margin-bottom: 25px;
            position: relative;
            background: linear-gradient(135deg, var(--primary), var(--accent));
            transition: transform 0.3s ease;
        }

        .freelancer-card:hover .profile-img-container {
            transform: scale(1.05);
        }

        .freelancer-card .profile-img {
            width: 100%;
            height: 100%;
            border-radius: 50%;
            object-fit: cover;
            border: 4px solid white;
        }

        .freelancer-card h4 {
            font-size: 1.5rem;
            font-weight: 700;
            color: var(--text-dark);
            margin-bottom: 10px;
            position: relative;
            display: inline-block;
        }

        .freelancer-card h4::after {
            content: '';
            position: absolute;
            width: 40px;
            height: 3px;
            background: var(--accent);
            bottom: -8px;
            left: 50%;
            transform: translateX(-50%);
            border-radius: 3px;
            transition: width 0.3s ease;
        }

        .freelancer-card:hover h4::after {
            width: 70px;
        }

        .freelancer-card p.bio {
            font-size: 0.95rem;
            color: var(--text-light);
            margin-bottom: 20px;
            flex-grow: 1;
            line-height: 1.7;
        }

        .freelancer-card .category-badge {
            background-color: rgba(144, 209, 202, 0.2);
            color: var(--primary);
            padding: 6px 15px;
            border-radius: 25px;
            font-size: 0.85rem;
            font-weight: 600;
            margin-bottom: 15px;
            display: inline-block;
            transition: all 0.3s ease;
        }

        .freelancer-card:hover .category-badge {
            background-color: var(--primary);
            color: white;
        }

        .freelancer-card .status-badge {
            background-color: rgba(9, 107, 104, 0.1);
            color: var(--primary);
            padding: 6px 15px;
            border-radius: 25px;
            font-size: 0.85rem;
            font-weight: 600;
            margin-top: auto;
            display: inline-block;
            transition: all 0.3s ease;
        }

        .freelancer-card:hover .status-badge {
            background-color: var(--accent);
            color: white;
        }

        /* Improved Category Section */
        .category-section {
            background-color: var(--light-bg);
            padding: 100px 0;
            position: relative;
        }

        .category-section::after {
            content: '';
            position: absolute;
            bottom: 0;
            left: 0;
            width: 100%;
            height: 100px;
            background: linear-gradient(to top, white, transparent);
            z-index: 0;
        }

        .category-grid {
            display: grid;
            grid-template-columns: repeat(auto-fit, minmax(200px, 1fr));
            gap: 25px;
            margin-top: 50px;
            position: relative;
            z-index: 1;
        }

        .category-card {
            background-color: white;
            border-radius: 16px;
            box-shadow: 0 5px 15px rgba(0, 0, 0, 0.05);
            transition: all 0.4s cubic-bezier(0.25, 0.8, 0.25, 1);
            text-align: center;
            padding: 35px 20px;
            height: 100%;
            display: flex;
            flex-direction: column;
            align-items: center;
            justify-content: center;
            text-decoration: none;
            position: relative;
            overflow: hidden;
            border: 1px solid rgba(9, 107, 104, 0.1);
        }

        .category-card::before {
            content: '';
            position: absolute;
            top: -50%;
            left: -50%;
            width: 200%;
            height: 200%;
            background: linear-gradient(135deg, rgba(9, 107, 104, 0.1), transparent);
            transform: rotate(45deg);
            transition: all 0.5s ease;
            opacity: 0;
        }

        .category-card:hover {
            transform: translateY(-8px);
            box-shadow: 0 15px 30px rgba(9, 107, 104, 0.15);
            border-color: rgba(9, 107, 104, 0.2);
        }

        .category-card:hover::before {
            opacity: 1;
            animation: shine 1.5s;
        }

        @keyframes shine {
            0% {
                left: -100%;
                top: -100%;
            }
            20% {
                left: 100%;
                top: 100%;
            }
            100% {
                left: 100%;
                top: 100%;
            }
        }

        .category-card .icon-container {
            width: 80px;
            height: 80px;
            border-radius: 50%;
            display: flex;
            align-items: center;
            justify-content: center;
            margin-bottom: 25px;
            background-color: rgba(144, 209, 202, 0.2);
            transition: all 0.3s ease;
        }

        .category-card:hover .icon-container {
            background-color: var(--primary);
            transform: scale(1.1);
        }

        .category-card img.category-icon {
            width: 40px;
            height: 40px;
            object-fit: contain;
            transition: all 0.3s ease;
        }

        .category-card:hover img.category-icon {
            filter: brightness(0) invert(1);
        }

        .category-card h6 {
            font-weight: 700;
            color: var(--text-dark);
            text-align: center;
            transition: color 0.3s ease;
            font-size: 1.2rem;
            margin-bottom: 10px;
        }

        .category-card:hover h6 {
            color: var(--primary);
        }

        .category-card .category-count {
            font-size: 0.85rem;
            color: var(--text-light);
            transition: color 0.3s ease;
        }

        .category-card:hover .category-count {
            color: var(--accent);
        }

        .fade-in {
            opacity: 0;
            transform: translateY(30px);
            transition: opacity 0.8s ease-out, transform 0.8s ease-out;
        }

        .fade-in.visible {
            opacity: 1;
            transform: translateY(0);
        }

        @media (max-width: 768px) {
            .section-title {
                font-size: 2.2rem;
                margin-bottom: 40px;
            }
            .section-title::after {
                bottom: -15px;
            }
            .freelancer-grid, .category-grid {
                grid-template-columns: repeat(auto-fit, minmax(250px, 1fr));
            }
        }
        @media (max-width: 576px) {
            .freelancer-grid, .category-grid {
                grid-template-columns: 1fr;
            }
        }
    </style>
</head>
<body>
    <?php include 'Component/header.php'; ?>

    <section class="hero-section d-flex align-items-center justify-content-center">
        <div class="video-background">
            <video autoplay muted loop playsinline>
                <source src="../src/bg2.mp4" type="video/mp4">
                Your browser does not support the video tag.
            </video>
        </div>
        <div class="hero-overlay"></div> 
        <div class="container hero-content">
            <h1 class="display-3 fw-bold mb-3">Work Your Way</h1>
            <p class="lead">Connect with top-tier freelancers and bring your ideas to life.</p>
        </div>
    </section>

    <section class="freelancer-section fade-in">
        <div class="container">
            <h2 class="section-title mb-5">Our Freelancers</h2>
            <p class="section-subtitle">Discover skilled professionals ready to bring your projects to life. Handpicked for quality and expertise.</p>
            <div class="freelancer-grid">
                <?php if (!empty($featuredFreelancers)): ?>
                    <?php foreach ($featuredFreelancers as $freelancer): ?>
                        <div class="freelancer-card fade-in">
                            <div class="profile-img-container">
                                <?php 
                                $profilePicPath = !empty($freelancer['profile_pic']) ? 
                                    "../Freelancer/" . htmlspecialchars($freelancer['profile_pic']) : 
                                    '../src/default-profile.png';
                                ?>
                                <img src="<?php echo $profilePicPath; ?>" alt="<?php echo htmlspecialchars($freelancer['name']); ?>" class="profile-img">
                            </div>
                            <h4><?php echo htmlspecialchars($freelancer['name']); ?></h4>
                            <?php if (!empty($freelancer['category_name'])): ?>
                                <span class="category-badge"><?php echo htmlspecialchars($freelancer['category_name']); ?></span>
                            <?php endif; ?>
                            <?php if (!empty($freelancer['bio'])): ?>
                                <p class="bio"><?php echo htmlspecialchars($freelancer['bio']); ?></p>
                            <?php endif; ?>
                            <span class="status-badge"><?php echo ($freelancer['isAvailable'] == 1) ? 'Available' : 'Not Available'; ?></span>
                        </div>
                    <?php endforeach; ?>
                <?php else: ?>
                    <p class="text-center w-100">No featured freelancers found.</p>
                <?php endif; ?>
            </div>
            <div class="text-center mt-5">
                <a href="freelancers.php" class="btn btn-outline btn-pulse">
                    View All Freelancers <i class="fas fa-arrow-right ms-2"></i>
                </a>
            </div>
        </div>
    </section>

    <section class="category-section fade-in">
        <div class="container">
            <h2 class="section-title mb-5">Browse by category</h2>
            <p class="section-subtitle">Find the perfect service for your needs across a wide range of categories. Start exploring today!</p>
            <div class="category-grid">
                <?php if (!empty($categories)): ?>
                    <?php foreach ($categories as $category): ?>
                        <a href="#" class="category-card fade-in">
                            <div class="icon-container">
                                <img src="../Admin/uploads/<?php echo htmlspecialchars($category['image']); ?>" alt="<?php echo htmlspecialchars($category['name']); ?>" class="category-icon">
                            </div>
                            <h6><?php echo htmlspecialchars($category['name']); ?></h6>
                            <span class="category-count"><?php echo rand(10, 50); ?> Freelancers</span>
                        </a>
                    <?php endforeach; ?>
                <?php else: ?>
                    <p class="text-center w-100">No categories found.</p>
                <?php endif; ?>
            </div>
            <div class="text-center mt-5">
                <a href="#" class="btn btn-custom">Explore All Categories <i class="fas fa-arrow-right ms-2"></i></a>
            </div>
        </div>
    </section>

    <script src="https://cdn.jsdelivr.net/npm/bootstrap@5.3.0/dist/js/bootstrap.bundle.min.js"></script>
    <script>
        document.addEventListener('DOMContentLoaded', () => {
            const faders = document.querySelectorAll('.fade-in');

            const appearOptions = {
                threshold: 0.1,
                rootMargin: "0px 0px -50px 0px"
            };

            const appearOnScroll = new IntersectionObserver(function(
                entries,
                appearOnScroll
            ) {
                entries.forEach(entry => {
                    if (!entry.isIntersecting) {
                        return;
                    } else {
                        entry.target.classList.add('visible');
                        appearOnScroll.unobserve(entry.target);
                    }
                });
            }, appearOptions);

            faders.forEach(fader => {
                appearOnScroll.observe(fader);
            });

            const heroSection = document.querySelector('.hero-section');
            const heroOverlay = document.querySelector('.hero-overlay');

            heroSection.addEventListener('mousemove', (e) => {
                const rect = heroSection.getBoundingClientRect();
                const x = e.clientX - rect.left;
                const y = e.clientY - rect.top;

                heroOverlay.style.setProperty('--mouse-x', `${x}px`);
                heroOverlay.style.setProperty('--mouse-y', `${y}px`);
            });
        });
    </script>

    <?php include 'Component/footer.php'; ?>
</body>
</html>