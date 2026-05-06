<?php
ini_set('display_errors', 1); // Enable display of errors for debugging
ini_set('display_startup_errors', 1); // Enable display of startup errors
error_reporting(E_ALL); // Report all types of errors

include('../connection.php'); // Adjust path if your connection.php is in a different location
session_start();

// Check if user is logged in properly
if (!isset($_SESSION['user']) || !is_array($_SESSION['user']) || !isset($_SESSION['user']['loggedin']) || $_SESSION['user']['loggedin'] !== true) {
    // If not logged in, redirect to login page
    header("Location: login.php"); // Assuming user_login.php is your user login page
    exit;
}

// Safely get user details from session (sender of the message)
$user_id = $_SESSION['user']['user_id'] ?? null;
if (is_null($user_id)) {
    // This case should ideally be caught by the above check, but it's a fallback
    header("Location: login.php");
    exit;
}
$user_name = $_SESSION['user']['userName'] ?? 'User';

// Initialize variables for URL parameters
$freelancer_id_from_url = $_GET['freelancer_id'] ?? null;
$gig_id_from_url = $_GET['gig_id'] ?? null;
$gig_title_from_url = $_GET['gig_title'] ?? 'N/A';
$freelancer_name_from_url = $_GET['freelancer_name'] ?? 'Freelancer';

$message_status = ''; // To store success/error message for the user

// --- Input Validation and Freelancer/Gig Fetch from DB ---
// Validate freelancer_id from URL and fetch freelancer info from 'freelancers' table
$freelancer_info_db = null;
$receiver_id_for_db = null;
$freelancer_display_name = htmlspecialchars($freelancer_name_from_url);

if (!empty($freelancer_id_from_url) && is_numeric($freelancer_id_from_url)) {
    // Assuming 'freelancers' table has 'freelancers_id' and 'name' columns
    $stmt_freelancer = $conp->prepare("SELECT freelancers_id, name FROM freelancers WHERE freelancers_id = ?");
    if ($stmt_freelancer) {
        $stmt_freelancer->bind_param("i", $freelancer_id_from_url);
        $stmt_freelancer->execute();
        $freelancer_result = $stmt_freelancer->get_result();
        if ($freelancer_result && $freelancer_result->num_rows > 0) {
            $freelancer_info_db = $freelancer_result->fetch_assoc();
            $freelancer_display_name = htmlspecialchars($freelancer_info_db['name']);
            $receiver_id_for_db = $freelancer_info_db['freelancers_id']; // This is the actual receiver ID for DB insertion
        } else {
            // Freelancer not found in DB
            header("Location: gigs.php?status=freelancernotfound");
            exit;
        }
        $stmt_freelancer->close();
    } else {
        $message_status = '<div class="form-message error">Database error preparing freelancer info fetch.</div>';
        error_log("Freelancer query prepare failed: " . $conp->error);
        exit; // Stop execution if DB prepare fails
    }
} else {
    // Invalid or missing freelancer_id in URL
    header("Location: gigs.php?status=invalidfreelancer");
    exit;
}

// --- Gig Validation (Optional but Recommended) ---
// If gig_id is provided, validate it. If not, it will be 0 in the DB (as per messages table structure in image_b8a1c0.png)
$gig_id_for_db = 0; // Default to 0, since 'gig_id' is NOT NULL in 'messages' table
$gig_display_title = htmlspecialchars($gig_title_from_url);

if (!empty($gig_id_from_url) && is_numeric($gig_id_from_url)) {
    $stmt_gig = $conp->prepare("SELECT gig_id, title FROM gigs WHERE gig_id = ?");
    if ($stmt_gig) {
        $stmt_gig->bind_param("i", $gig_id_from_url);
        $stmt_gig->execute();
        $gig_result = $stmt_gig->get_result();
        if ($gig_result && $gig_result->num_rows > 0) {
            $gig_info_db = $gig_result->fetch_assoc();
            $gig_display_title = htmlspecialchars($gig_info_db['title']);
            $gig_id_for_db = (int)$gig_info_db['gig_id']; // Use this for insertion, cast to int
        } else {
            // Gig not found in DB, redirect or show error
            header("Location: gigs.php?status=gignotfound"); 
            exit;
        }
        $stmt_gig->close();
    } else {
        $message_status = '<div class="form-message error">Database error preparing gig info fetch.</div>';
        error_log("Gig query prepare failed: " . $conp->error);
        exit; // Stop execution if DB prepare fails
    }
}


// --- Handle Form Submission ---
if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    // Retrieve values from the POST request and sanitize
    // Deprecated FILTER_SANITIZE_STRING warning fixed by removing it and using htmlspecialchars later if needed for output
    $posted_freelancer_id = filter_input(INPUT_POST, 'freelancer_id', FILTER_SANITIZE_NUMBER_INT);
    $posted_gig_id = filter_input(INPUT_POST, 'gig_id', FILTER_SANITIZE_NUMBER_INT);
    $subject = trim(htmlspecialchars($_POST['subject'] ?? '')); // Sanitize using htmlspecialchars
    $message_text = trim(htmlspecialchars($_POST['message'] ?? '')); // Sanitize using htmlspecialchars

    // Re-validate critical IDs from POST, ensure they match session/fetched data
    if ($posted_freelancer_id != $receiver_id_for_db) {
        $message_status = '<div class="form-message error">Invalid freelancer ID detected in form submission. Please try again.</div>';
    } elseif (!empty($posted_gig_id) && $posted_gig_id != $gig_id_for_db) {
         $message_status = '<div class="form-message error">Invalid gig ID detected in form submission. Please try again.</div>';
    } elseif (empty($user_id) || empty($posted_freelancer_id) || empty($subject) || empty($message_text)) {
        $message_status = '<div class="form-message error">All required fields (Sender, Receiver, Subject, Message) must be filled.</div>';
    } else {
        // Use prepared statements for inserting data
        // `timestamp` column is handled by `DEFAULT CURRENT_TIMESTAMP` in DB
        // gig_id is now correctly handled as an integer (0 if not applicable) because it's NOT NULL
        $insert_query = "INSERT INTO `messages` (`sender_id`, `receiver_id`, `gig_id`, `subject`, `message_text`) VALUES (?, ?, ?, ?, ?)";
        $stmt_insert = $conp->prepare($insert_query);

        if ($stmt_insert) {
            // Bind parameters: i = integer, s = string
            $stmt_insert->bind_param("iiiss", $user_id, $receiver_id_for_db, $gig_id_for_db, $subject, $message_text);

            if ($stmt_insert->execute()) {
                $message_status = '<div class="form-message success">Message sent successfully!</div>';
                // Clear the form fields after successful submission
                $_POST['message'] = ''; 
                $_POST['subject'] = 'Regarding your Gig: ' . $gig_display_title; // Reset subject to default gig title
            } else {
                $message_status = '<div class="form-message error">Error sending message: ' . $stmt_insert->error . '</div>';
                error_log("Message insertion failed: " . $stmt_insert->error);
                // If there's a DB error, keep current form values for user to correct
                $_POST['message'] = $message_text; 
                $_POST['subject'] = $subject;
            }
            $stmt_insert->close();
        } else {
            $message_status = '<div class="form-message error">Database error preparing message insertion.</div>';
            error_log("Message prepare failed: " . $conp->error);
        }
    }
}

// Ensure initial form values are set correctly, even on first load or after an error
$initial_subject = isset($_POST['subject']) ? htmlspecialchars($_POST['subject']) : 'Regarding your Gig: ' . $gig_display_title;
$initial_message_text = isset($_POST['message']) ? htmlspecialchars($_POST['message']) : '';

?>
<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Send Message to <?php echo htmlspecialchars($freelancer_display_name); ?> | Freelio</title>
    <link rel="icon" type="image/png" sizes="720*720" href="../src/logoo.png" />
    <link rel="stylesheet" href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/6.4.0/css/all.min.css">
    <style>
        /* General Body and Container Styles */
        :root {
            --primary: #096B68;
            --accent: #129990;
            --light-bg: #FFFBDE;
            --soft-cyan: #90D1CA;
            --glow: #129990;
            --gray: #6c757d;
            --light-gray: #f8f9fa;
            --dark-gray: #343a40;
            --transition: all 0.3s ease;
        }

        * {
            box-sizing: border-box;
            margin: 0;
            padding: 0;
        }

        body {
            font-family: 'Segoe UI', Tahoma, Geneva, Verdana, sans-serif;
            background-color: var(--light-gray);
            color: var(--dark-gray);
            line-height: 1.6;
            min-height: 100vh;
            display: flex;
            flex-direction: column;
        }

        .container {
            max-width: 800px;
            margin: 50px auto;
            padding: 30px;
            background-color: white;
            border-radius: 10px;
            box-shadow: 0 10px 30px rgba(0, 0, 0, 0.1);
            flex-grow: 1; /* Allows content to grow and push footer down */
        }

        /* Header Styling */
        h1 {
            color: var(--primary);
            text-align: center;
            margin-bottom: 30px;
            font-size: 2.2rem;
            position: relative;
            padding-bottom: 10px;
        }
        h1::after {
            content: '';
            position: absolute;
            width: 80px;
            height: 4px;
            background: var(--accent);
            bottom: 0;
            left: 50%;
            transform: translateX(-50%);
            border-radius: 2px;
        }

        /* Form Group Styles */
        .form-group {
            margin-bottom: 20px;
        }

        .form-group label {
            display: block;
            margin-bottom: 8px;
            font-weight: 600;
            color: #555;
        }

        .form-group input[type="text"],
        .form-group textarea {
            width: 100%; /* Changed to 100% for full width */
            padding: 12px;
            border: 1px solid var(--soft-cyan);
            border-radius: 6px;
            font-size: 1rem;
            transition: border-color 0.3s ease, box-shadow 0.3s ease;
        }
        .form-group textarea {
            resize: vertical; /* Allow vertical resizing */
            min-height: 120px;
        }

        .form-group input[type="text"]:focus,
        .form-group textarea:focus {
            outline: none;
            border-color: var(--accent);
            box-shadow: 0 0 0 3px rgba(18, 153, 144, 0.1);
        }

        /* Submit Button */
        .submit-message-btn {
            background-color: var(--primary);
            color: white;
            padding: 12px 25px;
            border: none;
            border-radius: 8px;
            cursor: pointer;
            font-size: 1.1rem;
            font-weight: 600;
            transition: all 0.3s ease;
            width: 100%;
            box-sizing: border-box; /* Ensures padding and border are included in width */
            margin-top: 10px;
        }

        .submit-message-btn:hover {
            background-color: var(--accent);
            transform: translateY(-2px);
        }

        /* Message Status (Success/Error) */
        .form-message {
            margin-top: 25px;
            padding: 15px;
            border-radius: 8px;
            text-align: center;
            font-weight: 500;
            animation: fadeIn 0.5s ease-out; /* Simple fade-in animation */
        }

        .form-message.success {
            background-color: #d4edda; /* Light green */
            color: #155724; /* Dark green */
            border: 1px solid #c3e6cb;
        }

        .form-message.error {
            background-color: #f8d7da; /* Light red */
            color: #721c24; /* Dark red */
            border: 1px solid #f5c6cb;
        }

        /* Back Link */
        .back-link {
            display: inline-flex;
            align-items: center;
            gap: 8px;
            margin-top: 30px;
            color: var(--primary);
            text-decoration: none;
            font-weight: 600;
            font-size: 1rem;
            transition: var(--transition);
            padding: 8px 15px;
            border-radius: 6px;
        }
        .back-link:hover {
            color: var(--accent);
            background-color: rgba(18, 153, 144, 0.1);
            transform: translateX(-5px);
        }

        /* Keyframe Animation */
        @keyframes fadeIn {
            from { opacity: 0; transform: translateY(10px); }
            to { opacity: 1; transform: translateY(0); }
        }
    </style>
</head>
<body>
    <?php include 'Component/header1.php'; // Include your header component ?>

    <div class="container">
        <h1>Send Message to <?php echo $freelancer_display_name; ?></h1>

        <?php echo $message_status; // Display success or error message here ?>

        <form id="messageForm" action="send_message_page.php?freelancer_id=<?php echo htmlspecialchars($freelancer_id_from_url); ?>&gig_id=<?php echo htmlspecialchars($gig_id_from_url); ?>&gig_title=<?php echo urlencode($gig_title_from_url); ?>&freelancer_name=<?php echo urlencode($freelancer_name_from_url); ?>" method="POST">
            <input type="hidden" name="freelancer_id" value="<?php echo htmlspecialchars($freelancer_id_from_url); ?>">
            <input type="hidden" name="gig_id" value="<?php echo htmlspecialchars($gig_id_from_url); ?>">
            <input type="hidden" name="user_id" value="<?php echo htmlspecialchars($user_id); ?>">
            
            <div class="form-group">
                <label for="subject">Subject:</label>
                <input type="text" id="subject" name="subject" required 
                       value="<?php echo $initial_subject; ?>">
            </div>
            <div class="form-group">
                <label for="message">Message:</label>
                <textarea id="message" name="message" rows="6" placeholder="Type your message here..." required><?php echo $initial_message_text; ?></textarea>
            </div>
            <button type="submit" class="submit-message-btn">Send Message</button>
        </form>

        <a href="gig_details.php?id=<?php echo htmlspecialchars($gig_id_from_url); ?>" class="back-link">
            <i class="fas fa-arrow-left"></i> Back to Gig Details
        </a>
    </div>

    <?php 
    // You might want to include a footer component here as well
    // include 'Component/footer.php'; 
    ?>
    
</body>
</html>
<?php
// Close the database connection at the end of the script
if ($conp) {
    mysqli_close($conp);
}
?>