<?php
session_start();

// Check if user is logged in
if (!isset($_SESSION['user'])) {
    header('Location: login.php');
    exit();
}

// Include database connection
require_once '../connection.php';

$search = '';
$search_active = false;
$result = null;

// Function to highlight search keywords in text
function highlightKeywords($text, $search) {
    $keywords = preg_split('/\s+/', $search);
    foreach ($keywords as $keyword) {
        if (strlen(trim($keyword)) > 2) { // Only highlight words longer than 2 characters
            $text = preg_replace("/\b(" . preg_quote($keyword, '/') . ")\b/i", '<span class="highlight">$1</span>', $text);
        }
    }
    return $text;
}

// Handle search
if (isset($_GET['search']) && !empty(trim($_GET['search']))) {
    $search = mysqli_real_escape_string($conp, trim($_GET['search']));
    $search_active = true;
    $query = "SELECT * FROM categories WHERE name LIKE '%$search%' OR description LIKE '%$search%'";
    $result = mysqli_query($conp, $query);
    
    if (!$result) {
        // Handle query error
        die("Database query failed: " . mysqli_error($conp)); 
    }
}
 else {
    // Get all categories from database if no search
    $query = "SELECT * FROM categories";
    $result = mysqli_query($conp, $query);
    
    if (!$result) {
        // Handle query error
        die("Database query failed: " . mysqli_error($conp)); 
    }
}
?>
<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width,initial-scale=1">
    <title>Browse Categories | Freelio</title>
    <link rel="icon" type="image/png" sizes="720*720"  href="../src/logoo.png" />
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
        
        /* Categories Section */
        .categories-section {
            padding: 80px 20px;
            background-color: white;
            max-width: 1200px;
            margin: 0 auto;
        }
        
        .search-container {
            max-width: 800px;
            margin: 0 auto 50px;
            position: relative;
        }
        
        .search-input-container {
            position: relative;
            width: 100%;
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
            position: absolute;
            right: 5px;
            top: 5px;
            background-color: var(--primary);
            color: white;
            border: none;
            border-radius: 50px;
            padding: 10px 25px;
            cursor: pointer;
            transition: all 0.3s ease;
            font-weight: 600;
        }
        
        .search-btn:hover {
            background-color: var(--accent);
            transform: translateY(-2px);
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
        
        .categories-grid {
            display: grid;
            grid-template-columns: repeat(auto-fill, minmax(300px, 1fr));
            gap: 30px;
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
            opacity: 0;
            transform: translateY(20px);
        }
        
        .category-card.visible {
            opacity: 1;
            transform: translateY(0);
        }
        
        .category-card:hover {
            transform: translateY(-10px);
            box-shadow: 0 20px 25px -5px rgba(0, 0, 0, 0.1), 
                        0 10px 10px -5px rgba(0, 0, 0, 0.04);
        }
        
        .category-img-container {
            position: relative;
            overflow: hidden;
            height: 200px;
        }
        
        .category-img {
            width: 100%;
            height: 100%;
            object-fit: cover;
            transition: transform 0.5s ease;
        }
        
        .category-card:hover .category-img {
            transform: scale(1.05);
        }
        
        .category-content {
            padding: 25px;
            background: white;
            flex-grow: 1;
        }
        
        .category-title {
            color: var(--primary);
            margin-bottom: 15px;
            position: relative;
            display: inline-block;
            font-size: 1.5rem;
        }
        
        .category-title::after {
            content: '';
            position: absolute;
            width: 50%;
            height: 3px;
            background: var(--accent);
            bottom: -8px;
            left: 0;
            transition: width 0.3s ease;
        }
        
        .category-card:hover .category-title::after {
            width: 100%;
        }
        
        .category-description {
            color: #555;
            margin-bottom: 20px;
            line-height: 1.6;
        }
        
        .highlight {
            background-color: rgba(255, 235, 59, 0.3);
            padding: 0 2px;
            border-radius: 3px;
        }
        
        .explore-btn {
            display: inline-block;
            background-color: var(--primary);
            color: white;
            padding: 10px 20px;
            border-radius: 6px;
            text-decoration: none;
            font-weight: 600;
            transition: all 0.3s ease;
        }
        
        .explore-btn:hover {
            background-color: var(--accent);
            transform: translateY(-3px);
            box-shadow: 0 8px 20px rgba(18, 153, 144, 0.4);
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
        
        @media (max-width: 768px) {
            .categories-grid {
                grid-template-columns: 1fr;
            }
            
            .section-title {
                font-size: 2rem;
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
    <?php include 'Component/header.php'; ?>  

    <!-- Categories Section -->
    <section class="categories-section">
        <h1 class="section-title">Browse Categories</h1>
        <p class="section-subtitle">Find the perfect service for your needs from our wide range of categories</p>
        
        <!-- Search Form -->
        <div class="search-container">
            <form method="GET" action="" id="searchForm">
                <div class="search-input-container">
                    <input type="text" name="search" class="search-input" placeholder="Search categories..." 
                           value="<?php echo htmlspecialchars($search); ?>" autocomplete="off">
                    <i class="fas fa-search search-icon"></i>
                    <?php if (!empty($search)): ?>
                        <span class="clear-search" onclick="clearSearch()">
                            <i class="fas fa-times"></i>
                        </span>
                    <?php endif; ?>
                    <button type="submit" class="search-btn">Search</button>
                </div>
            </form>
        </div>
        
        <?php if ($search_active): ?>
            <?php $result_count = mysqli_num_rows($result); ?>
            <div class="search-results-info">
                Found <span class="search-results-count"><?php echo $result_count; ?></span> 
                <?php echo $result_count == 1 ? 'category' : 'categories'; ?> matching 
                "<strong><?php echo htmlspecialchars($search); ?></strong>"
            </div>
        <?php endif; ?>
        
        <!-- Categories Grid -->
        <div class="categories-grid">
            <?php if (mysqli_num_rows($result) > 0): ?>
                <?php while ($category = mysqli_fetch_assoc($result)): ?>
                    <div class="category-card fade-in">
                        <div class="category-img-container">
                            <img src="../Admin/uploads/<?php echo htmlspecialchars($category['image']); ?>" 
                                   alt="<?php echo htmlspecialchars($category['name']); ?>" 
                                   class="category-img">
                        </div>
                        <div class="category-content">
                            <h3 class="category-title">
                                <?php 
                                if ($search_active) {
                                    echo highlightKeywords(htmlspecialchars($category['name']), $search);
                                } else {
                                    echo htmlspecialchars($category['name']);
                                }
                                ?>
                            </h3>
                            <p class="category-description">
                                <?php 
                                if ($search_active) {
                                    echo highlightKeywords(htmlspecialchars($category['description']), $search);
                                } else {
                                    echo htmlspecialchars($category['description']);
                                }
                                ?>
                            </p>
                            <a href="show_categories.php?category=<?php echo (int)$category['category_id']; ?>" class="explore-btn">Explore</a>
                        </div>
                    </div>
                <?php endwhile; ?>
            <?php else: ?>
                <div class="no-results">
                    <div class="no-results-icon">
                        <i class="fas fa-search-minus"></i>
                    </div>
                    <p>No categories found matching "<strong><?php echo htmlspecialchars($search); ?></strong>"</p>
                    <div class="try-again">
                        <p>Try a different search term or <a href="categories.php">browse all categories</a></p>
                    </div>
                </div>
            <?php endif; ?>
        </div>
    </section>

    <script>
        // Animation for cards
        document.addEventListener('DOMContentLoaded', function() {
            const cards = document.querySelectorAll('.category-card');
            const observer = new IntersectionObserver((entries) => {
                entries.forEach(entry => {
                    if (entry.isIntersecting) {
                        entry.target.classList.add('visible');
                    }
                });
            }, { threshold: 0.1 });

            cards.forEach((card, index) => {
                // Set transition delay only if it's not already visible
                if (!card.classList.contains('visible')) {
                    card.style.transitionDelay = `${index * 0.1}s`;
                    observer.observe(card);
                }
            });

            // Focus search input on page load if there's a search term
            <?php if (!empty($search)): ?>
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