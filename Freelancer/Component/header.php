<?php
// Start session if not already started
if (session_status() === PHP_SESSION_NONE) {
    session_start();
}

// Database connection with improved error handling
require_once('../connection.php');

// Get categories for dropdowns (using existing connection)
$categories_query = "SELECT * FROM categories";
$categories_result = mysqli_query($conp, $categories_query);
if (!$categories_result) {
    error_log("Categories query failed: " . mysqli_error($conp));
}

// Get unread messages count (prepared statement)
$unread_count = 0;
if (isset($_SESSION['user']['user_id'])) {
    $message_query = "SELECT COUNT(*) as unread_count FROM messages 
                     WHERE receiver_id = ? AND message_status = 'unread'";
    $stmt = mysqli_prepare($conp, $message_query);
    if ($stmt) {
        mysqli_stmt_bind_param($stmt, 'i', $_SESSION['user']['user_id']);
        mysqli_stmt_execute($stmt);
        $message_result = mysqli_stmt_get_result($stmt);
        if ($message_result && $row = mysqli_fetch_assoc($message_result)) {
            $unread_count = $row['unread_count'];
        }
        mysqli_stmt_close($stmt);
    }
}
?>
<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Freelio</title>
    <link href="https://cdn.jsdelivr.net/npm/bootstrap@5.3.0/dist/css/bootstrap.min.css" rel="stylesheet">
    <script src="https://cdn.tailwindcss.com"></script>
    <script src="https://kit.fontawesome.com/2d4cb77b3b.js" crossorigin="anonymous"></script>
    <style>
                :root {
            --primary: #096B68;
            --accent: #129990;
            --light-bg: #FFFBDE;
            --soft-cyan: #90D1CA;
            --glow: #129990;
        }
        body {
            font-family: 'Segoe UI', Tahoma, Geneva, Verdana, sans-serif;
            background-color: white;
            color: #333;
        }
        /* Enhanced Button Styles */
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
            box-shadow: 0 4px 15px rgba(9, 107, 104, 0.3);
            z-index: 1;
        }
        .btn-custom:hover {
            background-color: var(--accent);
            transform: translateY(-3px);
            box-shadow: 0 8px 20px rgba(18, 153, 144, 0.4);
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

        /* Outline Button Styles */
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
        }

        .btn-outline:hover {
            border-color: var(--accent);
            color: var(--accent);
            transform: translateY(-3px);
            box-shadow: 0 6px 12px rgba(9, 107, 104, 0.1);
            background-color: rgba(18, 153, 144, 0.05);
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

        /* Pulse Animation */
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

        /* Nav Actions Container */
        .nav-actions {
            display: flex;
            align-items: center;
            gap: 15px;
        }

        .nav-actions a:not(.btn) {
            color: var(--primary);
            font-weight: 600;
            padding: 8px 12px;
            border-radius: 6px;
            transition: all 0.3s ease;
            position: relative;
        }

        .nav-actions a:not(.btn):hover {
            background-color: rgba(9, 107, 104, 0.1);
            transform: translateY(-2px);
        }

        .nav-actions a:not(.btn)::after {
            content: '';
            position: absolute;
            width: 0;
            height: 2px;
            bottom: 0;
            left: 0;
            background-color: var(--accent);
            transition: width 0.3s ease;
        }

        .nav-actions a:not(.btn):hover::after {
            width: 100%;
        }

        /* Navbar Styles */
        .navbar {
            display: flex;
            justify-content: space-between;
            align-items: center;
            background-color: white;
            padding: 10px 40px;
            box-shadow: 0 2px 5px rgba(0, 0, 0, 0.1);
            position: sticky;
            top: 0;
            z-index: 1000;
        }

        .navbar .logo img {
            width: 74px;
            height: 74px;
            transition: transform 0.3s ease;
        }

        .navbar .logo:hover img {
            transform: scale(1.05);
        }

        .nav-links {
            position: absolute;
            left: 50%;
            transform: translateX(-50%);
            display: flex;
            gap: 40px; 
        }

        .nav-links a {
            text-decoration: none;
            color: #333;
            font-weight: 500;
            transition: all 0.3s ease;
            position: relative;
            padding: 5px 0;
        }

        .nav-links a:hover {
            color: var(--primary);
        }

        .nav-links a::after {
            content: '';
            position: absolute;
            width: 0;
            height: 2px;
            bottom: 0;
            left: 0;
            background-color: var(--primary);
            transition: width 0.3s ease;
        }

        .nav-links a:hover::after {
            width: 100%;
        }

        /* Dropdown Styles */
        .dropdown {
            position: relative;
            display: inline-block;
        }

        .dropdown-content {
            display: none;
            position: absolute;
            /* max-height: 400px;
            overflow-y: auto; */
            background-color: white;
            min-width: 200px;
            box-shadow: 0px 8px 16px 0px rgba(0,0,0,0.2);
            z-index: 1;
            border-radius: 8px;
            padding: 10px 0;
            margin-top: 5px;
        }

        .dropdown-content a {
            color: #333;
            padding: 10px 20px;
            text-decoration: none;
            display: block;
            transition: all 0.3s ease;
        }

        .dropdown-content a:hover {
            background-color: rgba(9, 107, 104, 0.1);
            color: var(--primary);
            padding-left: 25px;
        }

        .dropdown:hover .dropdown-content {
            display: block;
        }

        .dropdown-toggle {
            cursor: pointer;
            display: flex;
            align-items: center;
            gap: 5px;
        }

        .dropdown-toggle::after {
            font-family: 'Font Awesome 6 Free';
            font-weight: 900;
            font-size: 12px;
            transition: transform 0.3s ease;
        }

        .dropdown:hover .dropdown-toggle::after {
            transform: rotate(180deg);
        }

        /* User Profile Dropdown */
        .user-dropdown {
            position: relative;
        }

        .user-avatar {
            width: 40px;
            height: 40px;
            border-radius: 50%;
            object-fit: cover;
            border: 2px solid var(--soft-cyan);
            transition: all 0.3s ease;
            cursor: pointer;
        }

        .user-avatar:hover {
            transform: scale(1.1);
            border-color: var(--accent);
            box-shadow: 0 0 0 3px rgba(18, 153, 144, 0.2);
        }

        .user-dropdown-content {
            display: none;
            position: absolute;
            right: 0;
            background-color: white;
            min-width: 220px;
            box-shadow: 0px 8px 16px 0px rgba(0,0,0,0.2);
            z-index: 1;
            border-radius: 8px;
            padding: 15px 0;
            margin-top: 10px;
        }

        .user-dropdown:hover .user-dropdown-content {
            display: block;
        }

        .user-info {
            display: flex;
            align-items: center;
            padding: 0 15px 10px;
            border-bottom: 1px solid #eee;
            margin-bottom: 10px;
        }

        .user-info img {
            width: 50px;
            height: 50px;
            border-radius: 50%;
            object-fit: cover;
            margin-right: 10px;
            border: 2px solid var(--soft-cyan);
        }

        .user-name {
            font-weight: 600;
            color: var(--primary);
            margin-bottom: 3px;
        }

        .user-email {
            font-size: 12px;
            color: #777;
        }

        .user-dropdown-content a {
            color: #555;
            padding: 10px 20px;
            text-decoration: none;
            display: flex;
            align-items: center;
            gap: 10px;
            transition: all 0.3s ease;
        }

        .user-dropdown-content a i {
            width: 20px;
            text-align: center;
            color: var(--primary);
        }

        .user-dropdown-content a:hover {
            background-color: rgba(9, 107, 104, 0.1);
            color: var(--primary);
            padding-left: 25px;
        }

        .user-dropdown-content .logout {
            color: #e74c3c;
            border-top: 1px solid #eee;
            margin-top: 5px;
            padding-top: 10px;
        }

        .user-dropdown-content .logout i {
            color: #e74c3c;
        }

        .user-dropdown-content .logout:hover {
            background-color: rgba(231, 76, 60, 0.1);
        }

        /* Notification Badge */
        .notification-badge {
            animation: pulse 1.5s infinite;
            position: absolute;
            top: -5px;
            right: -5px;
            background-color: #e74c3c;
            color: white;
            border-radius: 50%;
            width: 18px;
            height: 18px;
            display: flex;
            align-items: center;
            justify-content: center;
            font-size: 10px;
            font-weight: bold;
        }
                @keyframes pulse {
            0% { transform: scale(1); }
            50% { transform: scale(1.2); }
            100% { transform: scale(1); }
        }

        /* Mobile Menu Styles */
        .mobile-menu-btn {
            display: none;
            background: none;
            border: none;
            font-size: 24px;
            color: var(--primary);
            cursor: pointer;
            z-index: 1001;
        }

        .mobile-nav {
            display: none;
            position: fixed;
            top: 0;
            left: 0;
            width: 100%;
            height: 100%;
            background-color: white;
            z-index: 1000;
            padding: 80px 20px 20px;
            overflow-y: auto;
            transform: translateX(100%);
            transition: transform 0.3s ease;
        }

        .mobile-nav.active {
            transform: translateX(0);
        }

        .mobile-nav-links {
            display: flex;
            flex-direction: column;
            gap: 20px;
        }

        .mobile-nav-links a {
            color: #333;
            font-size: 18px;
            text-decoration: none;
            padding: 10px 0;
            border-bottom: 1px solid #eee;
            position: relative;
        }

        .mobile-dropdown-content {
            display: none;
            padding-left: 20px;
            margin-top: 10px;
        }

        .mobile-dropdown-content a {
            font-size: 16px;
            padding: 8px 0;
        }

        .mobile-dropdown.active .mobile-dropdown-content {
            display: block;
        }

        .mobile-nav-actions {
            margin-top: 30px;
            display: flex;
            flex-direction: column;
            gap: 15px;
        }

        .mobile-user-info {
            display: flex;
            align-items: center;
            padding: 15px 0;
            border-bottom: 1px solid #eee;
            margin-bottom: 15px;
        }

        .mobile-user-info img {
            width: 60px;
            height: 60px;
            border-radius: 50%;
            object-fit: cover;
            margin-right: 15px;
            border: 2px solid var(--soft-cyan);
        }

        .mobile-user-menu a {
            display: flex;
            align-items: center;
            gap: 10px;
            padding: 12px 0;
        }

        .mobile-user-menu a i {
            width: 24px;
            text-align: center;
            color: var(--primary);
        }

        .mobile-user-menu .logout {
            color: #e74c3c;
            border-top: 1px solid #eee;
            margin-top: 10px;
            padding-top: 15px;
        }

        .mobile-user-menu .logout i {
            color: #e74c3c;
        }

        /* Responsive Styles */
        @media (max-width: 1200px) {
            .nav-links {
                gap: 30px;
            }
        }

        @media (max-width: 992px) {
            .nav-links {
                gap: 20px;
            }
            
            .nav-actions {
                gap: 10px;
            }
            
            .btn-custom, .btn-outline {
                padding: 10px 20px;
                font-size: 14px;
            }
        }

        @media (max-width: 768px) {
            .navbar {
                padding: 10px 20px;
            }
            
            .nav-links, .nav-actions {
                display: none;
            }
            
            .mobile-menu-btn {
                display: block;
            }
            
            .mobile-nav {
                display: block;
            }
            
            .navbar .logo img {
                width: 60px;
                height: 60px;
            }
        }

        @media (max-width: 576px) {
            .navbar {
                padding: 10px 15px;
            }
            
            .navbar .logo img {
                width: 50px;
                height: 50px;
            }
        }

    </style>
    <link rel="stylesheet" href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/6.0.0/css/all.min.css">
</head>

<body>
    <!-- Navbar -->
    <nav class="navbar">
        <!-- Logo -->
        <a class="navbar-brand fw-bold" href="main.php" style="color: var(--primary);">
            <img src="../src/logo.png" alt="Logo" width="74px" height="74px" class="me-2">
        </a>

        <!-- Centered navigation links - Desktop -->
        <div class="nav-links">
            <!-- Categories Dropdown -->
            <div class="dropdown">
                <div class="dropdown-toggle">
                    <a href="categories.php">Categories</a>
                </div>
                <div class="dropdown-content">
                    <?php if ($categories_result && mysqli_num_rows($categories_result) > 0) : ?>
                        <?php while($row = mysqli_fetch_assoc($categories_result)) : ?>
                            <a href="show_categories.php?category=<?= $row['category_id'] ?>">
                                <?= htmlspecialchars($row['name']) ?>
                            </a>
                        <?php endwhile; ?>
                        <?php mysqli_data_seek($categories_result, 0); // Reset for mobile ?>
                    <?php else : ?>
                        <a href="#">No categories available</a>
                    <?php endif; ?>
                </div>
            </div>
            
            <a href="my_gigs.php">My Gigs</a>
            <a href="projects.php">Projects</a>
            <a href="messages.php">Messages 
                <?php if ($unread_count > 0): ?>
                    <span class="notification-badge"><?= $unread_count ?></span>
                <?php endif; ?>
            </a>
            <a href="AboutUs.php">About Us</a>
        </div>

        <!-- Right-side buttons - Desktop -->
        <div class="nav-actions">
            <a href="dashboard.php" class="text-decoration-none">Dashboard</a>
            
            <!-- User Dropdown -->
            <div class="user-dropdown">
                <div class="dropdown-toggle">
                    <?php if (isset($_SESSION['user'])) : ?>
                        <?php if (!empty($_SESSION['user']['profile_pic'])) : ?>
                            <img src="<?= htmlspecialchars($_SESSION['user']['profile_pic']) ?>" alt="User Avatar" class="user-avatar">
                        <?php else : ?>
                            <div class="user-avatar" style="background-color: var(--primary); color: white; display: flex; align-items: center; justify-content: center;">
                                <?= strtoupper(substr($_SESSION['user']['name'], 0, 1)) ?>
                            </div>
                        <?php endif; ?>
                    <?php else : ?>
                        <img src="../src/default-profile.png" alt="User Avatar" class="user-avatar">
                    <?php endif; ?>
                </div>
                <div class="user-dropdown-content">
                    <?php if (isset($_SESSION['user'])) : ?>
                        <div class="user-info">
                            <?php if (!empty($_SESSION['user']['profile_pic'])) : ?>
                                <img src="<?= htmlspecialchars($_SESSION['user']['profile_pic']) ?>" alt="User Avatar">
                            <?php else : ?>
                                <div style="width: 50px; height: 50px; border-radius: 50%; background-color: var(--primary); color: white; display: flex; align-items: center; justify-content: center; margin-right: 10px; border: 2px solid var(--soft-cyan);">
                                    <?= strtoupper(substr($_SESSION['user']['name'], 0, 1)) ?>
                                </div>
                            <?php endif; ?>
                            <div>
                                <div class="user-name"><?= htmlspecialchars($_SESSION['user']['name']) ?></div>
                                <div class="user-email"><?= htmlspecialchars($_SESSION['user']['email']) ?></div>
                            </div>
                        </div>
                        <a href="profile.php"><i class="fas fa-user"></i> My Profile</a>
                        <a href="settings.php"><i class="fas fa-cog"></i> Settings</a>
                        <a href="my-projects.php"><i class="fas fa-briefcase"></i> My Projects</a>
                        <a href="wallet.php"><i class="fas fa-wallet"></i> Wallet</a>
                        <a href="logout.php" class="logout"><i class="fas fa-sign-out-alt"></i> Logout</a>
                    <?php else : ?>
                        <div class="user-info">
                            <img src="../src/default-profile.png" alt="User Avatar">
                            <div>
                                <div class="user-name">Guest User</div>
                                <div class="user-email">guest@example.com</div>
                            </div>
                        </div>
                        <a href="../Freelancer/login.php"><i class="fas fa-sign-in-alt"></i> Login</a>
                        <a href="../Freelancer/freelanceregister.php"><i class="fas fa-user-plus"></i> Register</a>
                    <?php endif; ?>
                </div>
            </div>
        </div>

        <!-- Mobile Menu Button -->
        <button class="mobile-menu-btn" id="mobileMenuBtn">
            <i class="fas fa-bars"></i>
        </button>

        <!-- Mobile Navigation -->
        <div class="mobile-nav" id="mobileNav">
            <?php if (isset($_SESSION['user'])) : ?>
                <div class="mobile-user-info">
                    <?php if (!empty($_SESSION['user']['profile_pic'])) : ?>
                        <img src="<?= htmlspecialchars($_SESSION['user']['profile_pic']) ?>" alt="User Avatar">
                    <?php else : ?>
                        <div style="width: 60px; height: 60px; border-radius: 50%; background-color: var(--primary); color: white; display: flex; align-items: center; justify-content: center; margin-right: 15px; border: 2px solid var(--soft-cyan);">
                            <?= strtoupper(substr($_SESSION['user']['name'], 0, 1)) ?>
                        </div>
                    <?php endif; ?>
                    <div>
                        <div class="user-name"><?= htmlspecialchars($_SESSION['user']['name']) ?></div>
                        <div class="user-email"><?= htmlspecialchars($_SESSION['user']['email']) ?></div>
                    </div>
                </div>
            <?php else : ?>
                <div class="mobile-user-info">
                    <img src="../src/default-profile.png" alt="User Avatar">
                    <div>
                        <div class="user-name">Guest User</div>
                        <div class="user-email">guest@example.com</div>
                    </div>
                </div>
            <?php endif; ?>

            <div class="mobile-nav-links">
                <!-- Categories Dropdown Mobile -->
                <div class="mobile-dropdown" id="mobileCategoriesDropdown">
                    <div class="dropdown-toggle" onclick="toggleMobileDropdown('mobileCategoriesDropdown')">
                        <a href="categories.php">Categories <i class="fas fa-chevron-down"></i></a>
                    </div>
                    <div class="mobile-dropdown-content">
                        <?php if ($categories_result && mysqli_num_rows($categories_result) > 0) : ?>
                            <?php while($row = mysqli_fetch_assoc($categories_result)) : ?>
                                <a href="show_categories.php?category=<?= $row['category_id'] ?>">
                                    <?= htmlspecialchars($row['name']) ?>
                                </a>
                            <?php endwhile; ?>
                        <?php else : ?>
                            <a href="#">No categories available</a>
                        <?php endif; ?>
                    </div>
                </div>
                
                <a href="my_gigs.php">My Gigs</a>
                <a href="projects.php">Projects</a>
                <a href="messages.php">Messages 
                    <?php if ($unread_count > 0): ?>
                        <span class="notification-badge"><?= $unread_count ?></span>
                    <?php endif; ?>
                </a>
                <a href="AboutUs.php">About Us</a>
                <a href="dashboard.php">Dashboard</a>
            </div>

            <div class="mobile-user-menu">
                <?php if (isset($_SESSION['user'])) : ?>
                    <a href="profile.php"><i class="fas fa-user"></i> My Profile</a>
                    <a href="settings.php"><i class="fas fa-cog"></i> Settings</a>
                    <a href="my-projects.php"><i class="fas fa-briefcase"></i> My Projects</a>
                    <a href="wallet.php"><i class="fas fa-wallet"></i> Wallet</a>
                    <a href="logout.php" class="logout"><i class="fas fa-sign-out-alt"></i> Logout</a>
                <?php else : ?>
                    <a href="../Freelancer/login.php"><i class="fas fa-sign-in-alt"></i> Login</a>
                    <a href="../Freelancer/freelanceregister.php"><i class="fas fa-user-plus"></i> Register</a>
                <?php endif; ?>
            </div>
        </div>
    </nav>

    <script>
        // Mobile menu functionality
        const mobileMenuBtn = document.getElementById('mobileMenuBtn');
        const mobileNav = document.getElementById('mobileNav');
        
        mobileMenuBtn.addEventListener('click', function() {
            mobileNav.classList.toggle('active');
            const icon = mobileMenuBtn.querySelector('i');
            if (mobileNav.classList.contains('active')) {
                icon.classList.remove('fa-bars');
                icon.classList.add('fa-times');
            } else {
                icon.classList.remove('fa-times');
                icon.classList.add('fa-bars');
            }
        });
        
        function toggleMobileDropdown(dropdownId) {
            const dropdown = document.getElementById(dropdownId);
            dropdown.classList.toggle('active');
            
            const icon = dropdown.querySelector('.dropdown-toggle i');
            if (dropdown.classList.contains('active')) {
                icon.classList.remove('fa-chevron-down');
                icon.classList.add('fa-chevron-up');
            } else {
                icon.classList.remove('fa-chevron-up');
                icon.classList.add('fa-chevron-down');
            }
        }
        
        // Close mobile menu when clicking on a link
        const mobileLinks = document.querySelectorAll('.mobile-nav-links a, .mobile-user-menu a');
        mobileLinks.forEach(link => {
            link.addEventListener('click', function() {
                if (!this.parentElement.classList.contains('mobile-dropdown-content')) {
                    mobileNav.classList.remove('active');
                    mobileMenuBtn.querySelector('i').classList.remove('fa-times');
                    mobileMenuBtn.querySelector('i').classList.add('fa-bars');
                }
            });
        });
    </script>
</body>
</html>