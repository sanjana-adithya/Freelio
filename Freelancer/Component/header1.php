<?php
session_start(); // Uncommented to ensure session works
require_once('../connection.php');

// Create database connection if not already established
if (!isset($GLOBALS['conp'])) {
    $host = "localhost";
    $user = "root";
    $pwd = "";
    $db = "freelio";
    $GLOBALS['conp'] = mysqli_connect($host, $user, $pwd, $db);
    
    if (mysqli_connect_error()) {
        die('Database Connection failed: ' . mysqli_connect_error());
    }
}

// Get categories for dropdowns (modified to use global connection)
$query = "SELECT * FROM categories";
$categories_result = mysqli_query($GLOBALS['conp'], $query);
if (!$categories_result) {
    die("Categories query failed: " . mysqli_error($GLOBALS['conp']));
}

// Get unread messages count if user is logged in
$unread_count = 0;
if (isset($_SESSION['user'])) {
    $user_id = $_SESSION['user']['user_id'];
    $query = "SELECT COUNT(*) as unread_count FROM messages 
              WHERE receiver_id = ? AND message_status = 'unread'";
    $stmt = mysqli_prepare($GLOBALS['conp'], $query);
    
    if ($stmt) {
        mysqli_stmt_bind_param($stmt, 'i', $user_id);
        mysqli_stmt_execute($stmt);
        $result = mysqli_stmt_get_result($stmt);
        
        if ($result && $row = mysqli_fetch_assoc($result)) {
            $unread_count = $row['unread_count'];
        }
        mysqli_stmt_close($stmt);
    }
}
?>
<!DOCTYPE html>
<html lang="en">
<head>
    <!-- Keep all your existing CSS and meta tags -->
    <style>
        /* Your existing CSS styles here */
        .notification-badge {
            animation: pulse 1.5s infinite;
        }
    </style>
</head>
<body>
    <nav class="navbar">
        <!-- Logo -->
        <a class="navbar-brand" href="main.php">
            <img src="../src/logo.png" alt="Logo" width="74px" height="74px">
        </a>

        <!-- Centered navigation links -->
        <div class="nav-links">
            <!-- Categories Dropdown (Updated) -->
            <div class="dropdown">
                <div class="dropdown-toggle">
                    <a href="categories.php">Categories</a>
                </div>
                <div class="dropdown-content">
                    <?php if (mysqli_num_rows($categories_result) > 0) : ?>
                        <?php mysqli_data_seek($categories_result, 0); ?>
                        <?php while($row = mysqli_fetch_assoc($categories_result)) : ?>
                            <a href="show_categories.php?category=<?= $row['category_id'] ?>">
                                <?= htmlspecialchars($row['name']) ?>
                            </a>
                        <?php endwhile; ?>
                    <?php else : ?>
                        <a href="#">No categories found</a>
                    <?php endif; ?>
                </div>
            </div>
            
            <!-- Other nav links with dynamic message count -->
            <a href="messages.php">Messages 
                <?php if ($unread_count > 0): ?>
                    <span class="notification-badge"><?= $unread_count ?></span>
                <?php endif; ?>
            </a>
        </div>

        <!-- Rest of your existing header HTML -->
    </nav>

    <!-- Your existing JavaScript -->
    <script>
        // Mobile menu and dropdown toggle scripts
    </script>
</body>
</html>