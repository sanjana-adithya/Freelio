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


// Function to safely get gig image path
function getGigImagePath($image_path) {
    $default_img = '../Freelancer/uploads/gigs/default-gig.jpg';
    
    if (empty($image_path)) {
        return $default_img;
    }
    
    // Sanitize the filename
    $safe_filename = htmlspecialchars(basename($image_path));
    $gig_img_path = '../Freelancer/uploads/gigs/' . $safe_filename;
    
    // Verify the file exists and is readable
    if (file_exists($gig_img_path)) {
        return $gig_img_path;
    }
    
    return $default_img;
}

// Function to highlight search terms in results
function highlightKeywords($text, $keywords) {
    if (empty($keywords)) return htmlspecialchars($text);
    
    $keywords = preg_split('/\s+/', $keywords);
    $keywords = array_map('preg_quote', $keywords);
    $pattern = '/(' . implode('|', $keywords) . ')/i';
    
    return preg_replace_callback($pattern, function($matches) {
        return '<span class="highlight">' . htmlspecialchars($matches[0]) . '</span>';
    }, htmlspecialchars($text));
}

// Initialize variables
$searchTerm = isset($_GET['search']) ? trim($_GET['search']) : "";
$categoryFilter = isset($_GET['category']) ? $_GET['category'] : "";
$resultsCount = 0;

// Build the query
$query = "SELECT g.*, c.name as category_name 
          FROM gigs g 
          JOIN categories c ON g.category_id = c.category_id 
          WHERE g.status = 'active'";

// Add search conditions
if (!empty($searchTerm)) {
    $searchTerm = mysqli_real_escape_string($conp, $searchTerm);
    $query .= " AND (g.title LIKE '%$searchTerm%' OR g.description LIKE '%$searchTerm%')";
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
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Gigs | Freelio</title>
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
        
        .gigs-section {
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
        
        .gigs-grid {
            display: grid;
            grid-template-columns: repeat(auto-fill, minmax(300px, 1fr));
            gap: 30px;
        }
        /* Availability badge styling */
.availability-badge {
    position: absolute;
    top: 15px;
    right: 15px;
    background-color: var(--accent);
    color: white;
    padding: 6px 12px;
    border-radius: 20px;
    font-size: 0.8rem;
    font-weight: 600;
    z-index: 2;
    box-shadow: 0 2px 5px rgba(0, 0, 0, 0.1);
    text-transform: uppercase;
    letter-spacing: 0.5px;
}

.availability-badge[style*="background-color: var(--gray)"] {
    background-color: var(--gray) !important;
    color: white;
}

/* Add animation for availability badge */
@keyframes pulse {
    0% { transform: scale(1); }
    50% { transform: scale(1.05); }
    100% { transform: scale(1); }
}

.availability-badge {
    animation: pulse 2s infinite;
}

/* Add hover effect for budget */
.gig-budget:hover {
    transform: translateY(-2px);
    box-shadow: 0 4px 8px rgba(0, 0, 0, 0.1);
    transition: all 0.3s ease;
}
        
        .gig-card {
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
        
        .gig-card.visible {
            opacity: 1;
            transform: translateY(0);
        }
        
        .gig-card:hover {
            transform: translateY(-10px);
            box-shadow: 0 20px 25px -5px rgba(0, 0, 0, 0.1), 
                        0 10px 10px -5px rgba(0, 0, 0, 0.04);
        }
        
        .gig-img-container {
            position: relative;
            overflow: hidden;
            height: 200px;
            background-color: var(--light-gray);
        }
        
        .gig-img {
            width: 100%;
            height: 100%;
            object-fit: cover;
            transition: transform 0.5s ease;
        }
        
        .gig-card:hover .gig-img {
            transform: scale(1.05);
        }
        
        .gig-content {
            padding: 25px;
            background: white;
            flex-grow: 1;
        }
        
        .gig-title {
            color: var(--primary);
            margin-bottom: 15px;
            position: relative;
            display: inline-block;
            font-size: 1.3rem;
        }
        
        .gig-title::after {
            content: '';
            position: absolute;
            width: 50%;
            height: 3px;
            background: var(--accent);
            bottom: -8px;
            left: 0;
            transition: width 0.3s ease;
        }
        
        .gig-card:hover .gig-title::after {
            width: 100%;
        }
        
        .gig-category {
            display: inline-block;
            background-color: var(--light-bg);
            color: var(--primary);
            padding: 5px 15px;
            border-radius: 50px;
            font-size: 0.9rem;
            margin-bottom: 15px;
        }
        
        .gig-description {
            color: #555;
            margin-bottom: 20px;
            line-height: 1.6;
            display: -webkit-box;
            -webkit-line-clamp: 3;
            -webkit-box-orient: vertical;
            overflow: hidden;
        }
        
/* Budget styling */
.gig-budget {
    font-weight: 700;
    color: var(--primary);
    margin-bottom: 15px;
    font-size: 1.2rem;
    position: relative;
    display: inline-block;
    padding: 8px 15px;
    background-color: rgba(9, 107, 104, 0.1);
    border-radius: 6px;
    border-left: 4px solid var(--primary);
}


        .highlight {
            background-color: rgba(255, 235, 59, 0.3);
            padding: 0 2px;
            border-radius: 3px;
        }
        
        .view-gig-btn {
            display: inline-block;
            background-color: var(--primary);
            color: white;
            padding: 10px 20px;
            border-radius: 6px;
            text-decoration: none;
            font-weight: 600;
            transition: all 0.3s ease;
        }
        
        .view-gig-btn:hover {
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
        
        @media (max-width: 768px) {
            .gigs-grid {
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

    <section class="gigs-section">
        <h1 class="section-title">Browse Gigs</h1>
        <p class="section-subtitle">Find the perfect service for your needs from our talented freelancers</p>
        
        <div class="search-container">
            <form class="search-form" method="GET" action="" id="searchForm">
                <div class="search-input-container">
                    <input type="text" class="search-input" name="search" placeholder="Search Gigs..." 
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
                <?php echo $resultsCount == 1 ? 'gig' : 'gigs'; ?>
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
        
        <div class="gigs-grid">
            <?php if ($resultsCount > 0): ?>
                <?php while ($gig = mysqli_fetch_assoc($result)): 
                    $gig_img_src = getGigImagePath($gig['image_path']);
                ?>
                    <div class="gig-card">
                        <div class="gig-img-container">
                            <?php if ($gig['status'] == 'active'): ?>
                                <span class="availability-badge">Available</span>
                            <?php else: ?>
                                <span class="availability-badge" style="background-color: var(--gray)">Unavailable</span>
                            <?php endif; ?>
                            <img src="<?= $gig_img_src ?>" 
                                 alt="<?= htmlspecialchars($gig['title']) ?>" 
                                 class="gig-img"
                                 onerror="this.src='../Freelancer/uploads/gigs/default-gig.jpg'">
                        </div>
                        <div class="gig-content">
                            <h3 class="gig-title">
                                <?php echo $search_active ? 
                                    highlightKeywords($gig['title'], $searchTerm) : 
                                    htmlspecialchars($gig['title']); ?>
                            </h3>
                            <span class="gig-category"><?php echo htmlspecialchars($gig['category_name']); ?></span>
                            <p class="gig-description">
                                <?php echo $search_active ? 
                                    highlightKeywords($gig['description'], $searchTerm) : 
                                    htmlspecialchars($gig['description']); ?>
                            </p>
                            <p class="gig-budget">$<?php echo number_format($gig['budget'], 2); ?></p>
                            <a href="gigdetails.php?id=<?php echo $gig['gig_id']; ?>" class="view-gig-btn">View Details</a>
                        </div>
                    </div>
                <?php endwhile; ?>
            <?php else: ?>
                <div class="no-results">
                    <div class="no-results-icon">
                        <i class="fas fa-search-minus"></i>
                    </div>
                    <p>No gigs found matching your search criteria</p>
                    <div class="try-again">
                        <p>Try a different search or <a href="gigs.php">browse all gigs</a></p>
                    </div>
                </div>
            <?php endif; ?>
        </div>
    </section>

    <script>
        // Animation for cards
        document.addEventListener('DOMContentLoaded', function() {
            const cards = document.querySelectorAll('.gig-card');
            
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

    
</body>
</html>
<?php
// Close database connection
mysqli_close($conp);
?>