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
        :root {
            --primary: #096B68;
            --accent: #129990;
            --light-bg: #F0F4F7;
            --soft-cyan: #90D1CA;
            --dark-primary: #075955;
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

        /* Button Styles */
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

        /* Hero Section */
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
            background: linear-gradient(135deg, var(--primary), var(--dark-primary));
        }
        
        .hero-content {
            position: relative;
            z-index: 3;
            max-width: 900px;
            padding: 2rem;
        }

        .hero-content h1 {
            font-size: 3.8rem;
            font-weight: 700;
            margin-bottom: 20px;
            line-height: 1.2;
            text-shadow: 0 3px 6px rgba(0,0,0,0.2);
        }

        .hero-content p {
            font-size: 1.3rem;
            margin-bottom: 40px;
            text-shadow: 0 2px 4px rgba(0,0,0,0.1);
        }
        
        /* Section Titles */
        .section-title {
            position: relative;
            display: inline-block;
            margin-bottom: 60px;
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
            border-radius: 3px;
        }

        .section-subtitle {
            text-align: center;
            max-width: 800px;
            margin: 0 auto 60px;
            color: var(--text-light);
            font-size: 1.1rem;
        }

        /* Improved Freelancer Section */
        .freelancer-section {
            background-color: white;
            padding: 100px 0;
        }

        .freelancer-grid {
            display: grid;
            grid-template-columns: repeat(auto-fit, minmax(300px, 1fr));
            gap: 30px;
            margin-top: 50px;
        }

        .freelancer-card {
            background-color: white;
            border-radius: 16px;
            overflow: hidden;
            box-shadow: 0 10px 30px rgba(0, 0, 0, 0.08);
            transition: all 0.4s cubic-bezier(0.25, 0.8, 0.25, 1);
            position: relative;
            z-index: 1;
        }

        .freelancer-card::before {
            content: '';
            position: absolute;
            top: 0;
            left: 0;
            width: 100%;
            height: 100%;
            background: linear-gradient(to bottom, rgba(9, 107, 104, 0.1), rgba(9, 107, 104, 0));
            z-index: -1;
            transition: all 0.4s ease;
        }

        .freelancer-card:hover {
            transform: translateY(-10px);
            box-shadow: 0 15px 35px rgba(0, 0, 0, 0.15);
        }

        .freelancer-card:hover::before {
            background: linear-gradient(to bottom, rgba(9, 107, 104, 0.2), rgba(9, 107, 104, 0.1));
        }

        .freelancer-card .card-header {
            padding: 30px 20px 20px;
            text-align: center;
            position: relative;
        }

        .freelancer-card .profile-img-container {
            width: 120px;
            height: 120px;
            margin: 0 auto 20px;
            position: relative;
        }

        .freelancer-card .profile-img {
            width: 100%;
            height: 100%;
            border-radius: 50%;
            object-fit: cover;
            border: 4px solid white;
            box-shadow: 0 5px 15px rgba(0, 0, 0, 0.1);
            transition: all 0.3s ease;
        }

        .freelancer-card:hover .profile-img {
            transform: scale(1.05);
            box-shadow: 0 8px 25px rgba(0, 0, 0, 0.15);
        }

        .freelancer-card .card-body {
            padding: 0 25px 25px;
            text-align: center;
        }

        .freelancer-card h4 {
            font-size: 1.5rem;
            font-weight: 700;
            color: var(--primary);
            margin-bottom: 10px;
        }

        .freelancer-card .category-badge {
            background-color: var(--soft-cyan);
            color: var(--primary);
            padding: 6px 15px;
            border-radius: 25px;
            font-size: 0.9rem;
            font-weight: 600;
            margin-bottom: 15px;
            display: inline-block;
        }

        .freelancer-card .bio {
            font-size: 0.95rem;
            color: var(--text-light);
            margin-bottom: 20px;
            line-height: 1.6;
        }

        .freelancer-card .card-footer {
            padding: 15px 25px;
            background-color: rgba(144, 209, 202, 0.1);
            border-top: 1px solid rgba(144, 209, 202, 0.3);
            display: flex;
            justify-content: space-between;
            align-items: center;
        }

        .freelancer-card .status-badge {
            background-color: var(--primary);
            color: white;
            padding: 6px 15px;
            border-radius: 25px;
            font-size: 0.85rem;
            font-weight: 600;
        }

        .freelancer-card .view-btn {
            color: var(--primary);
            font-weight: 600;
            text-decoration: none;
            font-size: 0.9rem;
            transition: all 0.3s ease;
        }

        .freelancer-card .view-btn:hover {
            color: var(--accent);
            text-decoration: underline;
        }

        /* Improved Category Section */
        .category-section {
            background-color: var(--light-bg);
            padding: 100px 0;
        }

        .category-grid {
            display: grid;
            grid-template-columns: repeat(auto-fit, minmax(220px, 1fr));
            gap: 25px;
            margin-top: 50px;
        }

        .category-card {
            background-color: white;
            border-radius: 12px;
            box-shadow: 0 5px 15px rgba(0, 0, 0, 0.05);
            transition: all 0.4s cubic-bezier(0.25, 0.8, 0.25, 1);
            text-align: center;
            padding: 30px 20px;
            position: relative;
            overflow: hidden;
            z-index: 1;
            text-decoration: none;
            border: 1px solid rgba(0, 0, 0, 0.05);
        }

        .category-card::before {
            content: '';
            position: absolute;
            top: 0;
            left: 0;
            width: 100%;
            height: 5px;
            background: var(--primary);
            transition: all 0.3s ease;
        }

        .category-card:hover {
            transform: translateY(-8px);
            box-shadow: 0 15px 30px rgba(0, 0, 0, 0.1);
        }

        .category-card:hover::before {
            height: 8px;
            background: var(--accent);
        }

        .category-card .icon-container {
            width: 80px;
            height: 80px;
            margin: 0 auto 20px;
            display: flex;
            align-items: center;
            justify-content: center;
            background-color: rgba(144, 209, 202, 0.2);
            border-radius: 50%;
            transition: all 0.3s ease;
        }

        .category-card:hover .icon-container {
            background-color: var(--primary);
            transform: scale(1.1);
        }

        .category-card img.category-icon {
            width: 50px;
            height: 50px;
            object-fit: contain;
            transition: all 0.3s ease;
        }

        .category-card:hover img.category-icon {
            filter: brightness(0) invert(1);
        }

        .category-card h6 {
            font-weight: 700;
            color: var(--primary);
            margin-bottom: 10px;
            font-size: 1.2rem;
            transition: color 0.3s ease;
        }

        .category-card .count {
            font-size: 0.9rem;
            color: var(--text-light);
            background-color: rgba(144, 209, 202, 0.2);
            padding: 3px 10px;
            border-radius: 15px;
            display: inline-block;
            margin-top: 10px;
            transition: all 0.3s ease;
        }

        .category-card:hover .count {
            background-color: var(--accent);
            color: white;
        }

        /* Animations */
        .fade-in {
            opacity: 0;
            transform: translateY(30px);
            transition: opacity 0.8s ease-out, transform 0.8s ease-out;
        }

        .fade-in.visible {
            opacity: 1;
            transform: translateY(0);
        }

        @keyframes pulse {
            0% {
                box-shadow: 0 0 0 0 rgba(18, 153, 144, 0.4);
            }
            70% {
                box-shadow: 0 0 0 15px rgba(18, 153, 144, 0);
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

        /* Responsive Styles */
        @media (max-width: 992px) {
            .hero-content h1 {
                font-size: 3rem;
            }
            
            .section-title {
                font-size: 2.2rem;
            }
            
            .freelancer-grid {
                grid-template-columns: repeat(auto-fit, minmax(280px, 1fr));
            }
        }

        @media (max-width: 768px) {
            .hero-section {
                min-height: 500px;
            }
            
            .hero-content h1 {
                font-size: 2.5rem;
            }
            
            .section-title {
                font-size: 2rem;
                margin-bottom: 40px;
            }
            
            .section-title::after {
                width: 60px;
                height: 3px;
                bottom: -12px;
            }
            
            .category-grid {
                grid-template-columns: repeat(auto-fit, minmax(200px, 1fr));
            }
        }

        @media (max-width: 576px) {
            .freelancer-grid, .category-grid {
                grid-template-columns: 1fr;
            }
            
            .hero-content h1 {
                font-size: 2rem;
            }
            
            .hero-content p {
                font-size: 1rem;
            }
        }
    </style>
</head>
<body>
    <?php include 'Component/header.php'; ?>

    <section class="hero-section d-flex align-items-center justify-content-center">
        <div class="container hero-content">
            <h1 class="display-3 fw-bold mb-3">Work Your Way</h1>
            <p class="lead">Connect with top-tier freelancers and bring your ideas to life.</p>
            <div class="mt-4">
                <a href="freelancers.php" class="btn btn-custom btn-pulse me-3">Find Freelancers</a>
                <a href="#" class="btn btn-outline">Learn More</a>
            </div>
        </div>
    </section>

    <section class="freelancer-section fade-in">
        <div class="container">
            <h2 class="section-title">Featured Freelancers</h2>
            <p class="section-subtitle">Discover skilled professionals ready to bring your projects to life</p>
            
            <div class="freelancer-grid">
                <?php if (!empty($featuredFreelancers)): ?>
                    <?php foreach ($featuredFreelancers as $freelancer): ?>
                        <div class="freelancer-card fade-in">
                            <div class="card-header">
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
                            </div>
                            <div class="card-body">
                                <?php if (!empty($freelancer['bio'])): ?>
                                    <p class="bio"><?php echo htmlspecialchars($freelancer['bio']); ?></p>
                                <?php endif; ?>
                            </div>
                            <div class="card-footer">
                                <span class="status-badge"><?php echo ($freelancer['isAvailable'] == 1) ? 'Available' : 'Not Available'; ?></span>
                                <a href="freelancer-profile.php?id=<?php echo $freelancer['freelancers_id']; ?>" class="view-btn">
                                    View Profile <i class="fas fa-arrow-right ms-1"></i>
                                </a>
                            </div>
                        </div>
                    <?php endforeach; ?>
                <?php else: ?>
                    <p class="text-center w-100">No featured freelancers found.</p>
                <?php endif; ?>
            </div>
            
            <div class="text-center mt-5">
                <a href="freelancers.php" class="btn btn-outline btn-pulse">
                    Browse All Freelancers <i class="fas fa-arrow-right ms-2"></i>
                </a>
            </div>
        </div>
    </section>

    <section class="category-section fade-in">
        <div class="container">
            <h2 class="section-title">Browse Categories</h2>
            <p class="section-subtitle">Find the perfect service for your needs across our wide range of categories</p>
            
            <div class="category-grid">
                <?php if (!empty($categories)): ?>
                    <?php foreach ($categories as $category): ?>
                        <a href="#" class="category-card fade-in">
                            <div class="icon-container">
                                <img src="../Admin/uploads/<?php echo htmlspecialchars($category['image']); ?>" 
                                     alt="<?php echo htmlspecialchars($category['name']); ?>" 
                                     class="category-icon">
                            </div>
                            <h6><?php echo htmlspecialchars($category['name']); ?></h6>
                            <span class="count">25+ Freelancers</span>
                        </a>
                    <?php endforeach; ?>
                <?php else: ?>
                    <p class="text-center w-100">No categories found.</p>
                <?php endif; ?>
            </div>
            
            <div class="text-center mt-5">
                <a href="#" class="btn btn-custom">View All Categories <i class="fas fa-arrow-right ms-2"></i></a>
            </div>
        </div>
    </section>

    <script src="https://cdn.jsdelivr.net/npm/bootstrap@5.3.0/dist/js/bootstrap.bundle.min.js"></script>
    <script>
        document.addEventListener('DOMContentLoaded', () => {
            // Intersection Observer for fade-in animations
            const faders = document.querySelectorAll('.fade-in');
            const appearOptions = {
                threshold: 0.1,
                rootMargin: "0px 0px -50px 0px"
            };

            const appearOnScroll = new IntersectionObserver((entries, observer) => {
                entries.forEach(entry => {
                    if (entry.isIntersecting) {
                        entry.target.classList.add('visible');
                        observer.unobserve(entry.target);
                    }
                });
            }, appearOptions);

            faders.forEach(fader => {
                appearOnScroll.observe(fader);
            });

            // Add hover effect to category cards
            const categoryCards = document.querySelectorAll('.category-card');
            categoryCards.forEach(card => {
                card.addEventListener('mouseenter', () => {
                    card.querySelector('h6').style.color = 'white';
                });
                
                card.addEventListener('mouseleave', () => {
                    card.querySelector('h6').style.color = 'var(--primary)';
                });
            });
        });
    </script>

    <?php include 'Component/footer.php'; ?>
</body>
</html>