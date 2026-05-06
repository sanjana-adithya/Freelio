<?php
include('../connection.php');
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

// Function to highlight search terms in results
function highlightKeywords($text, $keywords) {
    if (empty($keywords)) return htmlspecialchars($text);
    
    $keywords = preg_split('/\s+/', $keywords);
    $keywords = array_map('preg_quote', $keywords);
    $pattern = "/(" . implode('|', $keywords) . ")/i";
    
    return preg_replace_callback($pattern, function($matches) {
        return'<span class="highlight">' . htmlspecialchars($matches[0]) . '</span>';
    }, htmlspecialchars($text)); 
}

// Initialize variables
$searchTerm = isset($_GET['search']) ? trim($_GET['search']) : "";
$categoryFilter = isset($_GET['category']) ? $_GET['category'] : "";
$resultsCount = 0;

// Build the query
$query = "SELECT f.*, c.name as category_name 
          FROM freelancers f 
          JOIN categories c ON f.category_id = c.category_id 
          WHERE f.status = 'active'";

// Add search conditions
if (!empty($searchTerm)) {
    $searchTerm = mysqli_real_escape_string($conp, $searchTerm);
    $query .= " AND (f.name LIKE '%$searchTerm%' OR f.bio LIKE '%$searchTerm%')";
}

if (!empty($categoryFilter) && is_numeric($categoryFilter)) {
    $categoryFilter = mysqli_real_escape_string($conp, $categoryFilter);
    $query .= " AND c.category_id = '$categoryFilter'";
}

$result = mysqli_query($conp, $query);
$resultsCount = $result ? mysqli_num_rows($result) : 0;

// Get categories for filter dropdown
$categoriesQuery = "SELECT * FROM categories";
$categoriesResult = mysqli_query($conp, $categoriesQuery);

// Determine if search is active
$search_active = (!empty($searchTerm) || !empty($categoryFilter)); 
?>
<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width,initial-scale=1">
    <title>Freelancers | Freelio</title>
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
        }
        
        body {
            font-family: 'Segoe UI', Tahoma, Geneva, Verdana, sans-serif;
            background-color: white;
            color: #333;
            margin: 0;
            padding: 0;
            line-height: 1.6;
        }
        
        .freelancers-section {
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
        
        .search-container {
            max-width: 800px;
            margin: 0 auto 50px;
            position: relative;
        }
        
        .search-form {
            display: flex;
            gap: 15px;
            flex-wrap: wrap;
        }
        
        .search-input-container {
            position: relative;
            flex-grow: 1;
            min-width: 300px;
        }
        
        .search-input {
            width: 100%;
            padding: 15px 50px 15px 25px;
            border-radius: 50px;
            border: 2px solid var(--soft-cyan);
            font-size: 16px;
            transition: all 0.3s ease;
            box-shadow: 0 4px 15px rgba(0, 0, 0, 0.05);
        }
        
        .search-input:focus {
            outline: none;
            border-color: var(--accent);
            box-shadow: 0 4px 20px rgba(18, 153, 144, 0.2);
        }
        
        .search-icon {
            position: absolute;
            right: 20px;
            top: 50%;
            transform: translateY(-50%);
            color: var(--gray);
            pointer-events: none;
        }
        
        .search-btn {
            background-color: var(--primary);
            color: white;
            border: none;
            border-radius: 50px;
            padding: 10px 25px;
            cursor: pointer;
            transition: all 0.3s ease;
            font-weight: 600;
            white-space: nowrap;
        }
        
        .search-btn:hover {
            background-color: var(--accent);
            transform: translateY(-2px);
        }
        
        .category-filter {
            padding: 15px 25px;
            border-radius: 50px;
            border: 2px solid var(--soft-cyan);
            font-size: 16px;
            background-color: white;
            color: var(--gray);
            cursor: pointer;
        }
        
        .clear-search {
            position: absolute;
            right: 130px;
            top: 50%;
            transform: translateY(-50%);
            color: var(--gray);
            cursor: pointer;
            opacity: 0;
            transition: opacity 0.3s ease;
        }
        
        .search-input:not(:placeholder-shown) + .search-icon + .clear-search {
            opacity: 1;
        }
        
        .clear-search:hover {
            color: var(--primary);
        }
        
        .search-results-info {
            text-align: center;
            margin-bottom: 30px;
            color: var(--gray);
            font-size: 1rem;
        }
        
        .search-results-count {
            font-weight: 600;
            color: var(--primary);
        }
        
        .freelancers-grid {
            display: grid;
            grid-template-columns: repeat(auto-fill, minmax(300px, 1fr));
            gap: 30px;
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
            opacity: 0;
            transform: translateY(20px);
        }
        
        .freelancer-card.visible {
            opacity: 1;
            transform: translateY(0);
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
        
        .highlight {
            background-color: rgba(255, 235, 59, 0.3);
            padding: 0 2px;
            border-radius: 3px;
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
        
        .no-results {
            text-align: center;
            grid-column: 1 / -1;
            padding: 50px;
            color: #666;
            font-size: 1.2rem;
        }
        
        .no-results-icon {
            font-size: 3rem;
            color: var(--gray);
            margin-bottom: 20px;
        }
        
        .try-again {
            margin-top: 20px;
        }
        
        .try-again a {
            color: var(--primary);
            text-decoration: none;
            font-weight: 600;
            transition: all 0.3s ease;
        }
        
        .try-again a:hover {
            color: var(--accent);
            text-decoration: underline;
        }
        
        @media (max-width: 768px) {
            .freelancers-grid {
                grid-template-columns: 1fr;
            }
            
            .section-title {
                font-size: 2rem;
            }
            
            .search-form {
                flex-direction: column;
            }
            
            .search-input {
                padding: 15px 45px 15px 15px;
            }
            
            .clear-search {
                right: 100px;
            }
        }
    </style>
</head>
<body>
    <?php include 'Component/header1.php'; ?>
    
    <section class="freelancers-section">
        <h1 class="section-title">Find Freelancers</h1>
        <p class="section-subtitle">Browse through our talented freelancers and find the perfect match for your project</p>
        
        <div class="search-container">
            <form class="search-form" method="GET" action="" id="searchForm">
                <div class="search-input-container">
                    <input type="text" class="search-input" name="search" placeholder="Search freelancers..." 
                           value="<?php echo htmlspecialchars($searchTerm); ?>" autocomplete="off">
                    <i class="search-icon fas fa-search"></i>
                    <?php if (!empty($searchTerm)): ?>
                        <span class="clear-search" onclick="clearSearch()">
                            <i class="fas fa-times"></i>
                        </span>
                    <?php endif; ?>
                </div>
                <select class="category-filter" name="category">
                    <option value="">All Categories</option>
                    <?php 
                    // Reset categories result pointer
                    mysqli_data_seek($categoriesResult, 0);
                    while ($category = mysqli_fetch_assoc($categoriesResult)): ?>
                        <option value="<?php echo $category['category_id']; ?>" <?php echo ($categoryFilter == $category['category_id']) ? 'selected' : ''; ?>>
                            <?php echo htmlspecialchars($category['name']); ?>
                        </option>
                    <?php endwhile; ?>
                </select>
                <button type="submit" class="search-btn">Search</button>
            </form>
        </div>
        
        <?php if ($search_active): ?>
            <div class="search-results-info">
                Found <span class="search-results-count"><?php echo $resultsCount; ?></span> 
                <?php echo $resultsCount == 1 ? 'freelancer' : 'freelancers'; ?>
                <?php if (!empty($searchTerm)): ?>
                    matching "<strong><?php echo htmlspecialchars($searchTerm); ?></strong>"
                <?php endif; ?>
                <?php 
                if (!empty($categoryFilter)) {
                    mysqli_data_seek($categoriesResult, 0);
                    while ($category = mysqli_fetch_assoc($categoriesResult)) {
                        if ($category['category_id'] == $categoryFilter) {
                            echo ' in <strong>' . htmlspecialchars($category['name']) . '</strong>';
                            break;
                        }
                    }
                } 
                ?>
            </div>
        <?php endif; ?>
        
        <div class="freelancers-grid">
            <?php if ($resultsCount > 0): ?>
                <?php while ($freelancer = mysqli_fetch_assoc($result)): ?>
                    <div class="freelancer-card">
                        <div class="freelancer-img-container">
                            <?php if ($freelancer['isAvailable'] == 1): ?>
                                <span class="availability-badge">Available</span>
                            <?php else: ?>
                                <span class="availability-badge" style="background-color: var(--gray)">Unavailable</span>
                            <?php endif; ?>
                            <?php if (!empty($freelancer['profile_pic'])): ?>
                                <img src="../Freelancer/<?php echo htmlspecialchars($freelancer['profile_pic']); ?>" 
                                     alt="<?php echo htmlspecialchars($freelancer['name']); ?>" 
                                     class="freelancer-img">
                            <?php else: ?>
                                <img src="src/default-profile.jpg" 
                                     alt="<?php echo htmlspecialchars($freelancer['name']); ?>" 
                                     class="freelancer-img">
                            <?php endif; ?>
                        </div>
                        <div class="freelancer-content">
                            <h3 class="freelancer-name">
                                <?php echo $search_active ? 
                                   highlightKeywords($freelancer['name'], $searchTerm) : 
                                   htmlspecialchars($freelancer['name']); ?>
                            </h3>
                            <span class="freelancer-category"><?php echo htmlspecialchars($freelancer['category_name']); ?></span>
                            <p class="freelancer-bio">
                                <?php echo $search_active ? 
                                   highlightKeywords($freelancer['bio'], $searchTerm) : 
                                   htmlspecialchars($freelancer['bio']); ?>
                            </p>
                            <a href="freelancer-profile.php?id=<?php echo $freelancer['freelancers_id']; ?>" class="view-profile-btn">View Profile</a>
                        </div>
                    </div>
                <?php endwhile; ?>
            <?php else: ?>
                <div class="no-results">
                    <div class="no-results-icon">
                        <i class="fas fa-search-minus"></i>
                    </div>
                    <p>No freelancers found matching your search criteria</p>
                    <div class="try-again">
                        <p>Try a different search or <a href="freelancers.php">browse all freelancers</a></p>
                    </div>
                </div>
            <?php endif; ?>
        </div>
    </section>

    <script>
        // Animation for cards
        document.addEventListener('DOMContentLoaded', function() {
            const cards = document.querySelectorAll('.freelancer-card');
            const observer = new IntersectionObserver((entries) => {
                entries.forEach(entry => {
                    if (entry.isIntersecting) {
                        entry.target.classList.add('visible');
                    }
                });
            }, { threshold: 0.1 });

            cards.forEach((card, index) => {
                card.style.transitionDelay = `${index * 0.1}s`;
                observer.observe(card);
            });

            // Focus search input on page load if there's a search term
            <?php if (!empty($searchTerm)): ?>
                document.querySelector('.search-input').focus();
            <?php endif; ?>
        });

        function clearSearch() {
            const searchInput = document.querySelector('.search-input');
            searchInput.value = '';
            searchInput.focus();
            document.getElementById('searchForm').submit();
        }
        
        // Submit form when pressing Enter in search input
        document.querySelector('.search-input').addEventListener('keypress', function(e) {
            if (e.key === 'Enter') {
                document.getElementById('searchForm').submit();
            }
        });
    </script>

    <?php include 'Component/footer.php'; ?>
</body>
</html>