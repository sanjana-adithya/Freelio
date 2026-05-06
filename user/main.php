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

// Fetch Categories with freelancer counts
$categories = [];
$sqlCategories = "SELECT c.*, COUNT(f.freelancers_id) as freelancer_count 
                  FROM categories c
                  LEFT JOIN freelancers f ON c.category_id = f.category_id AND f.status = 'active'
                  GROUP BY c.category_id";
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
            font-size: 3rem;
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
        }

        /* Freelancer Section Styles (unchanged) */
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

        .freelancer-card .view-btn {
            color: var(--primary);
            font-weight: 600;
            text-decoration: none;
            font-size: 0.9rem;
            transition: all 0.3s ease;
            display: block;
            margin-top: 20px;
            text-align: center;
        }

        .freelancer-card .view-btn:hover {
            color: var(--accent);
            text-decoration: underline;
        }

        /* Enhanced Category Section
        .category-section {
            background-color: var(--light-bg);
            padding: 100px 0;
            position: relative;
            overflow: hidden;
        }

        .category-section::before {
            content: '';
            position: absolute;
            top: -50%;
            left: -50%;
            width: 200%;
            height: 200%;
            background: radial-gradient(circle, rgba(144, 209, 202, 0.1) 0%, rgba(255, 255, 255, 0) 70%);
            z-index: 0;
            pointer-events: none;
        }

        .category-grid {
            display: grid;
            grid-template-columns: repeat(auto-fill, minmax(280px, 1fr));
            gap: 30px;
            margin-top: 50px;
            position: relative;
            z-index: 1;
        }

        .category-card {
            position: relative;
            border-radius: 16px;
            overflow: hidden;
            box-shadow: 0 15px 30px rgba(9, 107, 104, 0.1);
            transition: all 0.6s cubic-bezier(0.16, 1, 0.3, 1);
            transform-style: preserve-3d;
            perspective: 1000px;
            background: white;
            text-decoration: none;
            color: var(--text-dark);
            height: 350px;
            display: flex;
            flex-direction: column;
        }

        .category-card::before {
            content: '';
            position: absolute;
            top: 0;
            left: 0;
            width: 100%;
            height: 100%;
            background: linear-gradient(135deg, var(--primary) 0%, var(--accent) 100%);
            opacity: 0;
            transition: opacity 0.6s ease;
            z-index: 2;
        }

        .category-card:hover {
            transform: translateY(-15px) scale(1.02);
            box-shadow: 0 25px 50px rgba(9, 107, 104, 0.2);
        }

        .category-card:hover::before {
            opacity: 0.9;
        }

        .category-card .card-header {
            padding: 40px 20px 20px;
            text-align: center;
            position: relative;
            z-index: 3;
            flex: 1;
            display: flex;
            flex-direction: column;
            align-items: center;
            justify-content: center;
        }

        .category-card .icon-container {
            width: 100px;
            height: 100px;
            margin: 0 auto 25px;
            display: flex;
            align-items: center;
            justify-content: center;
            background: linear-gradient(135deg, rgba(144, 209, 202, 0.2) 0%, rgba(9, 107, 104, 0.1) 100%);
            border-radius: 50%;
            transition: all 0.6s ease;
            position: relative;
            overflow: hidden;
        }

        .category-card .icon-container::before {
            content: '';
            position: absolute;
            width: 100%;
            height: 100%;
            background: linear-gradient(135deg, rgba(255, 255, 255, 0.2) 0%, rgba(255, 255, 255, 0) 100%);
            border-radius: 50%;
            transform: scale(0);
            transition: transform 0.6s ease;
        }

        .category-card:hover .icon-container {
            transform: scale(1.1) rotate(5deg);
            background: rgba(255, 255, 255, 0.2);
        }

        .category-card:hover .icon-container::before {
            transform: scale(1);
        }

        .category-card img {
            width: 50px;
            height: 50px;
            object-fit: contain;
            transition: all 0.6s ease;
            filter: brightness(0) saturate(100%) invert(32%) sepia(25%) saturate(1203%) hue-rotate(141deg) brightness(92%) contrast(91%);
        }

        .category-card:hover img {
            transform: scale(1.1);
            filter: brightness(0) invert(1);
        }

        .category-card h4 {
            font-size: 1.5rem;
            font-weight: 700;
            color: var(--primary);
            margin-bottom: 15px;
            transition: all 0.6s ease;
            position: relative;
        }

        .category-card h4::after {
            content: '';
            position: absolute;
            bottom: -10px;
            left: 50%;
            transform: translateX(-50%);
            width: 40px;
            height: 3px;
            background: var(--accent);
            transition: all 0.6s ease;
        }

        .category-card:hover h4 {
            color: white;
            transform: translateY(5px);
        }

        .category-card:hover h4::after {
            width: 80px;
            background: white;
        }

        .category-card .count {
            font-size: 0.9rem;
            color: var(--primary);
            background-color: rgba(144, 209, 202, 0.3);
            padding: 8px 20px;
            border-radius: 25px;
            display: inline-block;
            margin-bottom: 15px;
            transition: all 0.6s ease;
            font-weight: 600;
            backdrop-filter: blur(5px);
        }

        .category-card:hover .count {
            background-color: rgba(255, 255, 255, 0.3);
            color: white;
            transform: translateY(5px);
        }

        .category-card .view-btn {
            position: absolute;
            bottom: 30px;
            left: 50%;
            transform: translateX(-50%);
            color: var(--primary);
            font-weight: 600;
            text-decoration: none;
            font-size: 0.9rem;
            transition: all 0.6s ease;
            opacity: 0;
            z-index: 3;
            padding: 10px 25px;
            border: 2px solid var(--primary);
            border-radius: 30px;
            background: white;
        }

        .category-card:hover .view-btn {
            opacity: 1;
            transform: translateX(-50%) translateY(0);
        }

        .category-card .view-btn:hover {
            background: var(--primary);
            color: white;
            border-color: white;
        }


        

        /* Floating particles effect */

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

.fade-in {
    opacity: 0;
    transform: translateY(20px);
    transition: opacity 0.8s ease-out, transform 0.8s ease-out;
}

.fade-in.visible {
    opacity: 1;
    transform: translateY(0);
}

/* Responsive adjustments */
@media (max-width: 768px) {
    .category-grid {
        grid-template-columns: 1fr;
    }
}

        .category-card .particle {
            position: absolute;
            background: rgba(255, 255, 255, 0.6);
            border-radius: 50%;
            pointer-events: none;
            z-index: 1;
            opacity: 0;
            transition: opacity 0.6s ease;
        }

        .category-card:hover .particle {
            opacity: 1;
        }

        /* Glow effect */
        .category-card .glow {
            position: absolute;
            width: 100%;
            height: 100%;
            top: 0;
            left: 0;
            background: radial-gradient(circle at center, rgba(18, 153, 144, 0.4) 0%, rgba(255, 255, 255, 0) 70%);
            opacity: 0;
            transition: opacity 0.6s ease;
            z-index: 1;
        } */

        .category-card:hover .glow {
            opacity: 1;
        }

        /* Responsive adjustments */
        @media (max-width: 1200px) {
            .category-grid {
                grid-template-columns: repeat(auto-fill, minmax(250px, 1fr));
            }
        }

        @media (max-width: 992px) {
            .category-card {
                height: 320px;
            }
        }

        @media (max-width: 768px) {
            .category-grid {
                grid-template-columns: repeat(auto-fill, minmax(220px, 1fr));
                gap: 20px;
            }
            
            .category-card {
                height: 300px;
            }
            
            .category-card h4 {
                font-size: 1.3rem;
            }
        }

        @media (max-width: 576px) {
            .category-grid {
                grid-template-columns: 1fr;
            }
            
            .category-card {
                height: 280px;
                max-width: 350px;
                margin: 0 auto;
            }
        }

        /* Animation for particles */
        @keyframes float {
            0% {
                transform: translateY(0) rotate(0deg);
            }
            50% {
                transform: translateY(-20px) rotate(180deg);
            }
            100% {
                transform: translateY(0) rotate(360deg);
            }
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
            .freelancer-grid {
                grid-template-columns: repeat(auto-fit, minmax(250px, 1fr));
            }
        }
        @media (max-width: 576px) {
            .freelancer-grid {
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

                heroOverlay.style.setProperty('--mouse-x', `${x}px`);
                heroOverlay.style.setProperty('--mouse-y', `${y}px`);
            });

            // Add mouse tracking to category cards
            const categoryCards = document.querySelectorAll('.category-card');
            
            categoryCards.forEach(card => {
                card.addEventListener('mousemove', (e) => {
                    const rect = card.getBoundingClientRect();
                    const x = e.clientX - rect.left;
                    const y = e.clientY - rect.top;
                    
                    const centerX = rect.width / 2;
                    const centerY = rect.height / 2;
                    
                    const angleX = (y - centerY) / 20;
                    const angleY = (centerX - x) / 20;
                    
                    card.style.transform = `translateY(-15px) scale(1.02) rotateX(${angleX}deg) rotateY(${angleY}deg)`;
                    
                    // Update glow position
                    const glow = card.querySelector('.glow');
                    if (glow) {
                        glow.style.background = `radial-gradient(circle at ${x}px ${y}px, rgba(18, 153, 144, 0.4) 0%, rgba(255, 255, 255, 0) 70%)`;
                    }
                });
                
                card.addEventListener('mouseleave', () => {
                    card.style.transform = 'translateY(-15px) scale(1.02)';
                });
            });
        });
    </script>

    <?php include 'Component/footer.php'; ?>
</body>
</html>