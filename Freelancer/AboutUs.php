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
?>

<?php
// Include database connection if needed
require_once '../connection.php';
?>
<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>About Us | Freelio</title>
    <link rel="icon" type="image/png" sizes="720*720"  href="../src/logoo.png" />
    <link rel="stylesheet" href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/6.4.0/css/all.min.css">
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
        }
        
        body {
            font-family: 'Segoe UI', Tahoma, Geneva, Verdana, sans-serif;
            background-color: white;
            color: #333;
            margin: 0;
            padding: 0;
            line-height: 1.6;
        }
        
        /* About Section */
        .about-section {
            padding: 60px 20px;
            background-color: white;
            max-width: 1200px;
            margin: 0 auto;
        }
        
        .section-title {
            position: relative;
            display: inline-block;
            margin-bottom: 40px;
            text-align: center;
            width: 100%;
            font-size: 2.2rem;
            font-weight: 700;
            color: var(--primary);
        }
        
        .section-title::after {
            content: '';
            position: absolute;
            width: 60px;
            height: 3px;
            background: var(--accent);
            bottom: -10px;
            left: 50%;
            transform: translateX(-50%);
            border-radius: 2px;
        }
        
        .section-subtitle {
            text-align: center;
            max-width: 700px;
            margin: 0 auto 40px;
            color: #666;
            font-size: 1rem;
        }
        
        .about-content {
            display: flex;
            flex-wrap: wrap;
            gap: 30px;
            margin-bottom: 50px;
        }
        
        .about-text {
            flex: 1;
            min-width: 300px;
        }
        
        .about-image {
            flex: 1;
            min-width: 300px;
            border-radius: 10px;
            overflow: hidden;
            box-shadow: 0 5px 20px rgba(0, 0, 0, 0.08);
        }
        
        .about-image img {
            width: 100%;
            height: 100%;
            object-fit: cover;
            transition: transform 0.4s ease;
        }
        
        .about-image:hover img {
            transform: scale(1.03);
        }
        
        /* Mission/Vision Section */
        .mission-vision {
            background-color: var(--light-bg);
            padding: 50px 20px;
            border-radius: 10px;
            margin-bottom: 50px;
        }
        
        .mv-container {
            display: flex;
            flex-wrap: wrap;
            gap: 30px;
            max-width: 1200px;
            margin: 0 auto;
        }
        
        .mv-card {
            flex: 1;
            min-width: 280px;
            background: white;
            padding: 25px;
            border-radius: 8px;
            box-shadow: 0 4px 12px rgba(0, 0, 0, 0.05);
            transition: all 0.3s ease;
        }
        
        .mv-card:hover {
            transform: translateY(-5px);
            box-shadow: 0 8px 20px rgba(0, 0, 0, 0.1);
        }
        
        .mv-icon {
            font-size: 2rem;
            color: var(--primary);
            margin-bottom: 15px;
        }
        
        .mv-title {
            color: var(--primary);
            font-size: 1.3rem;
            margin-bottom: 12px;
            position: relative;
            display: inline-block;
        }
        
        .mv-title::after {
            content: '';
            position: absolute;
            width: 50%;
            height: 2px;
            background: var(--accent);
            bottom: -6px;
            left: 0;
            transition: width 0.3s ease;
        }
        
        .mv-card:hover .mv-title::after {
            width: 100%;
        }
        
        /* Team Section */
        .team-section {
            margin-bottom: 50px;
        }
        
        .team-grid {
            display: grid;
            grid-template-columns: repeat(auto-fill, minmax(240px, 1fr));
            gap: 25px;
            max-width: 1200px;
            margin: 0 auto;
        }
        
        .team-member {
            background: white;
            border-radius: 10px;
            overflow: hidden;
            box-shadow: 0 4px 12px rgba(0, 0, 0, 0.05);
            transition: all 0.3s ease;
        }
        
        .team-member:hover {
            transform: translateY(-8px);
            box-shadow: 0 12px 25px rgba(0, 0, 0, 0.1);
        }
        
        .member-image {
            height: 220px;
            overflow: hidden;
        }
        
        .member-image img {
            width: 100%;
            height: 100%;
            object-fit: cover;
            transition: transform 0.4s ease;
        }
        
        .team-member:hover .member-image img {
            transform: scale(1.05);
        }
        
        .member-info {
            padding: 20px;
            text-align: center;
        }
        
        .member-name {
            color: var(--primary);
            font-size: 1.2rem;
            margin-bottom: 5px;
        }
        
        .member-position {
            color: var(--gray);
            margin-bottom: 12px;
            font-weight: 500;
            font-size: 0.9rem;
        }
        
        .member-social {
            display: flex;
            justify-content: center;
            gap: 12px;
        }
        
        .member-social a {
            color: var(--primary);
            width: 32px;
            height: 32px;
            border-radius: 50%;
            display: flex;
            align-items: center;
            justify-content: center;
            background-color: rgba(9, 107, 104, 0.1);
            transition: all 0.3s ease;
            text-decoration: none;
            font-size: 0.9rem;
        }
        
        .member-social a:hover {
            background-color: var(--primary);
            color: white;
            transform: translateY(-3px);
        }
        
        /* Compact Stats Section */
        .stats-section {
            background-color: white;
            padding: 50px 20px;
            margin-bottom: 50px;
            border-radius: 10px;
            box-shadow: 0 5px 20px rgba(0, 0, 0, 0.05);
        }
        
        .stats-container {
            display: grid;
            grid-template-columns: repeat(auto-fit, minmax(160px, 1fr));
            gap: 20px;
            max-width: 800px;
            margin: 0 auto;
        }
        
        .stat-item {
            text-align: center;
            padding: 20px 15px;
            background: var(--light-bg);
            border-radius: 8px;
            transition: all 0.3s ease;
            border: 1px solid rgba(9, 107, 104, 0.1);
        }
        
        .stat-item:hover {
            transform: translateY(-5px);
            box-shadow: 0 8px 20px rgba(9, 107, 104, 0.1);
            background: white;
        }
        
        .stat-icon {
            font-size: 1.8rem;
            color: var(--primary);
            margin-bottom: 10px;
            opacity: 0.9;
        }
        
        .stat-number {
            font-size: 1.8rem;
            font-weight: 700;
            margin-bottom: 5px;
            color: var(--primary);
        }
        
        .stat-label {
            font-size: 0.9rem;
            color: var(--gray);
            font-weight: 500;
        }
        
        /* CTA Section */
        .cta-section {
            background-color: var(--light-bg);
            padding: 50px 20px;
            border-radius: 10px;
            text-align: center;
            max-width: 800px;
            margin: 0 auto;
        }
        
        .cta-title {
            color: var(--primary);
            font-size: 1.8rem;
            margin-bottom: 15px;
        }
        
        .cta-buttons {
            display: flex;
            justify-content: center;
            gap: 15px;
            flex-wrap: wrap;
            margin-top: 25px;
        }
        
        .btn-custom {
            background-color: var(--primary);
            color: white;
            transition: all 0.3s ease;
            padding: 12px 25px;
            border-radius: 6px;
            font-weight: 600;
            border: none;
            box-shadow: 0 4px 12px rgba(9, 107, 104, 0.2);
            text-decoration: none;
            display: inline-block;
        }
        
        .btn-custom:hover {
            background-color: var(--accent);
            transform: translateY(-3px);
            box-shadow: 0 6px 18px rgba(18, 153, 144, 0.3);
        }
        
        .btn-outline {
            background: transparent;
            border: 2px solid var(--primary);
            color: var(--primary);
            transition: all 0.3s ease;
            padding: 10px 22px;
            border-radius: 6px;
            font-weight: 600;
            text-decoration: none;
            display: inline-block;
        }
        
        .btn-outline:hover {
            border-color: var(--accent);
            color: var(--accent);
            transform: translateY(-3px);
            background-color: rgba(18, 153, 144, 0.05);
        }
        
        @media (max-width: 768px) {
            .section-title {
                font-size: 1.8rem;
            }
            
            .about-content, .mv-container {
                flex-direction: column;
            }
            
            .stats-container {
                grid-template-columns: 1fr 1fr;
            }
            
            .cta-buttons {
                flex-direction: column;
                align-items: center;
                gap: 12px;
            }
            
            .btn-custom, .btn-outline {
                width: 100%;
                max-width: 250px;
                text-align: center;
            }
        }
    </style>
</head>
<body>
    <?php include 'Component/header.php'; ?>
    <!-- About Section -->
    <section class="about-section">
        <h1 class="section-title">About Freelio</h1>
        <p class="section-subtitle">Connecting talented freelancers with clients who need their skills</p>
        
        <div class="about-content">
            <div class="about-text">
                <h2>Our Story</h2>
                <p>Founded in 2023, Freelio began as a small team of freelancers who recognized the challenges of finding quality work and reliable clients. We set out to create a platform that would make the process easier, more transparent, and more rewarding for both freelancers and clients.</p>
                
                <p>Today, Freelio has grown into a thriving community of thousands of talented professionals and businesses across dozens of categories. We're proud to have facilitated over 10,000 successful projects and helped freelancers earn millions collectively.</p>
                
                <p>What sets us apart is our commitment to quality and community. We carefully vet all freelancers to ensure top-notch talent, and we provide tools and resources to help both freelancers and clients succeed in their collaborations.</p>
            </div>
            
            <div class="about-image">
                <img src="../src/team.jpg" alt="Freelio team working together">
            </div>
        </div>
        
        <div class="mission-vision">
            <div class="mv-container">
                <div class="mv-card">
                    <div class="mv-icon">
                        <i class="fas fa-bullseye"></i>
                    </div>
                    <h3 class="mv-title">Our Mission</h3>
                    <p>To empower freelancers by connecting them with meaningful work opportunities while helping clients find the perfect talent for their projects. We believe in creating win-win relationships that benefit both parties.</p>
                </div>
                
                <div class="mv-card">
                    <div class="mv-icon">
                        <i class="fas fa-eye"></i>
                    </div>
                    <h3 class="mv-title">Our Vision</h3>
                    <p>To become the most trusted global platform for freelance work, where talent knows no boundaries and anyone can build their dream career on their own terms.</p>
                </div>
                
                <div class="mv-card">
                    <div class="mv-icon">
                        <i class="fas fa-heart"></i>
                    </div>
                    <h3 class="mv-title">Our Values</h3>
                    <p>Integrity, quality, community, and innovation guide everything we do. We're committed to fairness, transparency, and continuous improvement in our platform.</p>
                </div>
            </div>
        </div>
        
        <div class="team-section">
            <h2 class="section-title" style="font-size: 1.8rem; margin-bottom: 25px;">Meet Our Leadership Team</h2>
            
            <div class="team-grid">
                <div class="team-member">
                    <div class="member-image">
                        <img src="../src/aIMG_2413.jpg" alt="Sanjana Adithya">
                    </div>
                    <div class="member-info">
                        <h3 class="member-name">Sanjana Adithya</h3>
                        <p class="member-position">CEO & Founder</p>
                        <div class="member-social">
                            <a href="https://www.linkedin.com/in/sanjana-adithya/"><i class="fab fa-linkedin"></i></a>
                            <a href="https://x.com/sanjanaadithya"><i class="fab fa-x-twitter"></i></a>
                            <a href="https://github.com/sanjana-adithya"><i class="fab fa-github"></i></a>
                        </div>
                    </div>
                </div>
                
                <div class="team-member">
                    <div class="member-image">
                        <img src="images/team/cto.jpg" alt="Sarah Chen">
                    </div>
                    <div class="member-info">
                        <h3 class="member-name">Sarah Chen</h3>
                        <p class="member-position">CTO</p>
                        <div class="member-social">
                            <a href="#"><i class="fab fa-linkedin"></i></a>
                            <a href="#"><i class="fab fa-github"></i></a>
                        </div>
                    </div>
                </div>
                
                <div class="team-member">
                    <div class="member-image">
                        <img src="images/team/cmo.jpg" alt="Michael Rodriguez">
                    </div>
                    <div class="member-info">
                        <h3 class="member-name">Michael Rodriguez</h3>
                        <p class="member-position">CMO</p>
                        <div class="member-social">
                            <a href="#"><i class="fab fa-linkedin"></i></a>
                            <a href="#"><i class="fab fa-instagram"></i></a>
                        </div>
                    </div>
                </div>
                
                <div class="team-member">
                    <div class="member-image">
                        <img src="images/team/cso.jpg" alt="Priya Patel">
                    </div>
                    <div class="member-info">
                        <h3 class="member-name">Priya Patel</h3>
                        <p class="member-position">CSO</p>
                        <div class="member-social">
                            <a href="#"><i class="fab fa-linkedin"></i></a>
                            <a href="#"><i class="fab fa-twitter"></i></a>
                        </div>
                    </div>
                </div>
            </div>
        </div>
        
        <!-- Compact Stats Section -->
        <div class="stats-section">
            <div class="stats-container">
                <div class="stat-item">
                    <div class="stat-icon">
                        <i class="fas fa-project-diagram"></i>
                    </div>
                    <div class="stat-number">10K+</div>
                    <div class="stat-label">Projects</div>
                </div>
                
                <div class="stat-item">
                    <div class="stat-icon">
                        <i class="fas fa-users"></i>
                    </div>
                    <div class="stat-number">5K+</div>
                    <div class="stat-label">Freelancers</div>
                </div>
                
                <div class="stat-item">
                    <div class="stat-icon">
                        <i class="fas fa-tags"></i>
                    </div>
                    <div class="stat-number">50+</div>
                    <div class="stat-label">Categories</div>
                </div>
                
                <div class="stat-item">
                    <div class="stat-icon">
                        <i class="fas fa-smile"></i>
                    </div>
                    <div class="stat-number">98%</div>
                    <div class="stat-label">Satisfaction</div>
                </div>
            </div>
        </div>
        
        <div class="cta-section">
            <h2 class="cta-title">Ready to get started?</h2>
            <p>Join our growing community of talented freelancers and clients today.</p>
            <div class="cta-buttons">
                <a href="Freelancer/login.php" class="btn-custom">Sign Up as Freelancer</a>
                <a href="register.php" class="btn-outline">Hire a Freelancer</a>
            </div>
        </div>
    </section>

    <script>
        // Simple animation for team members
        document.addEventListener('DOMContentLoaded', function() {
            const teamMembers = document.querySelectorAll('.team-member');
            
            teamMembers.forEach((member, index) => {
                member.style.opacity = '0';
                member.style.transform = 'translateY(20px)';
                member.style.transition = `all 0.5s ease ${index * 0.1}s`;
                
                setTimeout(() => {
                    member.style.opacity = '1';
                    member.style.transform = 'translateY(0)';
                }, 100);
            });
            
            // Animate stats when they come into view
            const statItems = document.querySelectorAll('.stat-item');
            const observer = new IntersectionObserver((entries) => {
                entries.forEach((entry, index) => {
                    if (entry.isIntersecting) {
                        setTimeout(() => {
                            entry.target.style.opacity = '1';
                            entry.target.style.transform = 'translateY(0)';
                        }, index * 100);
                    }
                });
            }, { threshold: 0.1 });
            
            statItems.forEach(item => {
                item.style.opacity = '0';
                item.style.transform = 'translateY(20px)';
                item.style.transition = 'all 0.6s ease';
                observer.observe(item);
            });
        });
    </script>
    <?php include 'Component/footer.php'; ?>
</body>
</html>