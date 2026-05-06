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
    <link rel="icon" type="image/png" sizes="720*720" href="../src/logoo.png" />
    <link href="https://cdn.jsdelivr.net/npm/bootstrap@5.3.0/dist/css/bootstrap.min.css" rel="stylesheet">
    <link rel="stylesheet" href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/6.0.0-beta3/css/all.min.css">
    <link href="https://fonts.googleapis.com/css2?family=Poppins:wght@400;600;700&display=swap" rel="stylesheet">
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
            --text-dark: #333;
            --text-light: #555;
        }
        
        body {
            font-family: 'Segoe UI', Tahoma, Geneva, Verdana, sans-serif;
            background-color: white;
            color: var(--text-dark);
            margin: 0;
            padding: 0;
            line-height: 1.6;
        }

        .container {
            padding-left: 15px;
            padding-right: 15px;
        }
        
        section {
            padding: 80px 20px;
            background-color: white;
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
            background: rgba(0, 0, 0, 0.5);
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

        .btn-custom {
            background-color: var(--primary);
            color: white;
            border: none;
            border-radius: 50px;
            padding: 12px 28px;
            font-weight: 600;
            transition: all 0.3s ease;
            text-decoration: none;
            display: inline-block;
            box-shadow: 0 4px 15px rgba(0, 0, 0, 0.1);
        }

        .btn-custom:hover {
            background-color: var(--accent);
            transform: translateY(-3px);
            box-shadow: 0 8px 20px rgba(18, 153, 144, 0.3);
            color: white;
        }

        .btn-outline {
            background: transparent;
            border: 2px solid var(--primary);
            color: var(--primary);
            border-radius: 50px;
            padding: 10px 24px;
            font-weight: 600;
            transition: all 0.3s ease;
            text-decoration: none;
            display: inline-block;
        }

        .btn-outline:hover {
            border-color: var(--accent);
            color: white;
            background-color: var(--accent);
            transform: translateY(-3px);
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

        /* Freelancers Section */
        .freelancers-section {
            background-color: white;
            max-width: 1200px;
            margin: 0 auto;
        }

        .freelancers-grid {
            display: grid;
            grid-template-columns: repeat(auto-fill, minmax(300px, 1fr));
            gap: 30px;
            margin-top: 30px;
        }

        .freelancer-card {
            background: white;
            border-radius: 12px;
            overflow: hidden;
            transition: all 0.4s cubic-bezier(0.25, 0.8, 0.25, 1);
            box-shadow: 0 4px 6px rgba(0, 0, 0, 0.05);
            height: 100%;
            display: flex;
            flex-direction: column;
        }

        .freelancer-card:hover {
            transform: translateY(-10px);
            box-shadow: 0 20px 25px -5px rgba(0, 0, 0, 0.1), 
                        0 10px 10px -5px rgba(0, 0, 0, 0.04);
        }

        .freelancer-img-container {
            position: relative;
            overflow: hidden;
            height: 250px;
            background-color: var(--light-gray);
        }

        .freelancer-img {
            width: 100%;
            height: 100%;
            object-fit: cover;
            transition: transform 0.5s ease;
        }

        .freelancer-card:hover .freelancer-img {
            transform: scale(1.05);
        }

        .freelancer-content {
            padding: 25px;
            background: white;
            flex-grow: 1;
        }

        .freelancer-name {
            color: var(--primary);
            margin-bottom: 15px;
            position: relative;
            display: inline-block;
            font-size: 1.5rem;
        }

        .freelancer-name::after {
            content: '';
            position: absolute;
            width: 50%;
            height: 3px;
            background: var(--accent);
            bottom: -8px;
            left: 0;
            transition: width 0.3s ease;
        }

        .freelancer-card:hover .freelancer-name::after {
            width: 100%;
        }

        .freelancer-category {
            display: inline-block;
            background-color: var(--light-bg);
            color: var(--primary);
            padding: 5px 15px;
            border-radius: 50px;
            font-size: 0.9rem;
            margin-bottom: 15px;
        }

        .freelancer-bio {
            color: #555;
            margin-bottom: 20px;
            line-height: 1.6;
        }

        .view-profile-btn {
            display: inline-block;
            background-color: var(--primary);
            color: white;
            padding: 10px 20px;
            border-radius: 6px;
            text-decoration: none;
            font-weight: 600;
            transition: all 0.3s ease;
        }

        .view-profile-btn:hover {
            background-color: var(--accent);
            transform: translateY(-3px);
            box-shadow: 0 8px 20px rgba(18, 153, 144, 0.4);
        }

        .availability-badge {
            position: absolute;
            top: 15px;
            right: 15px;
            background-color: var(--accent);
            color: white;
            padding: 5px 15px;
            border-radius: 50px;
            font-size: 0.8rem;
            font-weight: 600;
            z-index: 2;
        }

        /* Categories Section */
        .categories-section {
            background-color: var(--light-bg);
            max-width: 1200px;
            margin: 0 auto;
        }

        .category-grid {
            display: grid;
            grid-template-columns: repeat(auto-fill, minmax(220px, 1fr));
            gap: 30px;
            margin-top: 30px;
        }

        .category-card {
            background: white;
            border-radius: 12px;
            overflow: hidden;
            transition: all 0.4s cubic-bezier(0.25, 0.8, 0.25, 1);
            box-shadow: 0 4px 6px rgba(0, 0, 0, 0.05);
            height: 100%;
            display: flex;
            flex-direction: column;
            text-align: center;
            text-decoration: none;
        }

        .category-card:hover {
            transform: translateY(-10px);
            box-shadow: 0 20px 25px -5px rgba(0, 0, 0, 0.1), 
                        0 10px 10px -5px rgba(0, 0, 0, 0.04);
        }

        .category-img-container {
            position: relative;
            overflow: hidden;
            height: 180px;
            background-color: white;
            display: flex;
            align-items: center;
            justify-content: center;
            padding: 30px;
        }

        .category-img {
            max-width: 100%;
            max-height: 100%;
            object-fit: contain;
            transition: transform 0.5s ease;
        }

        .category-card:hover .category-img {
            transform: scale(1.1);
        }

        .category-content {
            padding: 20px;
            background: white;
            flex-grow: 1;
        }

        .category-name {
            color: var(--primary);
            margin-bottom: 0;
            font-size: 1.3rem;
            font-weight: 600;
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
            
            .section-title {
                font-size: 2rem;
            }
            
            .freelancers-grid, .category-grid {
                grid-template-columns: 1fr;
            }
        }

        @media (max-width: 576px) {
            .hero-content h1 {
                font-size: 2rem;
            }
        }

        .fade-in {
            opacity: 0;
            transform: translateY(20px);
            transition: opacity 0.8s ease-out, transform 0.8s ease-out;
        }

        .fade-in.visible {
            opacity: 1;
            transform: translateY(0);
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
            <a href="#freelancers" class="btn btn-custom">Browse Freelancers</a>
        </div>
    </section>

    <section id="freelancers" class="freelancers-section fade-in">
        <div class="container">
            <h2 class="section-title">Our Freelancers</h2>
            <p class="section-subtitle">Discover skilled professionals ready to bring your projects to life. Handpicked for quality and expertise.</p>
            
            <div class="freelancers-grid">
                <?php if (!empty($featuredFreelancers)): ?>
                    <?php foreach ($featuredFreelancers as $freelancer): ?>
                        <div class="freelancer-card fade-in">
                            <div class="freelancer-img-container">
                                <?php 
                                $profilePicPath = !empty($freelancer['profile_pic']) ? 
                                    "../Freelancer/" . htmlspecialchars($freelancer['profile_pic']) : 
                                    '../src/default-profile.png';
                                ?>
                                <img src="<?php echo $profilePicPath; ?>" alt="<?php echo htmlspecialchars($freelancer['name']); ?>" class="freelancer-img">
                                <?php if ($freelancer['isAvailable'] == 1): ?>
                                    <span class="availability-badge">Available</span>
                                <?php else: ?>
                                    <span class="availability-badge" style="background-color: var(--gray)">Not Available</span>
                                <?php endif; ?>
                            </div>
                            <div class="freelancer-content">
                                <h3 class="freelancer-name"><?php echo htmlspecialchars($freelancer['name']); ?></h3>
                                <?php if (!empty($freelancer['category_name'])): ?>
                                    <span class="freelancer-category"><?php echo htmlspecialchars($freelancer['category_name']); ?></span>
                                <?php endif; ?>
                                <?php if (!empty($freelancer['bio'])): ?>
                                    <p class="freelancer-bio"><?php echo htmlspecialchars(substr($freelancer['bio'], 0, 100)); ?>...</p>
                                <?php endif; ?>
                                <a href="freelancer-profile.php?id=<?php echo $freelancer['freelancer_id']; ?>" class="view-profile-btn">View Profile</a>
                            </div>
                        </div>
                    <?php endforeach; ?>
                <?php else: ?>
                    <p class="text-center w-100">No featured freelancers found.</p>
                <?php endif; ?>
            </div>
            
            <div class="text-center mt-5">
                <a href="freelancers.php" class="btn btn-outline">
                    View All Freelancers <i class="fas fa-arrow-right ms-2"></i>
                </a>
            </div>
        </div>
    </section>

    <section class="categories-section fade-in">
        <div class="container">
            <h2 class="section-title">Browse by Category</h2>
            <p class="section-subtitle">Find the perfect service for your needs across a wide range of categories. Start exploring today!</p>
            
            <div class="category-grid">
                <?php if (!empty($categories)): ?>
                    <?php foreach ($categories as $category): ?>
                        <a href="freelancers.php?category=<?php echo $category['category_id']; ?>" class="category-card fade-in">
                            <div class="category-img-container">
                                <img src="../Admin/uploads/<?php echo htmlspecialchars($category['image']); ?>" alt="<?php echo htmlspecialchars($category['name']); ?>" class="category-img">
                            </div>
                            <div class="category-content">
                                <h4 class="category-name"><?php echo htmlspecialchars($category['name']); ?></h4>
                            </div>
                        </a>
                    <?php endforeach; ?>
                <?php else: ?>
                    <p class="text-center w-100">No categories found.</p>
                <?php endif; ?>
            </div>
            
            <div class="text-center mt-5">
                <a href="categories.php" class="btn btn-custom">Explore All Categories <i class="fas fa-arrow-right ms-2"></i></a>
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

                heroOverlay.style.background = `radial-gradient(circle at ${x}px ${y}px, rgba(0, 0, 0, 0.2) 0%, rgba(0, 0, 0, 0.6) 60%, rgba(0, 0, 0, 0.7) 100%)`;
            });
        });
    </script>

    <?php include 'Component/footer.php'; ?>
</body>
</html>