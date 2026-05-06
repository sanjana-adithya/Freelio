<?php
include('connection.php');
session_start();

// // Check if user is logged in properly
// if (!isset($_SESSION['user']) || !is_array($_SESSION['user']) || !isset($_SESSION['user']['loggedin']) || $_SESSION['user']['loggedin'] !== true) {
//     header("Location: login.php");
//     exit;
// }

// // Safely get user details with default values
// $user_id = $_SESSION['user']['user_id'] ?? ''; // Assuming user_id is stored here
// $user_name = $_SESSION['user']['userName'] ?? 'User';
// $user_email = $_SESSION['user']['email'] ?? ''; // Assuming email is stored here

// // Check if a gig ID is provided in the URL
// if (!isset($_GET['id']) || !is_numeric($_GET['id'])) {
//     header('Location: gigs.php');
//     exit;
// }

$gig_id = mysqli_real_escape_string($conp, $_GET['id']);

// Query to fetch gig details
$query = "SELECT g.*, c.name AS category_name,
                    f.name AS freelancer_name, f.profile_pic AS freelancer_profile_pic,
                    f.bio AS freelancer_bio, f.email AS freelancer_email, f.phone AS freelancer_phone,
                    f.freelancers_id -- Add freelancer_id to the select
              FROM gigs g
              JOIN categories c ON g.category_id = c.category_id
              JOIN freelancers f ON g.freelancer_id = f.freelancers_id
              WHERE g.gig_id = '$gig_id' AND g.status = 'active'";

$result = mysqli_query($conp, $query);

if ($result && mysqli_num_rows($result) > 0) {
    $gig = mysqli_fetch_assoc($result);
} else {
    header('Location: gigs.php?status=notfound');
    exit;
}

// Function to safely get gig image path
function getGigImagePath($image_path) {
    $default_img = 'Freelancer/uploads/gigs/default-gig.jpg';
    if (empty($image_path)) {
        return $default_img;
    }
    
    $safe_filename = htmlspecialchars(basename($image_path));
    $gig_img_path = 'Freelancer/uploads/gigs/' . $safe_filename;
    
    if (file_exists($gig_img_path)) {
        return $gig_img_path;
    }
    return $default_img;
}

// Function to safely get freelancer profile picture path
function getFreelancerProfilePicPath($profile_pic_path) {
    $default_profile_pic = '../src/profile_placeholder.png';
    if (empty($profile_pic_path)) {
        return $default_profile_pic;
    }
    
    // Handle different path formats
    $profile_pic_path = ltrim($profile_pic_path, './');
    
    // Check if path contains 'uploads'
    if (strpos($profile_pic_path, 'uploads/') === 0) {
        $full_path = 'Freelancer/' . $profile_pic_path;
    } else {
        $full_path = 'Freelancer/uploads/' . $profile_pic_path;
    }
    
    if (file_exists($full_path) && is_readable($full_path)) {
        return $full_path;
    }
    return $default_profile_pic;
}

$freelancer_profile_pic_src = getFreelancerProfilePicPath($gig['freelancer_profile_pic']);
$gig_image_src = getGigImagePath($gig['image_path']);
?>
<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title><?php echo htmlspecialchars($gig['title']); ?> | Freelio</title>
    <link rel="icon" type="image/png" sizes="720*720" href="src/logoo.png" />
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
            position: relative;
            min-height: 100vh;
        }

        .container {
            max-width: 1200px;
            margin: 0 auto;
            padding: 0 20px;
        }

        /* Header styles */
        .page-header {
            background-color: white;
            box-shadow: 0 2px 10px rgba(0, 0, 0, 0.1);
            position: sticky;
            top: 0;
            z-index: 1000;
        }

        /* Gig Details Section */
        .gig-details-section {
            padding: 80px 0;
            background-color: white;
        }

        .gig-header {
            text-align: center;
            margin-bottom: 40px;
            padding: 0 20px;
        }

        .gig-title {
            font-size: 2.5rem;
            color: var(--primary);
            margin-bottom: 15px;
            position: relative;
            display: inline-block;
            line-height: 1.2;
        }

        .gig-title::after {
            content: '';
            position: absolute;
            width: 80%;
            height: 4px;
            background: var(--accent);
            bottom: -10px;
            left: 50%;
            transform: translateX(-50%);
            border-radius: 2px;
        }

        .gig-category {
            display: inline-block;
            background-color: var(--light-bg);
            color: var(--primary);
            padding: 8px 20px;
            border-radius: 50px;
            font-size: 1rem;
            margin-top: 25px;
            font-weight: 600;
            transition: var(--transition);
            text-decoration: none;
        }

        .gig-category:hover {
            background-color: var(--soft-cyan);
            transform: translateY(-2px);
            text-decoration: none;
        }

        /* Gig Image */
        .gig-image-container {
            width: 100%;
            height: 500px;
            overflow: hidden;
            border-radius: 10px;
            margin-bottom: 40px;
            box-shadow: 0 10px 30px rgba(0, 0, 0, 0.1);
            position: relative;
        }

        .gig-image {
            width: 100%;
            height: 100%;
            object-fit: cover;
            display: block;
            transition: transform 0.5s ease;
        }

        .gig-image-container:hover .gig-image {
            transform: scale(1.03);
        }

        /* Gig Info Boxes */
        .gig-info {
            display: flex;
            flex-wrap: wrap;
            justify-content: space-between;
            gap: 20px;
            margin-bottom: 40px;
            padding-bottom: 30px;
            border-bottom: 1px solid rgba(0, 0, 0, 0.1);
        }

        .info-box {
            background-color: white;
            border-radius: 8px;
            padding: 25px;
            flex: 1;
            min-width: 200px;
            text-align: center;
            box-shadow: 0 5px 15px rgba(0, 0, 0, 0.05);
            transition: var(--transition);
            border: 1px solid rgba(0, 0, 0, 0.05);
        }

        .info-box:hover {
            transform: translateY(-5px);
            box-shadow: 0 8px 25px rgba(0, 0, 0, 0.1);
        }

        .info-box h3 {
            color: var(--primary);
            font-size: 1.1rem;
            margin-bottom: 15px;
            display: flex;
            align-items: center;
            justify-content: center;
            gap: 10px;
        }

        .info-box h3 i {
            color: var(--accent);
            font-size: 1.2rem;
        }

        .info-box p {
            font-size: 1.5rem;
            font-weight: 700;
            color: var(--dark-gray);
            margin: 0;
        }

        /* Description Section */
        .gig-description-section {
            margin-bottom: 50px;
            padding: 0 20px;
        }

        .gig-description-section h2 {
            font-size: 1.8rem;
            color: var(--primary);
            margin-bottom: 25px;
            padding-bottom: 10px;
            border-bottom: 2px solid var(--soft-cyan);
            position: relative;
        }

        .gig-description-section h2::after {
            content: '';
            position: absolute;
            bottom: -2px;
            left: 0;
            width: 100px;
            height: 2px;
            background-color: var(--accent);
        }

        .gig-description-section p {
            font-size: 1.1rem;
            color: #555;
            line-height: 1.8;
            margin-bottom: 20px;
        }

        /* Freelancer Section */
        .freelancer-info-section {
            background-color: white;
            border-radius: 10px;
            padding: 40px;
            display: flex;
            align-items: center;
            gap: 30px;
            box-shadow: 0 10px 30px rgba(0, 0, 0, 0.08);
            margin-bottom: 40px;
            transition: var(--transition);
            border: 1px solid rgba(0, 0, 0, 0.05);
        }

        .freelancer-info-section:hover {
            transform: translateY(-3px);
            box-shadow: 0 15px 35px rgba(0, 0, 0, 0.12);
        }

        .freelancer-profile-pic {
            width: 120px;
            height: 120px;
            border-radius: 50%;
            object-fit: cover;
            border: 4px solid var(--soft-cyan);
            box-shadow: 0 0 0 5px rgba(18, 153, 144, 0.1);
            transition: var(--transition);
        }

        .freelancer-info-section:hover .freelancer-profile-pic {
            transform: rotate(5deg);
        }

        .freelancer-details {
            flex: 1;
        }

        .freelancer-details h3 {
            font-size: 1.6rem;
            color: var(--primary);
            margin-bottom: 10px;
        }

        .freelancer-details p {
            font-size: 1rem;
            color: #666;
            margin-bottom: 8px;
            display: flex;
            align-items: center;
            gap: 8px;
        }
        
        .freelancer-details .email, 
        .freelancer-details .phone {
            color: var(--gray);
        }

        .freelancer-bio {
            font-size: 1rem;
            color: #555;
            line-height: 1.6;
            margin: 20px 0;
            padding-left: 5px;
            border-left: 3px solid var(--soft-cyan);
            padding-left: 15px;
        }

        .contact-btn {
            display: inline-flex;
            align-items: center;
            justify-content: center;
            gap: 8px;
            background-color: var(--accent);
            color: white;
            padding: 12px 25px;
            border-radius: 8px;
            text-decoration: none;
            font-weight: 600;
            margin-top: 15px;
            transition: var(--transition);
            border: none;
            cursor: pointer;
        }

        .contact-btn:hover {
            background-color: #0f8077;
            transform: translateY(-3px);
            box-shadow: 0 8px 20px rgba(18, 153, 144, 0.4);
        }

        /* Back Link */
        .back-to-gigs {
            text-align: center;
            margin-top: 50px;
        }

        .back-to-gigs a {
            display: inline-flex;
            align-items: center;
            gap: 8px;
            color: var(--primary);
            text-decoration: none;
            font-weight: 600;
            font-size: 1.1rem;
            transition: var(--transition);
            padding: 10px 20px;
            border-radius: 6px;
        }

        .back-to-gigs a:hover {
            color: var(--accent);
            background-color: rgba(18, 153, 144, 0.1);
            transform: translateX(-5px);
        }
      

        /* Responsive Design */
        @media (max-width: 992px) {
            .gig-image-container {
                height: 400px;
            }
        }

        @media (max-width: 768px) {
            .gig-details-section {
                padding: 60px 0;
            }

            .gig-title {
                font-size: 2rem;
            }

            .gig-image-container {
                height: 300px;
                margin-bottom: 30px;
            }

            .info-box {
                min-width: 150px;
                padding: 20px;
            }

            .info-box p {
                font-size: 1.3rem;
            }

            .freelancer-info-section {
                flex-direction: column;
                text-align: center;
                padding: 30px;
            }

            .freelancer-details p {
                justify-content: center;
            }

            .freelancer-bio {
                text-align: left;
            }
        }

        @media (max-width: 576px) {
            .gig-title {
                font-size: 1.8rem;
            }

            .gig-image-container {
                height: 250px;
            }

            .gig-info {
                flex-direction: column;
            }

            .info-box {
                width: 100%;
            }
        }

        /* Animation Classes */
        .fade-in {
            animation: fadeIn 0.8s ease-in-out;
        }

        @keyframes fadeIn {
            from { opacity: 0; }
            to { opacity: 1; }
        }

        .slide-up {
            animation: slideUp 0.6s ease-out;
        }

        @keyframes slideUp {
            from { 
                opacity: 0;
                transform: translateY(30px);
            }
            to { 
                opacity: 1;
                transform: translateY(0);
            }
        }

        /* Popup Styles (Added/Modified) */
        .popup-overlay {
            position: fixed;
            top: 0;
            left: 0;
            width: 100%;
            height: 100%;
            background: rgba(0, 0, 0, 0.6);
            display: flex;
            justify-content: center;
            align-items: center;
            z-index: 1000;
            opacity: 0;
            visibility: hidden;
            transition: opacity 0.3s ease, visibility 0.3s ease;
        }

        .popup-overlay.show {
            opacity: 1;
            visibility: visible;
        }

        .popup-content {
            background: white;
            padding: 30px;
            border-radius: 10px;
            width: 90%;
            max-width: 500px;
            box-shadow: 0 5px 15px rgba(0, 0, 0, 0.3);
            position: relative;
            transform: translateY(-20px);
            transition: transform 0.3s ease;
        }

        .popup-overlay.show .popup-content {
            transform: translateY(0);
        }

        .close-btn {
            position: absolute;
            top: 15px;
            right: 20px;
            font-size: 28px;
            cursor: pointer;
            color: var(--gray);
        }

        .close-btn:hover {
            color: var(--primary);
        }

        .popup-content h2 {
            color: var(--primary);
            margin-top: 0;
            margin-bottom: 25px;
            text-align: center;
            font-size: 1.8rem;
        }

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
            width: calc(100% - 20px);
            padding: 12px;
            border: 1px solid var(--soft-cyan);
            border-radius: 6px;
            font-size: 1rem;
            transition: border-color 0.3s ease;
        }

        .form-group input[type="text"]:focus,
        .form-group textarea:focus {
            outline: none;
            border-color: var(--accent);
            box-shadow: 0 0 0 3px rgba(18, 153, 144, 0.1);
        }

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
            box-sizing: border-box;
        }

        .submit-message-btn:hover {
            background-color: var(--accent);
            transform: translateY(-2px);
        }

        .form-message {
            margin-top: 20px;
            padding: 10px;
            border-radius: 6px;
            text-align: center;
            font-weight: 500;
        }

        .form-message.success {
            background-color: #d4edda;
            color: #155724;
            border: 1px solid #c3e6cb;
        }

        .form-message.error {
            background-color: #f8d7da;
            color: #721c24;
            border: 1px solid #f5c6cb;
        }
    </style>
</head>
<body>
    <?php include 'Component/header1.php'; ?>

    <main class="container">
        <section class="gig-details-section fade-in">
            <div class="gig-header slide-up">
                <h1 class="gig-title"><?php echo htmlspecialchars($gig['title']); ?></h1>
                <a href="gigs.php?category=<?php echo $gig['category_id']; ?>" class="gig-category">
                    <?php echo htmlspecialchars($gig['category_name']); ?>
                </a>
            </div>

            <div class="gig-image-container slide-up">
                <img src="<?= $gig_image_src ?>" 
                     alt="<?= htmlspecialchars($gig['title']) ?>" 
                     class="gig-image"
                     onerror="this.src='../Freelancer/uploads/gigs/default-gig.jpg'">
            </div>

            <div class="gig-info">
                <div class="info-box slide-up" style="animation-delay: 0.1s">
                    <h3><i class="fas fa-dollar-sign"></i> Budget</h3>
                    <p>$<?php echo number_format($gig['budget'], 2); ?></p>
                </div>
                <div class="info-box slide-up" style="animation-delay: 0.2s">
                    <h3><i class="fas fa-calendar-alt"></i> Posted On</h3>
                    <p><?php echo date('M d, Y', strtotime($gig['create_at'])); ?></p>
                </div>
                <div class="info-box slide-up" style="animation-delay: 0.3s">
                    <h3><i class="fas fa-info-circle"></i> Status</h3>
                    <p><?php echo htmlspecialchars(ucfirst($gig['status'])); ?></p>
                </div>
            </div>

            <div class="gig-description-section slide-up" style="animation-delay: 0.4s">
                <h2>Gig Description</h2>
                <p><?php echo nl2br(htmlspecialchars($gig['description'])); ?></p>
            </div>

            <div class="freelancer-info-section slide-up" style="animation-delay: 0.5s">
                <img src="<?= $freelancer_profile_pic_src ?>" 
                     alt="Freelancer Profile Picture" 
                     class="freelancer-profile-pic"
                     onerror="this.src='../src/profile_placeholder.png'">
                <div class="freelancer-details">
                    <h3><?php echo htmlspecialchars($gig['freelancer_name']); ?></h3>
                    <p class="email"><i class="fas fa-envelope"></i> <?php echo htmlspecialchars($gig['freelancer_email']); ?></p>
                
                    <p class="freelancer-bio"><?php echo nl2br(htmlspecialchars($gig['freelancer_bio'])); ?></p>
                    <button class="contact-btn" id="contactFreelancerBtn">
                        <i class="fas fa-comment-dots"></i> Contact Freelancer
                    </button>
                </div>
            </div>

            <div class="back-to-gigs slide-up" style="animation-delay: 0.6s">
                <a href="gigs.php"><i class="fas fa-arrow-left"></i> Back to all Gigs</a>
            </div>
        </section>
    </main>

    <div id="messagePopup" class="popup-overlay">
        <div class="popup-content">
            <span class="close-btn">&times;</span>
            <h2>Send Message to <span id="freelancerNamePlaceholder"></span></h2>
            <form id="messageForm" action="send_message.php" method="POST">
                <input type="hidden" name="freelancer_id" id="freelancerIdHidden" value="">
                <input type="hidden" name="freelancer_email" id="freelancerEmailHidden" value="">
                <input type="hidden" name="gig_title" id="gigTitleHidden" value="<?php echo htmlspecialchars($gig['title']); ?>">
                <input type="hidden" name="user_id" id="userIdHidden" value="<?php echo htmlspecialchars($user_id); ?>">
                <input type="hidden" name="user_name" id="userNameHidden" value="<?php echo htmlspecialchars($user_name); ?>">
                <input type="hidden" name="user_email" id="userEmailHidden" value="<?php echo htmlspecialchars($user_email); ?>">
                
                <div class="form-group">
                    <label for="subject">Subject:</label>
                    <input type="text" id="subject" name="subject" required 
                           value="Regarding your Gig: <?php echo htmlspecialchars($gig['title']); ?>">
                </div>
                <div class="form-group">
                    <label for="message">Message:</label>
                    <textarea id="message" name="message" rows="6" placeholder="Type your message here..." required></textarea>
                </div>
                <button type="submit" class="submit-message-btn">Send Message</button>
                <div id="formMessage" class="form-message"></div>
            </form>
        </div>
    </div>

    <script>
        document.addEventListener('DOMContentLoaded', function() {
            // Add smooth scroll to anchor links
            document.querySelectorAll('a[href^="#"]').forEach(anchor => {
                anchor.addEventListener('click', function(e) {
                    e.preventDefault();
                    document.querySelector(this.getAttribute('href')).scrollIntoView({
                        behavior: 'smooth'
                    });
                });
            });

            // Image error handling
            document.querySelectorAll('img').forEach(img => {
                img.addEventListener('error', function() {
                    if (this.classList.contains('freelancer-profile-pic')) {
                        this.src = '../src/profile_placeholder.png';
                    } else if (this.classList.contains('gig-image')) {
                        this.src = '../Freelancer/uploads/gigs/default-gig.jpg';
                    }
                });
            });

            // Add animation class when elements come into view
            const animateOnScroll = () => {
                const elements = document.querySelectorAll('.slide-up');
                
                elements.forEach(element => {
                    const elementPosition = element.getBoundingClientRect().top;
                    const windowHeight = window.innerHeight;
                    
                    if (elementPosition < windowHeight - 100) {
                        element.style.opacity = '1';
                        element.style.transform = 'translateY(0)';
                    }
                });
            };

            // Initial check
            animateOnScroll();
            
            // Check on scroll
            window.addEventListener('scroll', animateOnScroll);
            
            // --- Message Popup Logic ---
            const messagePopup = document.getElementById('messagePopup');
            const closeBtn = document.querySelector('.popup-content .close-btn');
            const contactFreelancerBtn = document.getElementById('contactFreelancerBtn'); // The new ID for the button
            const messageForm = document.getElementById('messageForm');
            const formMessage = document.getElementById('formMessage');

            // Open popup
            if (contactFreelancerBtn) {
                contactFreelancerBtn.addEventListener('click', function(e) {
                    e.preventDefault(); // Prevent default button behavior
                    
                    // Set freelancer details in hidden fields and display
                    document.getElementById('freelancerIdHidden').value = '<?php echo htmlspecialchars($gig['freelancers_id']); ?>';
                    document.getElementById('freelancerEmailHidden').value = '<?php echo htmlspecialchars($gig['freelancer_email']); ?>';
                    document.getElementById('freelancerNamePlaceholder').textContent = '<?php echo htmlspecialchars($gig['freelancer_name']); ?>';
                    
                    messagePopup.classList.add('show');
                });
            }

            // Close popup
            if (closeBtn) {
                closeBtn.addEventListener('click', function() {
                    messagePopup.classList.remove('show');
                    formMessage.textContent = ''; // Clear any previous messages
                    formMessage.classList.remove('success', 'error');
                    messageForm.reset(); // Reset the form fields
                });
            }

            // Close popup if clicked outside content
            window.addEventListener('click', function(e) {
                if (e.target === messagePopup) {
                    messagePopup.classList.remove('show');
                    formMessage.textContent = '';
                    formMessage.classList.remove('success', 'error');
                    messageForm.reset();
                }
            });

            // Handle form submission via AJAX
            if (messageForm) {
                messageForm.addEventListener('submit', function(e) {
                    e.preventDefault(); // Prevent default form submission

                    formMessage.textContent = ''; // Clear previous messages
                    formMessage.classList.remove('success', 'error'); // Remove previous styling

                    const formData = new FormData(messageForm);

                    fetch(messageForm.action, {
                        method: 'POST',
                        body: formData
                    })
                    .then(response => response.json())
                    .then(data => {
                        if (data.status === 'success') {
                            formMessage.textContent = data.message;
                            formMessage.classList.add('success');
                            messageForm.reset(); // Clear form on success
                            // Optionally close popup after a delay
                            setTimeout(() => {
                                messagePopup.classList.remove('show');
                                formMessage.textContent = '';
                                formMessage.classList.remove('success', 'error');
                            }, 3000); 
                        } else {
                            formMessage.textContent = data.message;
                            formMessage.classList.add('error');
                        }
         })
        .catch(error => {
            console.error('Error:', error);
            formMessage.innerHTML = 'Please <a href="user/login.php">Sign in</a> to your account.';
            formMessage.classList.add('error');
                    });
                });
            }
        });

        

        // Simple loading animation (already existing)
        window.addEventListener('load', function() {
            document.body.classList.add('loaded');
        });
    </script>
</body>
</html>
<?php
mysqli_close($conp);
?>