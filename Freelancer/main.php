<?php
session_start();

// Check if user is logged in
if (!isset($_SESSION['user']) || !$_SESSION['user']['loggedin']) {
    header("Location: login.php");
    exit();
}

require_once('../connection.php');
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
            font-family: 'Poppins', sans-serif;
            background-color: white;
            color: var(--text-dark);
            margin: 0;
            padding: 0;
            line-height: 1.6;
        }

        .container {
            max-width: 1200px;
            padding-left: 15px;
            padding-right: 15px;
            margin: 0 auto;
        }
        
        section {
            padding: 80px 20px;
        }
        
        /* Hero Section */
        .hero-section {
            position: relative;
            height: 80vh;
            min-height: 600px;
            display: flex;
            align-items: center;
            justify-content: center;
            color: white;
            overflow: hidden;
            text-align: center;
        }

        .hero-video {
            position: absolute;
            top: 0;
            left: 0;
            width: 100%;
            height: 100%;
            object-fit: cover;
            z-index: 1;
        }

        .hero-overlay {
            position: absolute;
            top: 0;
            left: 0;
            width: 100%;
            height: 100%;
            background-color: rgba(0, 0, 0, 0.34);
            z-index: 2;
        }

        .hero-content {
            position: relative;
            z-index: 3;
            max-width: 900px;
            padding: 2rem;
        }

        .hero-content h1 {
            font-size: 3.5rem;
            font-weight: 700;
            margin-bottom: 20px;
            line-height: 1.2;
        }

        .hero-content p {
            font-size: 1.3rem;
            margin-bottom: 40px;
            opacity: 0.9;
        }

        /* Buttons */
        .btn-custom {
            background-color: white;
            color: var(--primary);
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
            background-color: var(--light-bg);
            transform: translateY(-3px);
            box-shadow: 0 8px 20px rgba(255, 255, 255, 0.3);
            color: var(--primary);
        }

        .btn-outline {
            background: transparent;
            border: 2px solid white;
            color: white;
            border-radius: 50px;
            padding: 10px 24px;
            font-weight: 600;
            transition: all 0.3s ease;
            text-decoration: none;
            display: inline-block;
        }

        .btn-outline:hover {
            background-color: rgba(255, 255, 255, 0.2);
            color: white;
            transform: translateY(-3px);
        }

        /* Section Titles */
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
            color: var(--text-light);
            font-size: 1.1rem;
        }

        /* Stats Section - Modern Redesign */
        .stats-section {
            background: linear-gradient(135deg, var(--primary) 0%, var(--accent) 100%);
            color: white;
            text-align: center;
            position: relative;
            overflow: hidden;
        }

        .stats-section::before {
            content: '';
            position: absolute;
            top: 0;
            left: 0;
            width: 100%;
            height: 100%;
            background: url('data:image/svg+xml;utf8,<svg xmlns="http://www.w3.org/2000/svg" viewBox="0 0 100 100" preserveAspectRatio="none"><path fill="rgba(255,255,255,0.05)" d="M0,0 L100,0 L100,100 L0,100 Z" /></svg>');
            background-size: 30px 30px;
            opacity: 0.3;
        }

        .stats-container {
            display: flex;
            flex-wrap: wrap;
            justify-content: space-around;
            gap: 30px;
            position: relative;
            z-index: 2;
        }

        .stat-item {
            flex: 1 1 200px;
            padding: 30px;
            background: rgba(255, 255, 255, 0.1);
            border-radius: 16px;
            backdrop-filter: blur(5px);
            border: 1px solid rgba(255, 255, 255, 0.2);
            transition: all 0.4s cubic-bezier(0.25, 0.8, 0.25, 1);
            box-shadow: 0 8px 32px rgba(0, 0, 0, 0.2);
        }

        .stat-item:hover {
            transform: translateY(-10px) scale(1.03);
            background: rgba(255, 255, 255, 0.15);
            box-shadow: 0 12px 40px rgba(0, 0, 0, 0.3);
        }

        .stat-number {
            font-size: 3rem;
            font-weight: 700;
            margin-bottom: 15px;
            color: white;
            position: relative;
            display: inline-block;
            transition: all 0.3s ease;
        }

        .stat-number::after {
            content: '+';
            position: absolute;
            right: -15px;
            top: 0;
            font-size: 1.5rem;
            opacity: 0.8;
        }

        .stat-item:nth-child(3) .stat-number::after,
        .stat-item:nth-child(4) .stat-number::after {
            content: '';
        }

        .stat-item:nth-child(4) .stat-number::after {
            content: '%';
        }

        .stat-label {
            font-size: 1.1rem;
            opacity: 0.9;
            letter-spacing: 1px;
            position: relative;
            padding-bottom: 10px;
        }

        .stat-label::after {
            content: '';
            position: absolute;
            bottom: 0;
            left: 50%;
            transform: translateX(-50%);
            width: 40px;
            height: 2px;
            background: rgba(255, 255, 255, 0.5);
            transition: all 0.3s ease;
        }

        .stat-item:hover .stat-label::after {
            width: 60px;
            background: white;
        }

        /* Freelancers Section */
        .freelancers-section {
            background-color: white;
        }

        .freelancers-grid {
            display: grid;
            grid-template-columns: repeat(auto-fill, minmax(280px, 1fr));
            gap: 30px;
            margin-top: 30px;
        }

        .freelancer-card {
            background: white;
            border-radius: 12px;
            overflow: hidden;
            transition: all 0.4s cubic-bezier(0.25, 0.8, 0.25, 1);
            box-shadow: 0 5px 15px rgba(0, 0, 0, 0.05);
            height: 100%;
            display: flex;
            flex-direction: column;
            border: 1px solid rgba(0, 0, 0, 0.05);
        }

        .freelancer-card:hover {
            transform: translateY(-10px);
            box-shadow: 0 15px 30px rgba(9, 107, 104, 0.15);
        }

        .freelancer-img-container {
            position: relative;
            overflow: hidden;
            height: 220px;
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
            margin-bottom: 10px;
            font-size: 1.4rem;
            font-weight: 600;
        }

        .freelancer-category {
            display: inline-block;
            background-color: var(--light-bg);
            color: var(--primary);
            padding: 5px 15px;
            border-radius: 50px;
            font-size: 0.9rem;
            margin-bottom: 15px;
            font-weight: 500;
        }

        .freelancer-rating {
            color: #FFC107;
            margin-bottom: 15px;
        }

        .freelancer-bio {
            color: var(--text-light);
            margin-bottom: 20px;
            line-height: 1.6;
            font-size: 0.95rem;
        }

        .view-profile-btn {
            display: inline-block;
            background-color: var(--primary);
            color: white;
            padding: 8px 20px;
            border-radius: 6px;
            text-decoration: none;
            font-weight: 600;
            transition: all 0.3s ease;
            font-size: 0.9rem;
        }

        .view-profile-btn:hover {
            background-color: var(--accent);
            transform: translateY(-2px);
            box-shadow: 0 5px 15px rgba(18, 153, 144, 0.3);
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
            box-shadow: 0 2px 5px rgba(0, 0, 0, 0.1);
        }

        /* Categories Section */
        .categories-section {
            background-color: var(--light-bg);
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
            box-shadow: 0 5px 15px rgba(0, 0, 0, 0.05);
            height: 100%;
            display: flex;
            flex-direction: column;
            text-align: center;
            text-decoration: none;
            border: 1px solid rgba(0, 0, 0, 0.05);
        }

        .category-card:hover {
            transform: translateY(-10px);
            box-shadow: 0 15px 30px rgba(9, 107, 104, 0.15);
        }

        .category-img-container {
            position: relative;
            overflow: hidden;
            height: 150px;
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
            margin-bottom: 5px;
            font-size: 1.2rem;
            font-weight: 600;
        }

        .category-count {
            color: var(--text-light);
            font-size: 0.9rem;
        }

        /* Testimonials Section */
        .testimonials-section {
            background-color: white;
        }

        .testimonials-container {
            display: flex;
            flex-wrap: wrap;
            gap: 30px;
            justify-content: center;
            margin-top: 30px;
        }

        .testimonial-card {
            background: white;
            border-radius: 12px;
            padding: 30px;
            flex: 1 1 300px;
            max-width: 350px;
            box-shadow: 0 5px 15px rgba(0, 0, 0, 0.05);
            transition: all 0.3s ease;
            border: 1px solid rgba(0, 0, 0, 0.05);
        }

        .testimonial-card:hover {
            transform: translateY(-5px);
            box-shadow: 0 10px 25px rgba(9, 107, 104, 0.1);
        }

        .testimonial-text {
            font-style: italic;
            color: var(--text-light);
            margin-bottom: 20px;
            position: relative;
        }

        .testimonial-text::before {
            content: '"';
            font-size: 3rem;
            color: var(--soft-cyan);
            position: absolute;
            left: -15px;
            top: -15px;
            opacity: 0.3;
        }

        .testimonial-author {
            display: flex;
            align-items: center;
        }

        .author-img {
            width: 50px;
            height: 50px;
            border-radius: 50%;
            object-fit: cover;
            margin-right: 15px;
        }

        .author-info h4 {
            margin: 0;
            color: var(--primary);
            font-size: 1.1rem;
        }

        .author-info p {
            margin: 0;
            color: var(--text-light);
            font-size: 0.9rem;
        }

        /* CTA Section */
        .cta-section {
            background-color: var(--light-bg);
            text-align: center;
        }

        /* Animation Classes */
        .fade-in {
            opacity: 0;
            transform: translateY(20px);
            transition: opacity 0.8s ease-out, transform 0.8s ease-out;
        }

        .fade-in.visible {
            opacity: 1;
            transform: translateY(0);
        }

        /* Responsive Styles */
        @media (max-width: 992px) {
            .hero-content h1 {
                font-size: 2.8rem;
            }
            .hero-content p {
                font-size: 1.1rem;
            }
            
            .section-title {
                font-size: 2.2rem;
            }

            .stat-number {
                font-size: 2.5rem;
            }
        }

        @media (max-width: 768px) {
            .hero-section {
                min-height: 500px;
                height: auto;
                padding: 100px 0;
            }
            
            .hero-content h1 {
                font-size: 2.2rem;
            }
            
            .section-title {
                font-size: 2rem;
            }
            
            .freelancers-grid, .category-grid {
                grid-template-columns: repeat(auto-fill, minmax(250px, 1fr));
            }

            .stat-item {
                flex: 1 1 150px;
                padding: 20px;
            }

            .stat-number {
                font-size: 2rem;
            }
        }

        @media (max-width: 576px) {
            .hero-content h1 {
                font-size: 2rem;
            }
            
            .section-title {
                font-size: 1.8rem;
            }
            
            .section-subtitle {
                font-size: 1rem;
            }

            .stat-item {
                flex: 1 1 100%;
                max-width: 250px;
                margin: 0 auto;
            }
        }
    </style>
</head>
<body>
    <?php include 'Component/header.php'; ?>

    <!-- Hero Section -->
    <section class="hero-section">
        <video autoplay muted loop class="hero-video">
            <source src="../src/bg2.mp4" type="video/mp4">
            Your browser does not support the video tag.
        </video>
        <div class="hero-overlay"></div>
        
        <div class="container hero-content">
            <h1>Welcome to Your Freelance Journey</h1>
            <p>Showcase your skills, connect with clients, and grow your business on Freelio</p>
            <div class="d-flex gap-3 justify-content-center">
                <a href="freelancer_messages.php" class="btn btn-custom">Update Profile</a>
                <a href="manage-gigs.php" class="btn btn-outline">Manage Gigs</a>
            </div>
        </div>
    </section>

    <!-- Stats Section -->
    <section class="stats-section fade-in">
        <div class="container">
            <div class="stats-container">
                <div class="stat-item">
                    <div class="stat-number" data-count="10000">0</div>
                    <div class="stat-label">Freelancers</div>
                </div>
                <div class="stat-item">
                    <div class="stat-number" data-count="50000">0</div>
                    <div class="stat-label">Projects Completed</div>
                </div>
                <div class="stat-item">
                    <div class="stat-number" data-count="5">0</div>
                    <div class="stat-label">Earned by Freelancers ($M)</div>
                </div>
                <div class="stat-item">
                    <div class="stat-number" data-count="95">0</div>
                    <div class="stat-label">Client Satisfaction</div>
                </div>
            </div>
        </div>
    </section>

    <!-- Featured Freelancers Section -->
    <section id="freelancers" class="freelancers-section fade-in">
        <div class="container">
            <h2 class="section-title">Featured Freelancers</h2>
            <p class="section-subtitle">Get inspired by top professionals in your field</p>
            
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
                                
                                <?php if (!empty($freelancer['rating'])): ?>
                                    <div class="freelancer-rating">
                                        <?php 
                                        $fullStars = floor($freelancer['rating']);
                                        $halfStar = ($freelancer['rating'] - $fullStars) >= 0.5;
                                        $emptyStars = 5 - $fullStars - ($halfStar ? 1 : 0);
                                        
                                        for ($i = 0; $i < $fullStars; $i++) {
                                            echo '<i class="fas fa-star"></i>';
                                        }
                                        if ($halfStar) {
                                            echo '<i class="fas fa-star-half-alt"></i>';
                                        }
                                        for ($i = 0; $i < $emptyStars; $i++) {
                                            echo '<i class="far fa-star"></i>';
                                        }
                                        ?>
                                        <span>(<?php echo number_format($freelancer['rating'], 1); ?>)</span>
                                    </div>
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
        </div>
    </section>

    <!-- Categories Section -->
    <section class="categories-section fade-in">
        <div class="container">
            <h2 class="section-title">Browse Categories</h2>
            <p class="section-subtitle">Find opportunities in your area of expertise</p>
            
            <div class="category-grid">
                <?php if (!empty($categories)): ?>
                    <?php foreach ($categories as $category): ?>
                        <a href="freelancers.php?category=<?php echo $category['category_id']; ?>" class="category-card fade-in">
                            <div class="category-img-container">
                                <img src="../Admin/uploads/<?php echo htmlspecialchars($category['image']); ?>" alt="<?php echo htmlspecialchars($category['name']); ?>" class="category-img">
                            </div>
                            <div class="category-content">
                                <h4 class="category-name"><?php echo htmlspecialchars($category['name']); ?></h4>
                                <p class="category-count"><?php echo $category['freelancer_count']; ?> Freelancers</p>
                            </div>
                        </a>
                    <?php endforeach; ?>
                <?php else: ?>
                    <p class="text-center w-100">No categories found.</p>
                <?php endif; ?>
            </div>
        </div>
    </section>

    <!-- Testimonials Section -->
    <section class="testimonials-section fade-in">
        <div class="container">
            <h2 class="section-title">Success Stories</h2>
            <p class="section-subtitle">What freelancers say about working with Freelio</p>
            
            <div class="testimonials-container">
                <?php if (!empty($testimonials)): ?>
                    <?php foreach ($testimonials as $testimonial): ?>
                        <div class="testimonial-card fade-in">
                            <div class="testimonial-text">
                                <?php echo htmlspecialchars($testimonial['content']); ?>
                            </div>
                            <div class="testimonial-author">
                                <img src="<?php echo !empty($testimonial['author_image']) ? htmlspecialchars($testimonial['author_image']) : '../src/default-profile.png'; ?>" alt="<?php echo htmlspecialchars($testimonial['author_name']); ?>" class="author-img">
                                <div class="author-info">
                                    <h4><?php echo htmlspecialchars($testimonial['author_name']); ?></h4>
                                    <p><?php echo htmlspecialchars($testimonial['author_title']); ?></p>
                                </div>
                            </div>
                        </div>
                    <?php endforeach; ?>
                <?php else: ?>
                    <div class="testimonial-card">
                        <div class="testimonial-text">
                            "Freelio has transformed my freelance career. The platform makes it easy to find quality clients and build lasting relationships."
                        </div>
                        <div class="testimonial-author">
                            <img src="../src/default-profile.png" alt="John Doe" class="author-img">
                            <div class="author-info">
                                <h4>John Doe</h4>
                                <p>Web Developer</p>
                            </div>
                        </div>
                    </div>
                    <div class="testimonial-card">
                        <div class="testimonial-text">
                            "I've doubled my income since joining Freelio. The payment protection gives me peace of mind when working with new clients."
                        </div>
                        <div class="testimonial-author">
                            <img src="../src/default-profile.png" alt="Jane Smith" class="author-img">
                            <div class="author-info">
                                <h4>Jane Smith</h4>
                                <p>Graphic Designer</p>
                            </div>
                        </div>
                    </div>
                    <div class="testimonial-card">
                        <div class="testimonial-text">
                            "The community and support on Freelio are unmatched. I've grown both my skills and my business through this platform."
                        </div>
                        <div class="testimonial-author">
                            <img src="../src/default-profile.png" alt="Alex Johnson" class="author-img">
                            <div class="author-info">
                                <h4>Alex Johnson</h4>
                                <p>Digital Marketer</p>
                            </div>
                        </div>
                    </div>
                <?php endif; ?>
            </div>
        </div>
    </section>

    <!-- CTA Section -->
    <section class="cta-section fade-in">
        <div class="container">
            <h2 class="section-title">Ready to Grow Your Business?</h2>
            <p class="section-subtitle">Take your freelance career to the next level with Freelio</p>
            <div class="d-flex gap-3 justify-content-center">
                <a href="create-gig.php" class="btn btn-custom">Create a New Gig</a>
                <a href="freelancers.php" class="btn btn-outline" style="color: var(--primary); border-color: var(--primary);">Browse Competitors</a>
            </div>
        </div>
    </section>

    <script src="https://cdn.jsdelivr.net/npm/bootstrap@5.3.0/dist/js/bootstrap.bundle.min.js"></script>
    <script>
        // Intersection Observer for scroll animations
        document.addEventListener('DOMContentLoaded', () => {
            const faders = document.querySelectorAll('.fade-in');

            const appearOptions = {
                threshold: 0.1,
                rootMargin: "0px 0px -50px 0px"
            };

            const appearOnScroll = new IntersectionObserver(function(entries, observer) {
                entries.forEach(entry => {
                    if (!entry.isIntersecting) return;
                    entry.target.classList.add('visible');
                    observer.unobserve(entry.target);
                    
                    // Start counter animation for stats section
                    if (entry.target.classList.contains('stats-section')) {
                        animateCounters();
                    }
                });
            }, appearOptions);

            faders.forEach(fader => {
                appearOnScroll.observe(fader);
            });

            // Smooth scrolling for anchor links
            document.querySelectorAll('a[href^="#"]').forEach(anchor => {
                anchor.addEventListener('click', function(e) {
                    e.preventDefault();
                    document.querySelector(this.getAttribute('href')).scrollIntoView({
                        behavior: 'smooth'
                    });
                });
            });

            // Counter animation function
            function animateCounters() {
                const counters = document.querySelectorAll('.stat-number');
                const speed = 200; // The lower the faster
                
                counters.forEach(counter => {
                    const target = +counter.getAttribute('data-count');
                    const count = +counter.innerText;
                    const increment = target / speed;
                    
                    if (count < target) {
                        counter.innerText = Math.ceil(count + increment);
                        setTimeout(animateCounters, 1);
                    } else {
                        counter.innerText = target;
                    }
                });
            }
        });
    </script>

    <?php include 'Component/footer.php'; ?>
</body>
</html>