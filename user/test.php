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
    <title>Document</title>
</head>
<body>
    <?php include 'Component/header.php'; ?>
    
</body>
</html>